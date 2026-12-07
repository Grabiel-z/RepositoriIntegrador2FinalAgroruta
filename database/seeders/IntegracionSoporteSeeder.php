<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\User;
use App\Services\Soporte\AtencionSoporte;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class IntegracionSoporteSeeder extends Seeder
{
    public function run(AtencionSoporte $soporte): void
    {
        if (! app()->environment('local')) {
            return;
        }

        DB::transaction(function () use ($soporte): void {
            $agricultor = $this->cuenta('Agricultor Integración QA', 'agricultor.integracion@qa.agroruta.test', RolUsuario::Agricultor);
            $asesor = $this->cuenta('Soporte Integración QA', 'soporte.integracion@qa.agroruta.test', RolUsuario::Asesor);
            $administrador = $this->cuenta('Administrador Integración QA', 'administrador.integracion@qa.agroruta.test', RolUsuario::Administrador);

            $atendido = $soporte->crear($agricultor, [
                'tema' => 'app',
                'asunto' => 'QA integración: caso atendido',
                'cuerpo' => 'Necesito ayuda para encontrar los requisitos de mi cultivo.',
                'identificador_envio' => '00000000-0000-4000-8000-000000000001',
                'documentos' => [],
            ]);

            if ($atendido->estado === 'abierto' && $atendido->asesor_id === null) {
                $soporte->asignar($administrador, $atendido, $asesor->id, $atendido->revision, 'Asignación de integración QA');
                $atendido->refresh();
            }

            if ($atendido->estado === 'en_atencion' && ! $atendido->mensajes()->where('autor_id', $asesor->id)->exists()) {
                $soporte->responder($asesor, $atendido, [
                    'cuerpo' => 'Los requisitos están en tu panel. Revisa la sección de tu cultivo para continuar.',
                    'identificador_envio' => '00000000-0000-4000-8000-000000000002',
                    'revision' => $atendido->revision,
                ]);
                $atendido->refresh();
            }

            if ($atendido->estado === 'en_atencion' && $atendido->mensajes()->where('autor_id', $asesor->id)->exists()) {
                $soporte->estado($asesor, $atendido, 'resuelto', $atendido->revision, 'Se explicó dónde consultar los requisitos.');
                $atendido->refresh();
            }

            if ($atendido->estado === 'resuelto') {
                $soporte->estado($agricultor, $atendido, 'confirmar', $atendido->revision, '');
            }

            $soporte->crear($agricultor, [
                'tema' => 'app',
                'asunto' => 'QA integración: caso pendiente',
                'cuerpo' => 'Necesito ayuda para entender el estado de mi solicitud.',
                'identificador_envio' => '00000000-0000-4000-8000-000000000003',
                'documentos' => [],
            ]);
        });
    }

    private function cuenta(string $nombre, string $correo, RolUsuario $rol): User
    {
        $usuario = User::firstOrNew(['email' => $correo]);

        if (! $usuario->exists) {
            $usuario->fill(['name' => $nombre, 'password' => 'password']);
            $usuario->forceFill(['rol' => $rol, 'estado_cuenta' => 'activo'])->save();
        } elseif (! $usuario->hasRole($rol) || ! $usuario->isActive()) {
            throw new LogicException("La cuenta QA {$correo} existe con otro rol o está inactiva.");
        }

        return $usuario;
    }
}
