<?php

namespace App\Http\Controllers;

use App\Services\Monitoreo\InformesMonitoreo;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MonitoreoController extends Controller
{
    public function index(InformesMonitoreo $informes): InertiaResponse
    {
        abort_unless(config('monitoring.enabled'), 503, 'El monitoreo está desactivado.');

        return Inertia::render('administracion/monitoreo', ['informes' => $informes->listar(), 'grafana' => config('monitoring.grafana_url')]);
    }

    public function descargar(string $run, string $format, InformesMonitoreo $informes): Response
    {
        abort_unless(config('monitoring.enabled'), 503);
        abort_unless(in_array($format, ['json', 'csv', 'pdf', 'xml', 'md'], true), 404);
        $base = config('monitoring.path').'/runs/'.$run;
        abort_unless(is_file($base.'.json'), 404);
        $report = json_decode((string) file_get_contents($base.'.json'), true);
        abort_unless(is_array($report), 404);
        $mime = 'application/json';
        if ($format === 'pdf') {
            $body = $informes->pdf($report);
            $mime = 'application/pdf';
        } elseif ($format === 'csv') {
            $body = $informes->csv($report);
            $mime = 'text/csv; charset=utf-8';
        } else {
            abort_unless(is_file($base.'.'.$format), 404);
            $body = (string) file_get_contents($base.'.'.$format);
            $mime = match ($format) {
                'xml' => 'application/xml', 'md' => 'text/markdown; charset=utf-8', default => $mime
            };
        }

        return response($body, 200, ['Content-Type' => $mime, 'Content-Disposition' => 'attachment; filename="AgroRuta-monitoreo-'.$run.'.'.$format.'"', 'Cache-Control' => 'private, no-store']);
    }
}
