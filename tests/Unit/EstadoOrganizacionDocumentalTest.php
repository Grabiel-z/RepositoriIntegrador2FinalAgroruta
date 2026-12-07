<?php

use App\Models\DocumentoRequisito;
use App\Models\RequisitoRoadmap;
use App\Services\Expediente\EstadoOrganizacionDocumental;

/** Crea un paso sin guardarlo: el test solo evalúa la regla pública de resumen. */
function requisitoUnitarioConLista(): RequisitoRoadmap
{
    $requisito = new RequisitoRoadmap([
        'origen_regla' => ['documentos_organizacion' => [
            ['codigo' => 'solicitud_vuce', 'nombre' => 'Solicitud VUCE'],
            ['codigo' => 'croquis_predio', 'nombre' => 'Croquis del predio'],
        ]],
    ]);
    $requisito->setRelation('versionRequisito', null);

    return $requisito;
}

test('un paso sin archivos informa que aún no se organizó nada', function () {
    $resultado = (new EstadoOrganizacionDocumental)->paraRequisito(requisitoUnitarioConLista(), collect());

    // Dos tipos son esperados, pero todavía no hay archivos guardados.
    expect($resultado['estado'])->toBe('sin_archivos')
        ->and($resultado['total_documentos'])->toBe(0)
        ->and($resultado['total_lista'])->toBe(2);
});

test('un archivo de dos tipos deja el expediente en proceso', function () {
    $archivos = collect([new DocumentoRequisito(['tipo_documento_codigo' => 'solicitud_vuce'])]);

    $resultado = (new EstadoOrganizacionDocumental)->paraRequisito(requisitoUnitarioConLista(), $archivos);

    // El resumen cuenta el tipo relacionado y muestra el avance incompleto.
    expect($resultado['estado'])->toBe('en_proceso')
        ->and($resultado['documentos_relacionados'])->toBe(1)
        ->and($resultado['total_lista'])->toBe(2);
});

test('los dos tipos organizados no se presentan como aprobados por una entidad', function () {
    $archivos = collect([
        new DocumentoRequisito(['tipo_documento_codigo' => 'solicitud_vuce']),
        new DocumentoRequisito(['tipo_documento_codigo' => 'croquis_predio']),
    ]);

    $resultado = (new EstadoOrganizacionDocumental)->paraRequisito(requisitoUnitarioConLista(), $archivos);

    // Guardar archivos completa la lista, pero no acredita una aprobación oficial.
    expect($resultado['estado'])->toBe('documentos_guardados')
        ->and($resultado['documentos_relacionados'])->toBe(2)
        ->and($resultado['mensaje'])->toContain('Su aceptación debe confirmarse');
});
