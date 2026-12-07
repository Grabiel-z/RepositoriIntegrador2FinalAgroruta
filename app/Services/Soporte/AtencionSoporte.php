<?php

namespace App\Services\Soporte;

use App\Enums\RolUsuario;
use App\Models\AdjuntoSoporte;
use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoCompartidoSoporte;
use App\Models\DocumentoRequisito;
use App\Models\Predio;
use App\Models\RegistroAuditoria;
use App\Models\RequisitoRoadmap;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Notifications\AvisoSoporte;
use App\Support\CorreosSinteticos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AtencionSoporte
{
    /** @param array<string,mixed> $datos */
    public function crear(User $actor, array $datos): SolicitudSoporte
    {
        $guardados = [];
        try {
            return DB::transaction(function () use ($actor, $datos, &$guardados): SolicitudSoporte {
                User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                $existente = SolicitudSoporte::where('solicitante_id', $actor->id)->where('identificador_envio', $datos['identificador_envio'])->first();
                if ($existente) {
                    return $existente;
                }
                $contexto = $this->resolverContexto($actor, $datos);
                $caso = SolicitudSoporte::create([
                    ...app(SlaSoporte::class)->politica(),
                    'codigo' => 'AY-'.Str::upper(Str::random(10)), 'solicitante_id' => $actor->id, 'tema' => $datos['tema'], 'prioridad' => $datos['prioridad'] ?? 'media', 'asunto' => $datos['asunto'],
                    'identificador_envio' => $datos['identificador_envio'], 'contexto_snapshot' => $contexto['snapshot'], 'ultima_actividad_en' => now(),
                    'predio_id' => $contexto['predio_id'],
                    'requisito_roadmap_id' => $contexto['requisito_roadmap_id'], 'certificacion_id' => $contexto['certificacion_id'],
                ]);
                $caso->mensajes()->create(['autor_id' => $actor->id, 'cuerpo' => $datos['cuerpo'], 'identificador_envio' => $datos['identificador_envio']]);
                foreach ($datos['documentos'] ?? [] as $referencia) {
                    $this->compartirArchivo($actor, $caso, $referencia);
                }
                foreach ($datos['archivos'] ?? [] as $indice => $archivo) {
                    $guardados[] = app(AdjuntosSoporte::class)->guardar($actor, $caso, $archivo, $datos['identificador_envio'].'-'.$indice)->ruta_archivo;
                }
                $this->evento($actor, $caso, 'Solicitud registrada');
                $this->avisar($actor, $caso, 'Tu solicitud fue registrada.');
                $patronQa = '%@'.CorreosSinteticos::dominioQa();
                $admins = User::where('rol', 'administrador')->where('estado_cuenta', 'activo');
                if (CorreosSinteticos::esCuentaQa($actor->email)) {
                    $admins->where('email', 'like', $patronQa);
                } else {
                    $admins->where('email', 'not like', $patronQa);
                }
                foreach ($admins->get() as $admin) {
                    $this->avisar($admin, $caso, 'Hay una solicitud sin asignar.');
                }

                return $caso;
            }, 1);
        } catch (Throwable $error) {
            Storage::disk('local')->delete($guardados);
            throw $error;
        }
    }

    /**
     * Resuelve de forma canónica las claves foráneas y la instantánea del contexto de soporte.
     * Rechaza recursos ajenos (404) y combinaciones incompatibles entre contexto y predio (422).
     *
     * @param  array<string,mixed>  $datos
     * @return array{predio_id: int|null, requisito_roadmap_id: int|null, certificacion_id: int|null, snapshot: array<string,mixed>}
     */
    private function resolverContexto(User $actor, array $datos): array
    {
        $requisitoId = ! empty($datos['requisito_roadmap_id']) ? (int) $datos['requisito_roadmap_id'] : null;
        $certificacionId = ! empty($datos['certificacion_id']) ? (int) $datos['certificacion_id'] : null;
        $predioId = ! empty($datos['predio_id']) ? (int) $datos['predio_id'] : null;

        if ($requisitoId !== null && $certificacionId !== null) {
            throw ValidationException::withMessages([
                'requisito_roadmap_id' => 'Selecciona un solo contexto de ayuda (requisito o certificación).',
            ]);
        }

        $predioSolicitado = null;
        if ($predioId !== null) {
            $predioSolicitado = Predio::where('user_id', $actor->id)->whereKey($predioId)->first();
            abort_unless($predioSolicitado !== null, 404);
        }

        if ($requisitoId !== null) {
            $requisito = RequisitoRoadmap::with('predio', 'versionRequisito')->whereKey($requisitoId)->first();
            abort_unless($requisito !== null && $requisito->predio?->user_id === $actor->id, 404);

            if ($predioSolicitado !== null && $predioSolicitado->id !== (int) $requisito->predio_id) {
                throw ValidationException::withMessages([
                    'predio_id' => 'El terreno seleccionado no corresponde al requisito indicado.',
                ]);
            }

            return [
                'predio_id' => (int) $requisito->predio_id,
                'requisito_roadmap_id' => (int) $requisito->id,
                'certificacion_id' => null,
                'snapshot' => [
                    'tipo' => 'requisito', 'id' => $requisito->id, 'predio_id' => $requisito->predio_id,
                    'campana' => $requisito->predio->getAttribute('campana'), 'nombre' => $requisito->nombre,
                    'codigo' => $requisito->codigo_tramite, 'version' => $requisito->versionRequisito?->version,
                    'cultivo' => $requisito->predio->cultivo, 'variedad' => $requisito->predio->variedad,
                    'mercado' => $requisito->predio->mercado_destino,
                    'guia' => $requisito->origen_regla['instruccion_productor'] ?? [],
                ],
            ];
        }

        if ($certificacionId !== null) {
            $certificacion = Certificacion::with(['organizacionProductora', 'predio'])->whereKey($certificacionId)->first();
            abort_unless($certificacion !== null && $certificacion->organizacionProductora?->user_id === $actor->id, 404);
            if ($certificacion->predio_id !== null) {
                abort_unless($certificacion->predio?->user_id === $actor->id, 404);
            }

            if ($predioSolicitado !== null && ($certificacion->predio_id === null || $predioSolicitado->id !== (int) $certificacion->predio_id)) {
                throw ValidationException::withMessages([
                    'predio_id' => 'El terreno seleccionado no corresponde a la certificación indicada.',
                ]);
            }

            return [
                'predio_id' => $certificacion->predio_id !== null ? (int) $certificacion->predio_id : null,
                'requisito_roadmap_id' => null,
                'certificacion_id' => (int) $certificacion->id,
                'snapshot' => [
                    'tipo' => 'certificacion', 'id' => $certificacion->id, 'predio_id' => $certificacion->predio_id,
                    'nombre' => $certificacion->nombre, 'codigo' => $certificacion->codigo,
                    'cultivo' => data_get($certificacion->alcance, 'cultivo'),
                    'variedad' => data_get($certificacion->alcance, 'variedad'),
                    'campana' => data_get($certificacion->alcance, 'campana'),
                ],
            ];
        }

        if ($predioSolicitado !== null) {
            return [
                'predio_id' => (int) $predioSolicitado->id,
                'requisito_roadmap_id' => null,
                'certificacion_id' => null,
                'snapshot' => [
                    'tipo' => 'exportacion', 'id' => $predioSolicitado->id, 'predio_id' => $predioSolicitado->id,
                    'nombre' => 'Exportación · '.$predioSolicitado->mercado_destino,
                    'cultivo' => $predioSolicitado->cultivo, 'variedad' => $predioSolicitado->variedad,
                    'campana' => $predioSolicitado->getAttribute('campana'), 'mercado' => $predioSolicitado->mercado_destino,
                ],
            ];
        }

        return [
            'predio_id' => null,
            'requisito_roadmap_id' => null,
            'certificacion_id' => null,
            'snapshot' => ['tipo' => 'general'],
        ];
    }

    public function bloquear(User $actor, SolicitudSoporte $caso, int $revision): SolicitudSoporte
    {
        $actual = SolicitudSoporte::whereKey($caso->id)->lockForUpdate()->firstOrFail();
        abort_unless(Gate::forUser($actor)->allows('view', $actual), 404);
        abort_if($actual->revision !== $revision, 409, 'Este caso cambió. Actualiza la página antes de continuar.');

        return $actual;
    }

    /** @param array<string,mixed> $datos */
    public function responder(User $actor, SolicitudSoporte $caso, array $datos): void
    {
        DB::transaction(function () use ($actor, $caso, $datos): void {
            $actual = SolicitudSoporte::whereKey($caso->id)->lockForUpdate()->firstOrFail();
            abort_unless(Gate::forUser($actor)->allows('respond', $actual), 404);
            if ($actual->mensajes()->where('autor_id', $actor->id)->where('identificador_envio', $datos['identificador_envio'])->exists()) {
                return;
            }
            $actual = $this->bloquear($actor, $actual, (int) $datos['revision']);
            $actual->mensajes()->create(['autor_id' => $actor->id, 'cuerpo' => $datos['cuerpo'], 'identificador_envio' => $datos['identificador_envio']]);
            if ($actual->estado === 'esperando_agricultor' && $actor->hasRole(RolUsuario::Agricultor)) {
                $actual->estado = 'en_atencion';
            }
            if (! $actor->hasRole(RolUsuario::Agricultor)) {
                $actual->primera_respuesta_en ??= now();
            }
            $this->tocar($actual);
            $this->avisar($actor->hasRole(RolUsuario::Agricultor) ? $actual->asesor : $actual->solicitante, $actual, 'Tienes una nueva respuesta.');
        }, 3);
    }

    public function asignar(User $actor, SolicitudSoporte $caso, ?int $asesorId, int $revision, string $motivo): void
    {
        DB::transaction(function () use ($actor, $caso, $asesorId, $revision, $motivo): void {
            abort_unless($actor->hasRole(RolUsuario::Administrador), 403);
            $actual = $this->bloquear($actor, $caso, $revision);
            abort_unless($actual->abierta() && $actual->solicitante?->isActive(), 422, 'Este caso no admite asignación.');
            $asesor = $asesorId ? User::whereKey($asesorId)->lockForUpdate()->firstOrFail() : null;
            if ($asesor && (! $asesor->hasRole(RolUsuario::Asesor) || ! $asesor->isActive())) {
                throw ValidationException::withMessages(['asesor_id' => 'Selecciona un asesor activo.']);
            }
            $retirarPermisos = $actual->asesor_id !== $asesor?->id && ($actual->asesor_id !== null || $asesor === null);
            if ($retirarPermisos) {
                $this->revocarTodos($actual, 'Asignación modificada');
            }
            $actual->asesor_id = $asesor?->id;
            $actual->estado = $asesor ? ($actual->estado === 'esperando_agricultor' ? 'esperando_agricultor' : 'en_atencion') : 'abierto';
            $this->tocar($actual);
            $this->evento($actor, $actual, 'Asignación modificada', ['asesor_id' => $asesor?->id, 'motivo' => $motivo]);
            $this->avisar($asesor, $actual, 'Se te asignó una solicitud.');
            $this->avisar($actual->solicitante, $actual, $retirarPermisos ? 'Cambió la asignación. Comparte de nuevo los documentos necesarios.' : 'Se actualizó la asignación de tu solicitud.');
        }, 3);
    }

    public function estado(User $actor, SolicitudSoporte $caso, string $accion, int $revision, string $motivo): void
    {
        DB::transaction(function () use ($actor, $caso, $accion, $revision, $motivo): void {
            $actual = $this->bloquear($actor, $caso, $revision);
            $propio = $actor->hasRole(RolUsuario::Agricultor) && $actual->solicitante_id === $actor->id;
            $asesor = $actor->hasRole(RolUsuario::Asesor) && Gate::forUser($actor)->allows('respond', $actual);
            $destino = match ($accion) {
                'esperando_agricultor' => $asesor ? 'esperando_agricultor' : null,
                'en_atencion' => $asesor ? 'en_atencion' : null,
                'resuelto' => $asesor ? 'resuelto' : null,
                'confirmar' => $propio && $actual->estado === 'resuelto' ? 'cerrado' : null,
                'cancelar' => $propio && $actual->estado !== 'cerrado' ? 'cerrado' : null,
                'reabrir' => $propio && $actual->estado === 'resuelto' ? ($actual->asesor?->isActive() && $actual->asesor->hasRole(RolUsuario::Asesor) ? 'en_atencion' : 'abierto') : null,
                default => null,
            };
            abort_if($destino === null, 422, 'La transición solicitada no está permitida.');
            if (in_array($accion, ['resuelto', 'cancelar'], true) && mb_strlen(trim($motivo)) < 5) {
                throw ValidationException::withMessages(['motivo' => 'Explica el motivo (mínimo 5 caracteres).']);
            }
            if ($accion === 'resuelto') {
                $actual->primera_respuesta_en ??= now();
            }
            $actual->estado = $destino;
            $actual->resuelto_en = $destino === 'resuelto' ? now() : null;
            $actual->cerrado_en = $destino === 'cerrado' ? now() : null;
            $actual->motivo_cierre = $destino === 'cerrado' ? ($accion === 'confirmar' ? 'Solución confirmada' : $motivo) : null;
            if (in_array($destino, ['resuelto', 'cerrado'], true)) {
                $this->revocarTodos($actual, 'Atención finalizada');
            }
            if ($destino === 'abierto') {
                $actual->asesor_id = null;
            }
            $this->tocar($actual);
            $this->evento($actor, $actual, 'Estado actualizado', ['estado' => $destino, 'accion' => $accion, 'motivo' => $motivo]);
            if ($accion === 'resuelto') {
                $actual->mensajes()->create(['autor_id' => $actor->id, 'cuerpo' => 'Solución propuesta: '.$motivo, 'identificador_envio' => (string) Str::uuid()]);
            }
            $this->avisar($actual->solicitante, $actual, 'Estado de la solicitud actualizado.');
            $this->avisar($actual->asesor, $actual, 'Estado de la solicitud actualizado.');
        }, 3);
    }

    public function compartir(User $actor, SolicitudSoporte $caso, string $referencia, int $revision): void
    {
        DB::transaction(function () use ($actor, $caso, $referencia, $revision): void {
            $actual = $this->bloquear($actor, $caso, $revision);
            abort_unless(Gate::forUser($actor)->allows('share', $actual), 404);
            $this->compartirArchivo($actor, $actual, $referencia);
            $this->tocar($actual);
        }, 3);
    }

    private function compartirArchivo(User $actor, SolicitudSoporte $caso, string $referencia): void
    {
        [$tipo,$id] = explode(':', $referencia, 2);
        $documento = match ($tipo) {
            'requisito' => DocumentoRequisito::findOrFail((int) $id),
            'certificacion' => DocumentoCertificacion::findOrFail((int) $id),
            'adjunto' => AdjuntoSoporte::findOrFail((int) $id),
            default => abort(404),
        };
        abort_unless($documento->user_id === $actor->id, 404);
        $activos = $caso->documentos()->whereNull('revocado_en');
        if ((clone $activos)->where('tipo_documento', $tipo)->where('documento_id_original', $id)->exists()) {
            return;
        }
        if ($activos->count() >= 3) {
            throw ValidationException::withMessages(['documento' => 'Puedes compartir hasta tres documentos por caso.']);
        }
        $caso->documentos()->create([
            'tipo_documento' => $tipo, 'documento_id_original' => (int) $id, 'nombre_snapshot' => $documento->nombre_original,
            'adjunto_soporte_id' => $tipo === 'adjunto' ? $documento->id : null,
            'documento_requisito_id' => $tipo === 'requisito' ? $documento->id : null,
            'documento_certificacion_id' => $tipo === 'certificacion' ? $documento->id : null,
            'compartido_por' => $actor->id, 'compartido_en' => now(),
        ]);
        $this->evento($actor, $caso, 'Documento compartido', ['nombre' => $documento->nombre_original]);
    }

    public function revocar(User $actor, SolicitudSoporte $caso, DocumentoCompartidoSoporte $documento, int $revision): void
    {
        DB::transaction(function () use ($actor, $caso, $documento, $revision): void {
            $actual = $this->bloquear($actor, $caso, $revision);
            abort_unless($actor->hasRole(RolUsuario::Agricultor) && $actual->solicitante_id === $actor->id && $documento->solicitud_soporte_id === $actual->id, 404);
            $documento->update(['revocado_en' => now(), 'motivo_revocacion' => 'Retirado por propietario']);
            $this->tocar($actual);
            $this->evento($actor, $actual, 'Acceso documental retirado');
        }, 3);
    }

    public function revocarTodos(SolicitudSoporte $caso, string $motivo): void
    {
        $caso->documentos()->whereNull('revocado_en')->update(['revocado_en' => now(), 'motivo_revocacion' => $motivo]);
    }

    public function tocar(SolicitudSoporte $caso): void
    {
        $caso->revision++;
        $caso->ultima_actividad_en = now();
        $caso->save();
    }

    /** @param array<string,mixed> $datos */
    public function evento(User $actor, SolicitudSoporte $caso, string $tipo, array $datos = []): void
    {
        $caso->eventos()->create(['actor_id' => $actor->id, 'tipo' => $tipo, 'datos' => $datos]);
        RegistroAuditoria::registrar($actor, $tipo, $caso, $datos);
    }

    public function avisarDestinatario(?User $destinatario, int $solicitudId, string $codigo, string $texto): void
    {
        if ($destinatario?->isActive()) {
            $destinatario->notify(new AvisoSoporte($solicitudId, $codigo, $texto));
        }
    }

    private function avisar(?User $destinatario, SolicitudSoporte $caso, string $texto): void
    {
        $this->avisarDestinatario($destinatario, $caso->id, $caso->codigo, $texto);
    }
}
