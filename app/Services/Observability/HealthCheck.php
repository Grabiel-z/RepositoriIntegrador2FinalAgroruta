<?php

namespace App\Services\Observability;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HealthCheck
{
    /** @return array{status: string, checked_at: string, checks: array<string, array{status: string, duration_ms: int}>} */
    public function run(): array
    {
        $checks = [
            'database' => $this->check(fn () => DB::select('select 1')),
            'cache' => $this->check(function (): void {
                $key = 'healthcheck:'.Str::uuid();
                Cache::put($key, 'ok', 10);
                $available = Cache::pull($key) === 'ok';

                if (! $available) {
                    throw new \RuntimeException('El almacenamiento de caché no respondió.');
                }
            }),
            'storage' => $this->check(function (): void {
                $base = storage_path('app');
                $privado = storage_path('app/private');

                if (! is_dir($base) || ! is_readable($base) || ! is_writable($base)) {
                    throw new \RuntimeException('El almacenamiento de aplicación (/app/storage/app) no permite lectura y escritura.');
                }

                if (! is_dir($privado) || ! is_readable($privado) || ! is_writable($privado)) {
                    throw new \RuntimeException('El directorio privado (/app/storage/app/private) no permite lectura y escritura.');
                }
            }),
        ];

        return [
            'status' => collect($checks)->every(fn (array $check): bool => $check['status'] === 'ok') ? 'ok' : 'degraded',
            'checked_at' => now()->toIso8601String(),
            'checks' => $checks,
        ];
    }

    /** @param callable(): mixed $operation
     * @return array{status: string, duration_ms: int}
     */
    private function check(callable $operation): array
    {
        $startedAt = hrtime(true);

        try {
            $operation();

            return ['status' => 'ok', 'duration_ms' => (int) ((hrtime(true) - $startedAt) / 1_000_000)];
        } catch (\Throwable) {
            return ['status' => 'failed', 'duration_ms' => (int) ((hrtime(true) - $startedAt) / 1_000_000)];
        }
    }
}
