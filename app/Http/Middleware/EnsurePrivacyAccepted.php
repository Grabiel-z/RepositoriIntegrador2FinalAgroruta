<?php

namespace App\Http\Middleware;

use App\Services\Privacidad\AvisoPrivacidad;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePrivacyAccepted
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $ruta = $request->route();
        $autenticada = $ruta && in_array('auth', $ruta->gatherMiddleware(), true);
        if ($autenticada && $request->user() && ! $request->routeIs('privacidad.*')
            && ! $request->is('settings', 'settings/*')
            && ! app(AvisoPrivacidad::class)->vigente($request->user())) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Revisa tu decisión de privacidad para continuar.', 'url' => route('privacidad.index')], 403);
            }

            return to_route('privacidad.index');
        }

        return $next($request);
    }
}
