<?php

use App\Services\Certificaciones\CatalogoCertificaciones;

// Prueba un servicio público sin navegador, rutas HTTP ni base de datos.
test('el catálogo enumera las cinco certificaciones disponibles', function () {
    $catalogo = new CatalogoCertificaciones;

    // La lista visible debe ofrecer exactamente las cinco rutas del producto.
    expect(array_column($catalogo->disponibles(), 'codigo'))->toBe([
        'BPA-SENASA',
        'ORGANICA-SENASA',
        'GLOBALGAP-IFA',
        'FAIRTRADE',
        'RAINFOREST-ALLIANCE',
    ]);
});

test('el catálogo rechaza una certificación que no ofrece', function () {
    $catalogo = new CatalogoCertificaciones;

    // Un código inventado no debe producir una ruta vacía que parezca válida.
    expect(fn () => $catalogo->obtener('CERTIFICACION-INEXISTENTE'))
        ->toThrow(InvalidArgumentException::class, 'La certificación elegida no está disponible.');
});
