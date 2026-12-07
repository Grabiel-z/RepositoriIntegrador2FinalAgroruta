<?php

use App\Models\DocumentoRequisito;
use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array{0: User, 1: RequisitoRoadmap} */
function requisitoConChecklist(array $attributes = []): array
{
    $user = User::factory()->create();
    $predio = Predio::create([
        'user_id' => $user->id,
        'nombre_unidad' => 'Fundo Expediente',
        'cultivo' => 'Mango',
        'variedad' => 'Edward',
        'hectareas' => 2.5,
        'departamento' => 'Piura',
        'provincia' => 'Morropón',
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)',
        'perfil_comprador' => 'Importador comercial estadounidense',
    ]);

    return [$user, RequisitoRoadmap::create([
        'predio_id' => $predio->id,
        'codigo_tramite' => 'SNS-024',
        'nombre' => 'Certificación del lugar de producción',
        'categoria' => 'legal',
        'estado' => 'en_revision',
        'visible_en_roadmap' => true,
        'costo_calculado' => 0,
        'origen_regla' => [
            'ruta' => ['orden_etapa' => 2, 'etapa_nombre' => '2. Cumple los requisitos fitosanitarios'],
            'documentos_organizacion' => [
                ['codigo' => 'solicitud_vuce', 'nombre' => 'Solicitud VUCE'],
                ['codigo' => 'croquis_predio', 'nombre' => 'Croquis del predio'],
            ],
        ],
        ...$attributes,
    ])];
}

test('el roadmap resume los documentos organizados de cada paso sin presentarlos como aprobados', function () {
    [$user, $requisito] = requisitoConChecklist();
    DocumentoRequisito::create([
        'requisito_roadmap_id' => $requisito->id,
        'user_id' => $user->id,
        'tipo_documento_codigo' => 'solicitud_vuce',
        'nombre_original' => 'solicitud.pdf',
        'ruta_archivo' => 'expedientes/test/solicitud.pdf',
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 100,
    ]);

    $this->actingAs($user)
        ->get(route('roadmap.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('roadmap/index')
            ->where('requisitos.0.organizacion_documental.estado', 'en_proceso')
            ->where('requisitos.0.organizacion_documental.documentos_relacionados', 1)
            ->where('requisitos.0.organizacion_documental.total_lista', 2)
        );
});

test('mis archivos filtra por etapa, tipo y próximos vencimientos', function () {
    [$user, $requisito] = requisitoConChecklist();
    DocumentoRequisito::create([
        'requisito_roadmap_id' => $requisito->id,
        'user_id' => $user->id,
        'tipo_documento_codigo' => 'solicitud_vuce',
        'nombre_original' => 'solicitud.pdf',
        'ruta_archivo' => 'expedientes/test/solicitud.pdf',
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 100,
        'fecha_vencimiento' => today()->addDays(10),
    ]);
    DocumentoRequisito::create([
        'requisito_roadmap_id' => $requisito->id,
        'user_id' => $user->id,
        'tipo_documento_codigo' => 'croquis_predio',
        'nombre_original' => 'croquis.pdf',
        'ruta_archivo' => 'expedientes/test/croquis.pdf',
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 100,
        'fecha_vencimiento' => today()->subDay(),
    ]);

    $this->actingAs($user)
        ->get(route('expediente.index', ['etapa' => 2, 'tipo' => 'solicitud_vuce', 'vencimiento' => 'proximos_30_dias']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('expediente/index')
            ->has('documentos', 1)
            ->where('documentos.0.nombre_original', 'solicitud.pdf')
            ->where('documentos.0.estado_vencimiento', 'proximo')
            ->where('resumen.proximos_30_dias', 1)
            ->where('resumen.vencidos', 1)
            ->where('resumen.checklist_organizado', 2)
            ->where('resumen.checklist_total', 2)
            ->has('checklists', 1)
            ->where('checklists.0.items.0.organizado', true)
            ->where('checklists.0.items.1.organizado', true)
            ->has('alertas_vencimiento', 2)
            ->where('alertas_vencimiento.0.estado_vencimiento', 'vencido')
        );
});

test('el checklist muestra evidencias pendientes aun cuando el paso todavía no tiene archivos', function () {
    [$user] = requisitoConChecklist();

    $this->actingAs($user)
        ->get(route('expediente.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('expediente/index')
            ->where('resumen.total_documentos', 0)
            ->where('resumen.checklist_organizado', 0)
            ->where('resumen.checklist_total', 2)
            ->has('checklists', 1)
            ->where('checklists.0.items.0.organizado', false)
            ->where('checklists.0.items.1.organizado', false)
        );
});

test('la subida respeta el límite configurable de archivos por paso', function () {
    Storage::fake('local');
    Config::set('expediente.max_archivos_por_paso', 1);
    [$user, $requisito] = requisitoConChecklist();
    DocumentoRequisito::create([
        'requisito_roadmap_id' => $requisito->id,
        'user_id' => $user->id,
        'nombre_original' => 'existente.pdf',
        'ruta_archivo' => 'expedientes/test/existente.pdf',
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 100,
    ]);

    $this->actingAs($user)
        ->from(route('requisitos.show', $requisito->id))
        ->post(route('requisitos.documentos.store', $requisito), [
            'archivo' => UploadedFile::fake()->create('nuevo.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect(route('requisitos.show', $requisito->id))
        ->assertSessionHasErrors('archivo');

    expect(DocumentoRequisito::count())->toBe(1);
});
