<?php

use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use App\Models\VersionRequisito;
use App\Services\Roadmap\RoadmapRuleEngine;
use Database\Seeders\RoadmapCatalogSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoadmapCatalogSeeder::class);
});

/** @param array<string, mixed> $attributes */
function mangoPilotPredio(array $attributes = []): Predio
{
    $user = User::factory()->create();

    return Predio::create([
        'user_id' => $user->id,
        'nombre_unidad' => 'Fundo Piloto Mango',
        'cultivo' => 'Mango',
        'nombre_cientifico' => 'Mangifera indica',
        'variedad' => 'Edward',
        'presentacion' => 'fresco',
        'uso_producto' => 'consumo',
        'hectareas' => 3.00,
        'departamento' => 'Piura',
        'provincia' => 'Morropón',
        'distrito' => 'Chulucanas',
        'pais_origen_codigo' => 'PE',
        'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)',
        'pais_destino_codigo' => 'US',
        'campana' => '2026/2027',
        'perfil_comprador' => 'Importador comercial estadounidense',
        'perfil_comprador_codigo' => 'US_IMPORTER',
        ...$attributes,
    ]);
}

test('genera el piloto verificable para mango Edward fresco hacia Estados Unidos', function () {
    $requirements = app(RoadmapRuleEngine::class)->generate(mangoPilotPredio());
    $byCode = collect($requirements)->keyBy('codigo_tramite');

    expect($byCode->keys()->all())
        ->toContain('PREDIO-PERFIL', 'DESTINO-CONSULTA-VIGENTE', 'US-ACIR-EDWARD', 'SNS-024', 'COSECHA-PTE')
        ->not->toContain('GLOBALGAP-IFA', 'GRASP', 'SMETA', 'RAINFOREST', 'TESCO-NURTURE');

    expect($byCode['US-ACIR-EDWARD']['origen_regla']['fuente']['autoridad'])->toBe('USDA APHIS')
        ->and($byCode['US-ACIR-EDWARD']['origen_regla']['perfil_evaluado']['variedad'])->toBe('Edward')
        ->and(collect($requirements)->pluck('fecha_limite')->filter()->all())->toBe([])
        ->and($byCode['SNS-024']['costo_calculado'])->toBe(0.0)
        ->and($byCode['SNS-024']['origen_regla']['fuente']['autoridad'])->toBe('SENASA / Plataforma del Estado Peruano')
        ->and($byCode['SNS-024']['origen_regla']['ruta'])
        ->toMatchArray([
            'etapa_codigo' => 'REQUISITOS_FITOSANITARIOS',
            'orden_etapa' => 2,
            'orden_paso' => 2,
        ])
        ->and(collect($byCode['SNS-024']['origen_regla']['documentos_organizacion'])->firstWhere('codigo', 'solicitud_sns024'))
        ->toMatchArray([
            'codigo' => 'solicitud_sns024',
            'nombre' => 'Solicitud SNS-024 registrada',
            'nivel' => 'principal',
        ])
        ->and($byCode['COSECHA-PTE']['origen_regla']['instruccion_productor'])
        ->toMatchArray([
            'titulo' => 'Organiza la trazabilidad de la cosecha',
            'precondicion' => 'Antes debes completar la certificación del lugar de producción.',
        ]);
});

test('no reutiliza reglas específicas de Edward para otra variedad de mango', function () {
    $requirements = app(RoadmapRuleEngine::class)->generate(mangoPilotPredio([
        'variedad' => 'Kent',
    ]));

    $codes = collect($requirements)->pluck('codigo_tramite')->all();

    expect($codes)->toContain('PREDIO-PERFIL', 'DESTINO-CONSULTA-VIGENTE')
        ->not->toContain('US-ACIR-EDWARD', 'SNS-024', 'COSECHA-PTE');
});

