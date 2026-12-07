<?php

namespace App\Jobs;

use App\Services\Almacenamiento\LimpiezaArchivosPendientes;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcesarLimpiezaArchivos implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    /** @param list<int> $ids */
    public function __construct(public array $ids = []) {}

    public function handle(LimpiezaArchivosPendientes $limpieza): void
    {
        $limpieza->procesar($this->ids !== [] ? $this->ids : null);
    }
}
