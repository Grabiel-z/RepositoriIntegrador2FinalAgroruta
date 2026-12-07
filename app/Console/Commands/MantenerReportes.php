<?php

namespace App\Console\Commands;

use App\Services\Almacenamiento\LimpiezaArchivosPendientes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MantenerReportes extends Command
{
    protected $signature = 'seguimiento:mantener-reportes';

    protected $description = 'Caduca archivos generados y recupera reportes interrumpidos';

    public function handle(LimpiezaArchivosPendientes $limpieza): int
    {
        $idsPendientes = [];
        $caducados = DB::table('reportes_consolidados')
            ->where('vence_en', '<', now())
            ->where('estado', '!=', 'caducado')
            ->orderBy('created_at')
            ->pluck('id');

        foreach ($caducados as $reporteId) {
            DB::transaction(function () use ($reporteId, $limpieza, &$idsPendientes): void {
                $actualizados = DB::table('reportes_consolidados')
                    ->where('id', $reporteId)
                    ->where('estado', '!=', 'caducado')
                    ->update(['estado' => 'caducado', 'captura' => '{}', 'filtros' => '{}', 'error' => null, 'updated_at' => now()]);

                if ($actualizados > 0) {
                    $idsPendientes = [...$idsPendientes, ...$limpieza->registrar([], ['reportes/'.$reporteId])];
                }
            });
        }

        if ($idsPendientes !== []) {
            $limpieza->procesar($idsPendientes);
        }

        DB::table('reportes_consolidados')->where('estado', 'procesando')->where('updated_at', '<', now()->subMinutes(10))->update(['estado' => 'fallido', 'error' => 'La generación se interrumpió. Puedes reintentar.', 'updated_at' => now()]);

        return self::SUCCESS;
    }
}