test('un cultivo o destino ampliado conserva solo la consulta oficial hasta contar con una regla específica verificada', function () {
    $requirements = app(RoadmapRuleEngine::class)->generate(mangoPilotPredio([
        'cultivo' => 'Granada',
        'nombre_cientifico' => 'Punica granatum',
        'variedad' => 'Wonderful',
        'mercado_destino' => 'Japón (consulta oficial fitosanitaria por producto)',
        'pais_destino_codigo' => 'JP',
        'perfil_comprador' => 'Importador comercial',
        'perfil_comprador_codigo' => null,
    ]));

    $byCode = collect($requirements)->keyBy('codigo_tramite');

    expect($byCode->keys()->all())
        ->toContain('PREDIO-PERFIL', 'DESTINO-CONSULTA-VIGENTE')
        ->not->toContain('US-ACIR-EDWARD', 'SNS-024', 'COSECHA-PTE')
        ->and($byCode['DESTINO-CONSULTA-VIGENTE']['origen_regla']['fuente']['autoridad'])
        ->toBe('SENASA');
});

test('no presenta exigencias del comprador sin una fuente comercial vigente', function () {
    $requirements = app(RoadmapRuleEngine::class)->generate(mangoPilotPredio([
        'perfil_comprador' => 'Importador comercial estadounidense',
        'perfil_comprador_codigo' => 'US_IMPORTER',
    ]));

    $codes = collect($requirements)->pluck('codigo_tramite')->all();

    expect($codes)->not->toContain('GLOBALGAP-IFA');
});

test('mantiene bloqueado cosecha PTE mientras depende de SNS-024', function () {
    $requirements = app(RoadmapRuleEngine::class)->generate(mangoPilotPredio());
    $cosecha = collect($requirements)->firstWhere('codigo_tramite', 'COSECHA-PTE');

    expect($cosecha)->not->toBeNull()
        ->and($cosecha['estado'])->toBe('bloqueado')
        ->and($cosecha['dependencia_codigo'])->toBe('SNS-024');
});

test('muestra una guía clara y el nombre de la dependencia en un roadmap existente', function () {
    $predio = mangoPilotPredio();
    $requirements = app(RoadmapRuleEngine::class)->generate($predio);

    foreach ($requirements as $requirement) {
        RequisitoRoadmap::create([
            'predio_id' => $predio->id,
            ...$requirement,
        ]);
    }

    $cosecha = $predio->requisitos()->where('codigo_tramite', 'COSECHA-PTE')->firstOrFail();
    $origenRegla = $cosecha->origen_regla;
    unset($origenRegla['instruccion_productor']);
    $cosecha->update(['origen_regla' => $origenRegla]);

    $this->actingAs($predio->user)
        ->get(route('requisitos.show', $cosecha->id))
        ->assertInertia(fn (Assert $page) => $page
            ->component('requisitos/show')
            ->where('dependencia_nombre', 'Verifica la certificación del lugar de producción (SNS-024)')
            ->where('requisito.origen_regla.instruccion_productor.titulo', 'Organiza la trazabilidad de la cosecha')
        );
});

test('centraliza los requisitos publicados de SNS-024 en el detalle del paso', function () {
    $predio = mangoPilotPredio();
    $requisito = RequisitoRoadmap::create([
        'predio_id' => $predio->id,
        'codigo_tramite' => 'SNS-024',
        'nombre' => 'Verifica la certificación del lugar de producción (SNS-024)',
        'categoria' => 'legal',
        'estado' => 'en_revision',
        'costo_calculado' => 0,
        'version_requisito_id' => VersionRequisito::query()
            ->whereHas('catalogoRequisito', fn ($query) => $query->where('codigo', 'SNS-024'))
            ->value('id'),
        'origen_regla' => [
            'instruccion_productor' => [
                'titulo' => 'Prepara la solicitud de tu lugar de producción',
            ],
        ],
    ]);

    $this->actingAs($predio->user)
        ->get(route('requisitos.show', $requisito->id))
        ->assertInertia(fn (Assert $page) => $page
            ->component('requisitos/show')
            ->where('requisito.origen_regla.instruccion_productor.guia_centralizada.titulo', 'Requisitos publicados por SENASA para solicitar SNS-024')
            ->where('requisito.origen_regla.instruccion_productor.guia_centralizada.items.0.titulo', 'Solicitud de certificación fitosanitaria')
            ->where('requisito.origen_regla.documentos_organizacion.1.nombre', 'Croquis de caminos y vías de comunicación')
        );
});

