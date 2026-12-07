<?php

namespace App\Console\Commands;

use App\Models\SolicitudSoporte;
use App\Services\Monitoreo\RegistroTelemetria;
use App\Services\Soporte\SlaSoporte;
use Illuminate\Console\Command;

class MedirSlaSoporte extends Command
{
    protected $signature = 'soporte:medir-sla';

    protected $description = 'Publica los indicadores agregados de atención de los últimos 30 días';

    public function handle(SlaSoporte $sla, RegistroTelemetria $registro): int
    {
        $resumen = $sla->resumen(SolicitudSoporte::query());
        $registro->emit('support_sla', ['response' => $resumen['respuesta'], 'resolution' => $resumen['resolucion']]);
        $this->line(json_encode($resumen, JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
