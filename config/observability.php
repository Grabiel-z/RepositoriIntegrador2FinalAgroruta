<?php

return [
    'trusted_proxies' => env('TRUSTED_PROXIES', '*'),
    /* Token exclusivo para el monitor externo. Nunca se expone en el frontend. */
    'health_token' => env('HEALTHCHECK_TOKEN'),

    /* Las solicitudes lentas se registran sin incluir parámetros ni cuerpos. */
    'slow_request_ms' => (int) env('SLOW_REQUEST_MS', 1500),

    /* Identificador no sensible de instancia web para trazabilidad Active-Passive A/B. */
    'instance_id' => strtoupper(trim((string) env('INSTANCE_ID', 'SINGLE'))) ?: 'SINGLE',
    'instance_role' => strtolower(trim((string) env('INSTANCE_ROLE', 'primary'))) ?: 'primary',

    /* Ventana de estabilidad mínima (segundos) antes de que /ready devuelva 200 (evita failback prematuro y flapping). */
    'failback_stability_seconds' => max(0, (int) env('HA_FAILBACK_STABILITY_SECONDS', 15)),
    'boot_epoch_file' => (string) env('HA_BOOT_EPOCH_FILE', '/tmp/agroruta-boot-epoch'),
];
