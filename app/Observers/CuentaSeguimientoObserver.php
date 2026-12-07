<?php

namespace App\Observers;

use App\Models\User;
use App\Services\Seguimiento\AvisosVigencia;

class CuentaSeguimientoObserver
{
    public function updated(User $usuario): void
    {
        if ($usuario->wasChanged(['estado_cuenta', 'rol'])) {
            // Los avisos se reconstruyen con los permisos actuales en la siguiente revisión.
            app(AvisosVigencia::class)->invalidarTodos();
        }
    }
}
