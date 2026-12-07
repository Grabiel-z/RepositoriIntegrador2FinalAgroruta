<?php

return [
    // Objetivos iniciales del piloto en tiempo corrido; requieren aceptación operativa.
    'sla' => [
        'politica' => env('SOPORTE_SLA_POLITICA', 'piloto-v1'),
        'respuesta_minutos' => (int) env('SOPORTE_SLA_RESPUESTA_MINUTOS', 480),
        'resolucion_minutos' => (int) env('SOPORTE_SLA_RESOLUCION_MINUTOS', 2880),
    ],
];
