<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReadinessController extends Controller
{
    /**
     * Sonda ligera de disponibilidad y estabilidad para Traefik failover (/ready).
     * Exige que la instancia haya superado la ventana de estabilidad de arranque
     * (HA_FAILBACK_STABILITY_SECONDS) y verifique conectividad básica a BD y storage,
     * evitando failback prematuro y ciclos de flapping.
     */
    public function __invoke(): JsonResponse
    {
        $instance = config()->string('observability.instance_id', 'SINGLE');
        $role = config()->string('observability.instance_role', 'primary');
        $stabilitySeconds = max(0, (int) config('observability.failback_stability_seconds', 15));
        $bootFile = config()->string('observability.boot_epoch_file', '/tmp/agroruta-boot-epoch');

        $uptimeSeconds = $stabilitySeconds;
        if ($stabilitySeconds > 0 && is_file($bootFile)) {
            $raw = trim((string) @file_get_contents($bootFile));
            if ($raw !== '' && ctype_digit($raw)) {
                $uptimeSeconds = max(0, time() - (int) $raw);
            }
        }

        if ($stabilitySeconds > 0 && $uptimeSeconds < $stabilitySeconds) {
            return response()->json([
                'status' => 'warming_up',
                'instance' => $instance,
                'role' => $role,
                'uptime_seconds' => $uptimeSeconds,
                'stability_seconds' => $stabilitySeconds,
            ], 503);
        }

        $dbOk = false;
        try {
            DB::select('SELECT 1');
            $dbOk = true;
        } catch (Throwable) {
            $dbOk = false;
        }

        $storagePath = storage_path('app/private');
        $storageOk = is_dir($storagePath) && is_writable($storagePath);

        if (! $dbOk || ! $storageOk) {
            return response()->json([
                'status' => 'not_ready',
                'instance' => $instance,
                'role' => $role,
                'uptime_seconds' => $uptimeSeconds,
                'stability_seconds' => $stabilitySeconds,
                'checks' => [
                    'database' => $dbOk ? 'ok' : 'fail',
                    'storage' => $storageOk ? 'ok' : 'fail',
                ],
            ], 503);
        }

        return response()->json([
            'status' => 'ready',
            'instance' => $instance,
            'role' => $role,
            'uptime_seconds' => $uptimeSeconds,
            'stability_seconds' => $stabilitySeconds,
        ], 200);
    }
}
