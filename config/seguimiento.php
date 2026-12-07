<?php

return [
    'enabled' => (bool) env('SEGUIMIENTO_ENABLED', true),
    'zona' => 'America/Lima',
    'alertas_dias' => [7, 30],
    'muestra_minima' => 10,
    'archivos_lote' => 20,
    'reportes_dias' => 7,
];
