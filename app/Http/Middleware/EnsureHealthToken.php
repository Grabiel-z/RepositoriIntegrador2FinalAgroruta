<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHealthToken
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('observability.health_token');
        $provided = (string) $request->header('X-Health-Token');

        abort_if($expected === '' || ! hash_equals($expected, $provided), 404);

        return $next($request);
    }
}