test('no activa una regla oficial cuando su fuente falta o venció', function () {
    $sns024 = VersionRequisito::query()
        ->whereHas('catalogoRequisito', fn ($query) => $query->where('codigo', 'SNS-024'))
        ->firstOrFail();
    $sourceId = $sns024->fuente_regulatoria_id;

    $sns024->update(['fuente_regulatoria_id' => null]);

    $codesWithoutSource = collect(app(RoadmapRuleEngine::class)->generate(mangoPilotPredio()))
        ->pluck('codigo_tramite')
        ->all();

    expect($codesWithoutSource)->not->toContain('SNS-024', 'COSECHA-PTE');

    $sns024->update(['fuente_regulatoria_id' => $sourceId]);
    $sns024->fuenteRegulatoria()->update(['estado_revision' => 'vencida', 'vigente_hasta' => today()->subDay()]);

    $codesWithExpiredSource = collect(app(RoadmapRuleEngine::class)->generate(mangoPilotPredio()))
        ->pluck('codigo_tramite')
        ->all();

    expect($codesWithExpiredSource)->not->toContain('SNS-024', 'COSECHA-PTE');
});

test('no activa una regla cuya fuente está pendiente de revisión', function () {
    $acir = VersionRequisito::query()
        ->whereHas('catalogoRequisito', fn ($query) => $query->where('codigo', 'US-ACIR-EDWARD'))
        ->firstOrFail();

    $acir->fuenteRegulatoria()->update(['estado_revision' => 'por_revisar']);

    $codes = collect(app(RoadmapRuleEngine::class)->generate(mangoPilotPredio()))
        ->pluck('codigo_tramite')
        ->all();

    expect($codes)->not->toContain('US-ACIR-EDWARD', 'SNS-024', 'COSECHA-PTE');
});

test('oculta del roadmap los pasos antiguos que ya no aplican sin eliminarlos', function () {
    $predio = mangoPilotPredio();
    $pasoAntiguo = RequisitoRoadmap::create([
        'predio_id' => $predio->id,
        'codigo_tramite' => 'GLOBALGAP-IFA',
        'nombre' => 'Certificación privada IFA v6 (GLOBALG.A.P.)',
        'categoria' => 'comercial',
        'estado' => 'en_proceso',
        'visible_en_roadmap' => true,
        'costo_calculado' => 0,
    ]);

    $this->actingAs($predio->user)
        ->withoutMiddleware()
        ->post(route('predio.store'), [
            'nombre_unidad' => $predio->nombre_unidad,
            'cultivo' => 'Mango',
            'nombre_cientifico' => 'Mangifera indica',
            'variedad' => 'Edward',
            'presentacion' => 'fresco',
            'uso_producto' => 'consumo',
            'hectareas' => 3,
            'departamento' => 'Piura',
            'provincia' => 'Morropón',
            'distrito' => 'Chulucanas',
            'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)',
            'pais_destino_codigo' => 'US',
            'campana' => '2026/2027',
            'perfil_comprador' => 'Importador comercial estadounidense',
            'perfil_comprador_codigo' => 'US_IMPORTER',
        ])
        ->assertRedirect(route('roadmap.index'));

    $this->assertDatabaseHas('requisitos_roadmap', [
        'id' => $pasoAntiguo->id,
        'visible_en_roadmap' => false,
    ]);
});
