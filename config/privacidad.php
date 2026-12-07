<?php

return [
    'version' => 'pe-piloto-2026-11-04',
    'modo' => env('PRIVACY_MODE', 'demostracion'),
    'politicas_aprobadas' => env('PRIVACY_POLITICAS_APROBADAS', false),
    'responsable' => env('PRIVACY_RESPONSABLE', ''),
    'domicilio' => env('PRIVACY_DOMICILIO', ''),
    'contacto' => env('PRIVACY_CONTACTO', ''),
    'proveedores' => env('PRIVACY_PROVEEDORES', ''),
    'conservacion' => env('PRIVACY_CONSERVACION', 'Durante la prestación solicitada; al terminar se revisan la supresión, el bloqueo y las obligaciones de conservación justificadas. No se ofrece conservación indefinida.'),
    // Metas operativas propuestas; no sustituyen plazos legales ni autorizan borrados masivos.
    'cola_local_horas' => 24,
    'revision_inactividad_dias' => 365,
];
