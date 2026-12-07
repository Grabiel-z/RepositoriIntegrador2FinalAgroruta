<?php

namespace App\Services\Observability;

use RuntimeException;

class VentanaRespaldo
{
    /** @return resource|false|null */
    public function entrar(bool $esperar = false)
    {
        $ruta = config()->string('operacion.lock_path');
        if ($ruta === '') {
            return null;
        }
        // El kernel libera ambos bloqueos incluso tras SIGKILL. No existen
        // marcadores persistentes que puedan dejar cerrada la aplicación.
        $intencion = fopen($ruta.'.writer', 'r');
        if ($intencion === false) {
            throw new RuntimeException('Falta el control del escritor de respaldos.');
        }
        if (! flock($intencion, LOCK_SH | ($esperar ? 0 : LOCK_NB))) {
            fclose($intencion);

            return false;
        }
        $archivo = fopen($ruta, 'r');
        if ($archivo === false) {
            $this->salir($intencion);
            throw new RuntimeException('No está disponible el control de respaldos.');
        }
        if (! flock($archivo, LOCK_SH | ($esperar ? 0 : LOCK_NB))) {
            fclose($archivo);
            $this->salir($intencion);

            return false;
        }
        $this->salir($intencion);

        return $archivo;
    }

    /** @param resource|false|null $archivo */
    public function salir($archivo): void
    {
        if (is_resource($archivo)) {
            flock($archivo, LOCK_UN);
            fclose($archivo);
        }
    }
}
