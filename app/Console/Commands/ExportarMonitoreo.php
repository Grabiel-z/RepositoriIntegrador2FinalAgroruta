<?php

namespace App\Console\Commands;

use App\Services\Monitoreo\InformesMonitoreo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ExportarMonitoreo extends Command
{
    protected $signature = 'monitoreo:reporte {run? : UUID; sin valor se usa la última ejecución} {--formato=pdf : pdf, csv o json}';

    protected $description = 'Exporta el reporte histórico desde la consola local, sin crear usuarios';

    public function handle(InformesMonitoreo $informes): int
    {
        if (! config('monitoring.enabled')) {
            $this->error('El monitoreo está desactivado.');

            return self::FAILURE;
        }
        $run = $this->argument('run') ?? ($informes->listar()[0]['id'] ?? null);
        $format = $this->option('formato');
        if (! is_string($run) || ! Str::isUuid($run) || ! in_array($format, ['pdf', 'csv', 'json'], true)) {
            $this->error('Indica una ejecución existente y formato pdf, csv o json.');

            return self::FAILURE;
        }
        $source = config('monitoring.path').'/runs/'.$run.'.json';
        if (! is_file($source)) {
            $this->error('No existe esa ejecución.');

            return self::FAILURE;
        }
        $report = json_decode((string) file_get_contents($source), true);
        if (! is_array($report)) {
            $this->error('No se pudo leer el informe.');

            return self::FAILURE;
        }
        $directory = storage_path('app/private/monitoring-export');
        File::ensureDirectoryExists($directory);
        $path = $directory.'/'.$run.'.'.$format;
        File::put($path, match ($format) {
            'pdf' => $informes->pdf($report), 'csv' => $informes->csv($report), default => (string) file_get_contents($source)
        });
        $this->info('Reporte exportado: '.$path);

        return self::SUCCESS;
    }
}
