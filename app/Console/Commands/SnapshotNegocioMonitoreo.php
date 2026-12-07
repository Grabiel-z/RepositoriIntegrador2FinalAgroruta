<?php

namespace App\Console\Commands;

use App\Models\AdjuntoSoporte;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\Predio;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Services\Monitoreo\RegistroTelemetria;
use App\Services\Soporte\SlaSoporte;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SnapshotNegocioMonitoreo extends Command
{
    protected $signature = 'monitoreo:snapshot-negocio';

    protected $description = 'Emite un snapshot agregado de indicadores de negocio y colas sin datos personales';

    public function handle(RegistroTelemetria $registro, SlaSoporte $sla): int
    {
        if (! $registro->enabled) {
            return self::SUCCESS;
        }

        $estadosBase = [
            'abierto' => 0,
            'en_atencion' => 0,
            'esperando_agricultor' => 0,
            'resuelto' => 0,
            'cerrado' => 0,
        ];
        $porEstadoRaw = SolicitudSoporte::query()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->all();
        foreach ($porEstadoRaw as $estado => $total) {
            if (array_key_exists((string) $estado, $estadosBase)) {
                $estadosBase[(string) $estado] = (int) $total;
            }
        }

        $prioridadesBase = [
            'baja' => 0,
            'media' => 0,
            'alta' => 0,
            'critica' => 0,
        ];
        $porPrioridadRaw = SolicitudSoporte::query()
            ->selectRaw('prioridad, count(*) as total')
            ->groupBy('prioridad')
            ->pluck('total', 'prioridad')
            ->all();
        foreach ($porPrioridadRaw as $prioridad => $total) {
            if (array_key_exists((string) $prioridad, $prioridadesBase)) {
                $prioridadesBase[(string) $prioridad] = (int) $total;
            }
        }

        $incidentesResueltos = SolicitudSoporte::query()
            ->where(function ($query): void {
                $query->whereNotNull('resuelto_en')
                    ->orWhereIn('estado', ['resuelto', 'cerrado']);
            })
            ->count();

        $documentos = [
            'requisito' => DocumentoRequisito::query()->count(),
            'certificacion' => DocumentoCertificacion::query()->count(),
            'adjunto' => AdjuntoSoporte::query()->count(),
        ];

        $documentosBytes = [
            'requisito' => (int) DocumentoRequisito::query()->sum('tamano_bytes'),
            'certificacion' => (int) DocumentoCertificacion::query()->sum('tamano_bytes'),
            'adjunto' => (int) AdjuntoSoporte::query()->sum('tamano_bytes'),
        ];

        $jobsPendientes = (int) DB::table('jobs')->count();
        $jobsFallidos = (int) DB::table('failed_jobs')->count();
        $correosEncolados = (int) DB::table('jobs')
            ->where(function ($query): void {
                $query->where('payload', 'like', '%SendQueuedNotifications%')
                    ->orWhere('payload', 'like', '%SendQueuedMailable%');
            })
            ->count();

        $resumenSla = $sla->resumen(SolicitudSoporte::query());

        $payload = [
            'solicitudes_estado' => $estadosBase,
            'solicitudes_prioridad' => $prioridadesBase,
            'incidentes_resueltos' => $incidentesResueltos,
            'documentos' => $documentos,
            'documentos_bytes' => $documentosBytes,
            'jobs_pendientes' => $jobsPendientes,
            'jobs_fallidos' => $jobsFallidos,
            'correos_encolados' => $correosEncolados,
            'predios_total' => Predio::query()->count(),
            'usuarios_total' => User::query()->count(),
        ];

        $registro->emit('business_snapshot', $payload);
        $registro->emit('support_sla', [
            'response' => $resumenSla['respuesta'],
            'resolution' => $resumenSla['resolucion'],
        ]);

        $this->line(json_encode($payload, JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
