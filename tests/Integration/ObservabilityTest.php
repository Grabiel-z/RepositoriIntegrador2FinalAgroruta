<?php

use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;

test('el endpoint operacional requiere un token y no expone detalles sin autorización', function () {
    config(['observability.health_token' => 'a-secure-health-token-with-more-than-32-characters']);

    $this->getJson('/ops/health')->assertNotFound();
});

test('los logs de una recuperación lenta no conservan tokens ni parámetros', function () {
    config(['observability.slow_request_ms' => 0]);
    $handler = new TestHandler;
    Log::getLogger()->pushHandler($handler);

    $this->get('/reset-password/TOKEN_FICTICIO_QA?email=privado@example.test')->assertOk();

    $records = collect($handler->getRecords())->filter(fn ($record) => ($record->context['event'] ?? '') === 'http_request');
    expect($records)->toHaveCount(1);
    $context = $records->first()->context;
    expect($context['path'])->toBe('reset-password/{token}')
        ->and(json_encode($context))->not->toContain('TOKEN_FICTICIO_QA', 'privado@example.test');
});

test('el endpoint operacional comprueba dependencias sin exponer datos sensibles', function () {
    $token = 'a-secure-health-token-with-more-than-32-characters';
    config([
        'observability.health_token' => $token,
        'cache.default' => 'array',
    ]);

    $this->withHeader('X-Health-Token', $token)
        ->getJson('/ops/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonStructure([
            'checked_at',
            'checks' => [
                'database' => ['status', 'duration_ms'],
                'cache' => ['status', 'duration_ms'],
                'storage' => ['status', 'duration_ms'],
            ],
        ])
        ->assertHeader('X-Request-Id');
});
