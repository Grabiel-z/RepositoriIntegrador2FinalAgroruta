<?php

namespace App\Console\Commands;

use App\Services\Almacenamiento\LimpiezaArchivosPendientes;
use Illuminate\Console\Command;

class LimpiarArchivosPendientes extends Command
{
    protected $signature = 'almacenamiento:limpiar-pendientes {--limite=100 : Máximo de registros a procesar} {--forzar : Procesa incluso elementos programados para reintento posterior}';

    protected $description = 'Elimina de forma durable y reintentable los archivos y directorios pendientes de borrado';

    public function handle(LimpiezaArchivosPendientes $limpieza): int
    {
        $limite = max(1, (int) $this->option('limite'));
        $resultado = $limpieza->procesar(null, $limite, (bool) $this->option('forzar'));

        $this->info(sprintf(
            'Limpieza completada: %d eliminados, %d con reintento pendiente.',
            $resultado['eliminados'],
            $resultado['fallidos'],
        ));

        return $resultado['fallidos'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
