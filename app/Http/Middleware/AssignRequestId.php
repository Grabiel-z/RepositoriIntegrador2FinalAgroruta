<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignRequestId
{
    /**
     * Añade trazabilidad sin capturar cuerpos, parámetros, credenciales ni PII.
     * El contexto se limpia explícitamente porque Octane reutiliza workers.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = Str::uuid()->toString();
        $startedAt = hrtime(true);
        Log::shareContext(['request_id' => $requestId]);

        try {
            $response = $next($request);
            $duration = (int) ((hrtime(true) - $startedAt) / 1_000_000);

            if ($response->getStatusCode() >= 400 || $duration >= config('observability.slow_request_ms')) {
                Log::warning('Solicitud que requiere revisión', [
                    'event' => 'http_request',
                    'instance' => config()->string('observability.instance_id', 'SINGLE'),
                    'method' => $request->method(),
                    'path' => $request->route()?->uri() ?? 'unmatched',
                    'route' => $request->route()?->getName(),
                    'status' => $response->getStatusCode(),
                    'duration_ms' => $duration,
                ]);
            }

            $response->headers->set('X-Request-Id', $requestId);

            return $response;
        } finally {
            Log::withoutContext(['request_id']);
            Log::flushSharedContext();
        }
    }
}
