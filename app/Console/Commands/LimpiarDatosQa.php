<?php

namespace App\Console\Commands;

use App\Models\AdjuntoSoporte;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Support\CorreosSinteticos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LimpiarDatosQa extends Command
{
    protected $signature = 'qa:limpiar {--purge-all : Elimina también las cuentas @qa.agroruta.test y sus predios base}';

    protected $description = 'Elimina de forma segura únicamente registros temporales y archivos generados por cuentas QA (@qa.agroruta.test), sin afectar usuarios reales';

    public function handle(): int
    {
        $dominio = CorreosSinteticos::dominioQa();
        $qaUserIds = User::query()
            ->where('email', 'like', "%@{$dominio}")
            ->pluck('id')
            ->all();

        $purgeAll = (bool) $this->option('purge-all');

        if ($qaUserIds === []) {
            $this->line(json_encode([
                'status' => 'ok',
                'qa_domain' => $dominio,
                'purge_all' => $purgeAll,
                'qa_users_found' => 0,
                'deleted' => [
                    'solicitudes_soporte' => 0,
                    'adjuntos_archivos' => 0,
                    'documentos_requisito' => 0,
                    'documentos_certificacion' => 0,
                    'notificaciones' => 0,
                    'registros_auditoria' => 0,
                    'usuarios_qa' => 0,
                ],
            ], JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        $rutasDisco = [];
        $stats = [
            'solicitudes_soporte' => 0,
            'adjuntos_archivos' => 0,
            'documentos_requisito' => 0,
            'documentos_certificacion' => 0,
            'notificaciones' => 0,
            'registros_auditoria' => 0,
            'usuarios_qa' => 0,
        ];

        DB::transaction(function () use ($qaUserIds, $purgeAll, &$rutasDisco, &$stats): void {
            // 1. Solicitudes de soporte creadas por cuentas QA y sus archivos adjuntos.
            $solicitudIds = SolicitudSoporte::query()
                ->whereIn('solicitante_id', $qaUserIds)
                ->pluck('id')
                ->all();

            if ($solicitudIds !== []) {
                $adjuntos = AdjuntoSoporte::query()
                    ->whereIn('solicitud_soporte_id', $solicitudIds)
                    ->get(['id', 'ruta_archivo']);
                foreach ($adjuntos as $adjunto) {
                    $rutasDisco[] = $adjunto->ruta_archivo;
                    $stats['adjuntos_archivos']++;
                }

                $stats['solicitudes_soporte'] = SolicitudSoporte::query()
                    ->whereIn('id', $solicitudIds)
                    ->delete();
            }

            // 2. Documentos de requisito temporales creados por cuentas QA (conserva canary salvo --purge-all).
            $docsReqQuery = DocumentoRequisito::query()->whereIn('user_id', $qaUserIds);
            if (! $purgeAll) {
                $docsReqQuery->where('ruta_archivo', '!=', PrepararCuentasQa::RUTA_CANARY);
            }
            $docsReq = $docsReqQuery->get(['id', 'ruta_archivo']);
            foreach ($docsReq as $doc) {
                $rutasDisco[] = $doc->ruta_archivo;
            }
            if ($docsReq->isNotEmpty()) {
                $stats['documentos_requisito'] = DocumentoRequisito::query()
                    ->whereIn('id', $docsReq->pluck('id')->all())
                    ->delete();
            }

            // 3. Documentos de certificación subidos por cuentas QA.
            $docsCert = DocumentoCertificacion::query()
                ->whereIn('user_id', $qaUserIds)
                ->get(['id', 'ruta_archivo']);
            foreach ($docsCert as $doc) {
                $rutasDisco[] = $doc->ruta_archivo;
            }
            if ($docsCert->isNotEmpty()) {
                $stats['documentos_certificacion'] = DocumentoCertificacion::query()
                    ->whereIn('id', $docsCert->pluck('id')->all())
                    ->delete();
            }

            // 4. Notificaciones in-app y auditoría asociadas únicamente a cuentas QA.
            $stats['notificaciones'] = DB::table('notifications')
                ->where('notifiable_type', User::class)
                ->whereIn('notifiable_id', $qaUserIds)
                ->delete();

            $stats['registros_auditoria'] = RegistroAuditoria::query()
                ->whereIn('actor_id', $qaUserIds)
                ->delete();

            if ($purgeAll) {
                DB::table('sessions')->whereIn('user_id', $qaUserIds)->delete();
                DB::table('consentimientos_privacidad')->whereIn('user_id', $qaUserIds)->delete();
                $stats['usuarios_qa'] = User::query()->whereIn('id', $qaUserIds)->delete();
            }
        });

        foreach (array_unique($rutasDisco) as $ruta) {
            if ($ruta !== '' && Storage::disk('local')->exists($ruta)) {
                Storage::disk('local')->delete($ruta);
            }
        }

        $this->line(json_encode([
            'status' => 'ok',
            'qa_domain' => $dominio,
            'purge_all' => $purgeAll,
            'qa_users_found' => count($qaUserIds),
            'real_users_preserved' => User::query()->where('email', 'not like', "%@{$dominio}")->count(),
            'deleted' => $stats,
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
