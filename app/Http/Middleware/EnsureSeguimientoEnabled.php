<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSeguimientoEnabled
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('seguimiento.enabled'), 503, 'El seguimiento está temporalmente en mantenimiento.');
        abort_if($request->user()?->rol->value !== 'agricultor' && ! config('gestion.enabled'), 503);

        return $next($request);
    }
}
