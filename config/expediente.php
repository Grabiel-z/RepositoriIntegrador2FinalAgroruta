<?php

return [
    // Límites operativos configurables. Se aplican antes de guardar un archivo.
    'max_archivos_por_paso' => (int) env('EXPEDIENTE_MAX_ARCHIVOS_POR_PASO', 20),
    'max_archivos_por_predio' => (int) env('EXPEDIENTE_MAX_ARCHIVOS_POR_PREDIO', 150),
    'max_bytes_por_predio' => (int) env('EXPEDIENTE_MAX_BYTES_POR_PREDIO', 524_288_000), // 500 MB
    'max_archivos_por_usuario' => (int) env('EXPEDIENTE_MAX_ARCHIVOS_POR_USUARIO', 500),
    'max_bytes_por_usuario' => (int) env('EXPEDIENTE_MAX_BYTES_POR_USUARIO', 1_073_741_824), // 1 GB

    // No hay eliminación automática: el productor controla la eliminación de
    // sus copias. En producción se requiere almacenamiento privado persistente
    // y copias de seguridad antes de prometer una conservación determinada.
    'eliminacion_automatica' => false,
];
