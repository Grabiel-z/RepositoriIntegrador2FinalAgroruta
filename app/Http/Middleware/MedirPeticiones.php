<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MedirPeticiones
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('monitoring.enabled')) {
            $request->attributes->set('_monitoring', ['start' => hrtime(true), 'queries' => 0, 'db_ms' => 0.0]);
        }

        $response = $next($request);
        $response->headers->set('X-AgroRuta-Instance', config()->string('observability.instance_id', 'SINGLE'));

        return $response;
    }
}
