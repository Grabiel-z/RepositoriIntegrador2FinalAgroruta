<?php

namespace App\Console\Commands;

use App\Services\Observability\HealthCheck;
use Illuminate\Console\Command;

class ComprobarSalud extends Command
{
    protected $signature = 'agroruta:comprobar-salud {--json : Emite un resultado legible por un monitor}';

    protected $description = 'Comprueba base de datos, caché y almacenamiento sin exponer datos';

    public function handle(HealthCheck $healthCheck): int
    {
        $result = $healthCheck->run();

        if ($this->option('json')) {
            $this->line((string) json_encode($result, JSON_UNESCAPED_UNICODE));
        } else {
            foreach ($result['checks'] as $name => $check) {
                $this->line(sprintf('%s: %s (%d ms)', $name, $check['status'], $check['duration_ms']));
            }
        }

        return $result['status'] === 'ok' ? self::SUCCESS : self::FAILURE;
    }
}
