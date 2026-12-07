<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class LimpiarMonitoreo extends Command
{
    protected $signature = 'monitoreo:limpiar';

    protected $description = 'Aplica la retención de eventos locales y reportes de pruebas';

    public function handle(): int
    {
        if (! config('monitoring.enabled')) {
            return self::SUCCESS;
        }
        foreach (['events' => (int) config('monitoring.raw_days'), 'runs' => (int) config('monitoring.report_days')] as $folder => $days) {
            foreach (glob(config('monitoring.path').'/'.$folder.'/*') ?: [] as $file) {
                if (is_file($file) && filemtime($file) < time() - $days * 86400) {
                    @unlink($file);
                }
            }
        }
        $this->info('Retención de monitoreo aplicada; se mantienen las evidencias originales del proyecto.');

        return self::SUCCESS;
    }
}
