<?php

namespace App\Services\Privacidad;

use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Services\Soporte\AtencionSoporte;
use Illuminate\Support\Facades\DB;

class AvisoPrivacidad
{
    /** @return array<string, mixed> */
    public function contenido(): array
    {
        return [
            'version' => config()->string('privacidad.version'),
            'demostracion' => config('privacidad.modo') !== 'operacion',
            'responsable' => config()->string('privacidad.responsable'),
            'domicilio' => config()->string('privacidad.domicilio'),
            'contacto' => config()->string('privacidad.contacto'),
            'proveedores' => config()->string('privacidad.proveedores'),
            'conservacion' => config()->string('privacidad.conservacion'),
            'finalidad' => 'Organizar el perfil agrícola, rutas de orientación, copias de evidencias y atención de soporte solicitada. AgroRuta no emite certificados ni tramita expedientes oficiales ante SENASA.',
            'datos' => 'Nombre y correo para la cuenta; DNI, teléfono y datos del predio cuando se aporten; documentos seleccionados, solicitudes, permisos y registros de seguridad necesarios.',
            'acceso' => 'El agricultor consulta su información. El asesor asignado accede temporalmente a los archivos compartidos expresamente para su caso. El responsable de una organización también puede consultar predios y descargar documentos si el titular autoriza ese alcance por separado; puede revocarlo. El administrador supervisa casos sin descarga automática; el acceso técnico de mantenimiento requiere autorización y confidencialidad.',
            'derechos' => 'Puedes consultar y exportar tus datos principales, pedir acceso, información, rectificación, cancelación, oposición o portabilidad y revocar esta autorización en Privacidad y mis datos. La respuesta completa puede requerir verificar identidad y obligaciones legales.',
            'limites' => 'No se usan los documentos para publicidad, publicación abierta ni entrenamiento de modelos. Aporta únicamente archivos que puedas tratar legítimamente y evita datos de terceros que no sean necesarios.',
            'dispositivo' => 'La carga rápida solo conserva pendientes en este dispositivo si lo eliges, con caducidad de 24 horas desde su última modificación. Al volver a leerlos se borran si han caducado; un navegador cerrado no permite borrarlos en segundo plano. También se limpian al cerrar sesión o revocar. Evita esta opción en equipos compartidos.',
            'base' => 'Autorización informada para el servicio voluntario solicitado. Las obligaciones legales de seguridad o conservación que correspondan se evalúan y documentan separadamente; no se presume una autorización para finalidades adicionales.',
        ];
    }

    public function hash(): string
    {
        return hash('sha256', json_encode($this->contenido(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    public function vigente(User $usuario): bool
    {
        return $usuario->privacidad_aceptada_en !== null && $usuario->privacidad_revocada_en === null
            && $usuario->privacidad_version === config('privacidad.version')
            && $usuario->privacidad_aviso_hash === $this->hash();
    }

    public function registrar(User $usuario, bool $aceptar): void
    {
        DB::transaction(function () use ($usuario, $aceptar): void {
            $actual = User::whereKey($usuario->id)->lockForUpdate()->firstOrFail();
            $actual->forceFill([
                'privacidad_version' => config('privacidad.version'), 'privacidad_aviso_hash' => $this->hash(),
                'privacidad_aceptada_en' => $aceptar ? now() : $actual->privacidad_aceptada_en,
                'privacidad_revocada_en' => $aceptar ? null : now(),
            ])->save();
            DB::table('consentimientos_privacidad')->insert([
                'user_id' => $actual->id, 'version' => config('privacidad.version'), 'aviso_hash' => $this->hash(),
                'accion' => $aceptar ? 'otorgado' : 'revocado', 'aviso_snapshot' => json_encode($this->contenido(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'registrado_en' => now(),
            ]);
            if (! $aceptar) {
                foreach (SolicitudSoporte::where('solicitante_id', $actual->id)->lockForUpdate()->get() as $caso) {
                    app(AtencionSoporte::class)->revocarTodos($caso, 'Autorización general revocada');
                }
                DB::table('predios_organizacion')->whereIn('predio_id', $actual->predios()->select('id'))->whereNull('revocado_en')->update(['revocado_en' => now()]);
            }
        });
        $usuario->refresh();
    }
}
