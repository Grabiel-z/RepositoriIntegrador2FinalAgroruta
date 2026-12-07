<?php

namespace App\Http\Middleware;

use App\Services\Observability\VentanaRespaldo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RespetarVentanaRespaldo
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up')) {
            return $next($request);
        }
        $ventana = new VentanaRespaldo;
        $lock = $ventana->entrar();
        if ($lock === false) {
            return response('Respaldo en curso. Vuelve a intentar en unos instantes.', 503)->header('Retry-After', '30')->header('Cache-Control', 'no-store');
        }
        try {
            return $next($request);
        } finally {
            $ventana->salir($lock);
        }
    }
}
