<?php

namespace App\Http\Controllers;

use App\Services\Observability\HealthCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class OperationalHealthController extends Controller
{
    public function __invoke(HealthCheck $healthCheck): JsonResponse
    {
        $result = $healthCheck->run();
        $result['instance'] = config()->string('observability.instance_id', 'SINGLE');
        $result['role'] = config()->string('observability.instance_role', 'primary');

        if ($result['status'] !== 'ok') {
            Log::error('Chequeo operacional degradado', ['event' => 'healthcheck', 'instance' => $result['instance'], 'checks' => $result['checks']]);
        }

        return response()->json($result, $result['status'] === 'ok' ? 200 : 503);
    }
}
