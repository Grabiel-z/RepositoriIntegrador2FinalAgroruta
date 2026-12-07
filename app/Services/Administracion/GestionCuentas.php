<?php

namespace App\Services\Administracion;

use App\Enums\RolUsuario;
use App\Models\AdjuntoSoporte;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\EventoSoporte;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Services\Almacenamiento\LimpiezaArchivosPendientes;
use App\Services\Soporte\AtencionSoporte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class GestionCuentas
{
    public function __construct(
        private AtencionSoporte $soporte,
        private LimpiezaArchivosPendientes $limpieza,
    ) {}

    /** @param array<string,mixed> $datos */
    public function crear(User $actor, array $datos): User
    {
        $usuario = DB::transaction(function () use ($actor, $datos): User {
            $nuevo = new User(['name' => $datos['name'], 'email' => Str::lower($datos['email']), 'password' => Str::random(64)]);
            $nuevo->forceFill(['rol' => $datos['rol'], 'estado_cuenta' => 'pendiente_activacion', 'invitado_en' => now()])->save();
            RegistroAuditoria::registrar($actor, 'Cuenta del equipo creada', $nuevo, ['rol' => $datos['rol']]);

            return $nuevo;
        });
        $this->invitar($actor, $usuario);

        return $usuario;
    }

    public function invitar(User $actor, User $usuario): string
    {
        abort_unless($usuario->estado_cuenta === 'pendiente_activacion' && ! $usuario->hasRole(RolUsuario::Agricultor), 422);
        try {
            $estado = Password::sendResetLink(['email' => $usuario->email]);
            RegistroAuditoria::registrar($actor, 'Activación solicitada', $usuario, ['resultado' => $estado]);

            return $estado;
        } catch (Throwable $error) {
            Log::warning('No se pudo enviar activación de personal', ['usuario_id' => $usuario->id, 'error' => $error::class]);

            return 'passwords.send_failed';
        }
    }

    public function actualizar(User $actor, User $objetivo, ?string $rol, ?string $estado, string $motivo): void
    {
        DB::transaction(function () use ($actor, $objetivo, $rol, $estado, $motivo): void {
            $admins = User::where('rol', 'administrador')->where('estado_cuenta', 'activo')->orderBy('id')->lockForUpdate()->get();
            $usuario = User::whereKey($objetivo->id)->lockForUpdate()->firstOrFail();
            if ($usuario->hasRole(RolUsuario::Administrador) && $usuario->isActive() && $admins->count() <= 1 && (($rol !== null && $rol !== 'administrador') || ($estado !== null && $estado !== 'activo'))) {
                throw ValidationException::withMessages(['cuenta' => 'Debe quedar al menos un administrador activo.']);
            }
            if ($rol !== null && ($usuario->hasRole(RolUsuario::Agricultor) || ! in_array($rol, ['asesor', 'administrador'], true))) {
                throw ValidationException::withMessages(['rol' => 'Crea una cuenta del equipo separada para este agricultor.']);
            }
            if ($estado === 'activo' && $usuario->estado_cuenta === 'pendiente_activacion') {
                throw ValidationException::withMessages(['estado_cuenta' => 'La cuenta debe activar su contraseña mediante el enlace enviado.']);
            }
            $anterior = ['rol' => $usuario->rol->value, 'estado' => $usuario->estado_cuenta];
            if ($rol !== null) {
                $usuario->rol = RolUsuario::from($rol);
            }
            if ($estado !== null) {
                $usuario->estado_cuenta = $estado;
                $usuario->suspendido_en = $estado === 'suspendido' ? now() : null;
                $usuario->motivo_suspension = $estado === 'suspendido' ? $motivo : null;
            }
            $usuario->save();
            if (! $usuario->isActive() || ! $usuario->hasRole(RolUsuario::Asesor)) {
                foreach (SolicitudSoporte::where('asesor_id', $usuario->id)->whereIn('estado', ['abierto', 'en_atencion', 'esperando_agricultor'])->lockForUpdate()->get() as $caso) {
                    $caso->asesor_id = null;
                    $caso->estado = 'abierto';
                    $this->soporte->revocarTodos($caso, 'Responsable no disponible');
                    $this->soporte->tocar($caso);
                    $this->soporte->evento($actor, $caso, 'Responsable no disponible', ['motivo' => $motivo]);
                }
            }
            if (! $usuario->isActive()) {
                foreach (SolicitudSoporte::where('solicitante_id', $usuario->id)->lockForUpdate()->get() as $caso) {
                    $this->soporte->revocarTodos($caso, 'Cuenta suspendida');
                }
            }
            DB::table('sessions')->where('user_id', $usuario->id)->delete();
            $usuario->forceFill(['remember_token' => Str::random(60)])->save();
            RegistroAuditoria::registrar($actor, 'Cuenta actualizada', $usuario, ['anterior' => $anterior, 'rol' => $usuario->rol->value, 'estado' => $usuario->estado_cuenta, 'motivo' => $motivo]);
        }, 3);
    }

    public function eliminar(User $usuario): void
    {
        DB::transaction(function () use ($usuario): void {
            $admins = User::where('rol', 'administrador')->where('estado_cuenta', 'activo')->orderBy('id')->lockForUpdate()->get();
            if ($usuario->hasRole(RolUsuario::Administrador) && $usuario->isActive() && $admins->count() <= 1) {
                throw ValidationException::withMessages(['password' => 'No se puede eliminar al último administrador activo.']);
            }
            $this->actualizar($usuario, $usuario, null, 'suspendido', 'Cuenta eliminada por propietario');
            foreach (SolicitudSoporte::where('solicitante_id', $usuario->id)->get() as $caso) {
                $caso->mensajes()->update(['cuerpo' => 'Contenido retirado por eliminación de cuenta']);
                $caso->update(['asunto' => 'Cuenta eliminada', 'contexto_snapshot' => null, 'motivo_cierre' => null]);
                $caso->documentos()->update(['nombre_snapshot' => 'Archivo retirado', 'motivo_revocacion' => 'Cuenta eliminada']);
                $caso->eventos()->each(function (EventoSoporte $evento): void {
                    $evento->update(['datos' => array_intersect_key($evento->datos ?? [], array_flip(['estado', 'accion']))]);
                });
                RegistroAuditoria::where('recurso_tipo', $caso->getMorphClass())->where('recurso_id', $caso->id)->update(['datos' => null]);
            }
            RegistroAuditoria::where('actor_id', $usuario->id)->update(['datos' => null]);
            foreach ([EventoSoporte::class, RegistroAuditoria::class] as $clase) {
                $clase::where('datos->asesor_id', $usuario->id)->orWhere('datos->asesor', $usuario->name)->get()->each(fn ($registro) => $registro->update(['datos' => null]));
            }
            EventoSoporte::where('actor_id', $usuario->id)->get()->each(fn (EventoSoporte $evento) => $evento->update(['datos' => array_intersect_key($evento->datos ?? [], array_flip(['estado', 'accion']))]));
            DB::table('solicitudes_derechos')->where('user_id', $usuario->id)->delete();
            $predios = $usuario->predios()->pluck('id')->all();
            $reportesAEliminar = [];
            $directoriosAEliminar = [];
            foreach (DB::table('reportes_consolidados')->orderBy('id')->get(['id', 'user_id', 'captura']) as $reporte) {
                $captura = json_decode((string) $reporte->captura, true, flags: JSON_THROW_ON_ERROR);
                if ((int) $reporte->user_id === $usuario->id || array_intersect($predios, array_column($captura['predios'] ?? [], 'id'))) {
                    $reportesAEliminar[] = $reporte->id;
                    $directoriosAEliminar[] = 'reportes/'.$reporte->id;
                }
            }
            if ($reportesAEliminar !== []) {
                DB::table('reportes_consolidados')->whereIn('id', $reportesAEliminar)->delete();
            }

            $archivosAEliminar = [];
            foreach ([AdjuntoSoporte::where('user_id', $usuario->id)->pluck('ruta_archivo')->all(), DocumentoRequisito::where('user_id', $usuario->id)->pluck('ruta_archivo')->all(), DocumentoCertificacion::where('user_id', $usuario->id)->pluck('ruta_archivo')->all()] as $rutas) {
                foreach ($rutas as $ruta) {
                    if (is_string($ruta) && $ruta !== '') {
                        $archivosAEliminar[] = $ruta;
                    }
                }
            }

            $pendientesLimpieza = $this->limpieza->registrar($archivosAEliminar, $directoriosAEliminar);
            RegistroAuditoria::registrar($usuario, 'Cuenta eliminada', $usuario);
            $usuario->delete();
            $this->limpieza->programarDespuesDeConfirmar($pendientesLimpieza);
        }, 3);
    }
}
