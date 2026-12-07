<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Seguimiento\ReportesConsolidados;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerarReporteConsolidado implements ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    public function __construct(public string $id) {}

    public function handle(ReportesConsolidados $servicio): void
    {
        if (! DB::table('reportes_consolidados')->where('id', $this->id)->where('estado', 'pendiente')->where('vence_en', '>', now())->update(['estado' => 'procesando', 'updated_at' => now()])) {
            return;
        }
        try {
            $reporte = DB::table('reportes_consolidados')->where('id', $this->id)->firstOrFail();
            $captura = json_decode($reporte->captura, true, flags: JSON_THROW_ON_ERROR);
            $servicio->autorizar(User::findOrFail((int) $reporte->user_id), $captura);
            $servicio->generar($this->id, $captura);
            // Una suspensión o supresión concurrente también invalida el resultado.
            $servicio->autorizar(User::findOrFail((int) $reporte->user_id), $captura);
            if (! DB::table('reportes_consolidados')->where('id', $this->id)->where('estado', 'procesando')->where('vence_en', '>', now())->exists()) {
                Storage::disk('local')->deleteDirectory('reportes/'.$this->id);

                return;
            }
            if (! DB::table('reportes_consolidados')->where('id', $this->id)->where('estado', 'procesando')->where('vence_en', '>', now())->update(['estado' => 'listo', 'error' => null, 'updated_at' => now()])) {
                Storage::disk('local')->deleteDirectory('reportes/'.$this->id);
            }
        } catch (Throwable $error) {
            Storage::disk('local')->deleteDirectory('reportes/'.$this->id);
            DB::table('reportes_consolidados')->where('id', $this->id)->where('estado', 'procesando')->update(['estado' => 'fallido', 'error' => 'No se pudo generar el reporte. Revisa los permisos o reintenta.', 'updated_at' => now()]);
            report($error);
        }
    }
}
