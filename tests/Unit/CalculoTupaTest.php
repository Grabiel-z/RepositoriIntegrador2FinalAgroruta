<?php

use App\Models\RequisitoRoadmap;

// Esta regla calcula un importe sin consultar la base ni abrir una pantalla.
test('la tasa TUPA suma base y costo por hectárea', function () {
    $resultado = RequisitoRoadmap::calcularTupaSns024(2.5);

    // Ejemplo trabajado: S/ 115,50 + 2,5 × S/ 25,00 = S/ 178,00.
    expect($resultado['tarifa_base'])->toBe(115.5)
        ->and($resultado['costo_variable'])->toBe(62.5)
        ->and($resultado['monto_total'])->toBe(178.0)
        ->and($resultado['codigo_tributo'])->toBe('0422');
});

test('la tasa TUPA redondea a céntimos', function () {
    $resultado = RequisitoRoadmap::calcularTupaSns024(0.333);

    // 0,333 × 25 = 8,325; el sistema cobra céntimos, no fracciones menores.
    expect($resultado['costo_variable'])->toBe(8.33)
        ->and($resultado['monto_total'])->toBe(123.83);
});
