<?php

use App\Models\CatalogoRequisito;
use App\Models\DocumentoRequisito;
use App\Models\FuenteRegulatoria;
use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use App\Models\VersionRequisito;
use App\Services\Administracion\PublicacionCatalogo;
use Database\Seeders\RoadmapCatalogSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** @return array<string,mixed> */
function borradorDatos(array $extra = []): array
{
    return [...['version' => 'qa.1', 'fuente_regulatoria_id' => FuenteRegulatoria::where('codigo', 'SENASA-SNS024')->value('id'), 'tipo_regla' => 'oficial_condicional', 'explicacion' => 'Guía de organización para el agricultor.', 'etapa_codigo' => 'REQUISITOS_FITOSANITARIOS', 'etapa_nombre' => 'Organiza requisitos', 'orden_etapa' => 2, 'orden_paso' => 1, 'condiciones' => ['cultivos' => ['Mango'], 'variedades' => ['Edward'], 'presentaciones' => ['fresco'], 'destinos' => ['US']], 'dependencias' => [], 'evidencias_esperadas' => ['Solicitud'], 'configuracion_costo' => ['tipo' => 'no_disponible']], ...$extra];
}
beforeEach(function () {
    $this->seed(RoadmapCatalogSeeder::class);
});
test('catalogo solo lo gestiona administrador y versiones activas son inmutables', function () {
    $admin = User::factory()->create(['rol' => 'administrador']);
    $farmer = User::factory()->create();
    $catalogo = CatalogoRequisito::where('codigo', 'SNS-024')->firstOrFail();
    $version = $catalogo->versiones()->firstOrFail();
    $this->actingAs($farmer)->get(route('administracion.catalogo.index'))->assertForbidden();
    $this->actingAs($admin)->patch(route('administracion.catalogo.versiones.update', [$catalogo, $version]), borradorDatos())->assertUnprocessable();
});

test('el administrador crea un requisito de catálogo y abre su detalle', function () {
    $admin = User::factory()->create(['rol' => 'administrador']);

    // El nuevo requisito queda disponible para preparar sus versiones.
    $this->actingAs($admin)->post(route('administracion.catalogo.store'), [
        'codigo' => 'QA-REQUISITO',
        'nombre' => 'Requisito de prueba',
        'categoria' => 'legal',
    ])->assertRedirect()->assertSessionHasNoErrors();
    $catalogo = CatalogoRequisito::where('codigo', 'QA-REQUISITO')->firstOrFail();

    $this->get(route('administracion.catalogo.show', $catalogo))->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->component('administracion/version')
            ->where('catalogo.codigo', 'QA-REQUISITO')
            ->etc());
});

test('el administrador consulta las versiones y las fuentes del catálogo', function () {
    $admin = User::factory()->create(['rol' => 'administrador']);
    $catalogo = CatalogoRequisito::where('codigo', 'SNS-024')->firstOrFail();
    $version = $catalogo->versiones()->firstOrFail();

    $this->actingAs($admin)
        ->get(route('administracion.catalogo.versiones.edit', [$catalogo, $version]))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->component('administracion/version')
            ->where('version.id', $version->id)
            ->etc());
    $this->get(route('administracion.fuentes.index'))->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->component('administracion/fuentes')
            ->has('fuentes')
            ->where('fuentes', fn ($fuentes): bool => collect($fuentes)->contains(
                fn ($fuente): bool => data_get($fuente, 'id') === $version->fuente_regulatoria_id
                    && data_get($fuente, 'versiones_activas_count') > 0,
            ))
            ->etc());
});
test('guardar preview y publicar conservan ids documentos y avance', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['rol' => 'administrador', 'password' => 'password']);
    $farmer = User::factory()->create();
    $this->actingAs($farmer)->post(route('predio.store'), ['nombre_unidad' => 'Fundo persistente', 'cultivo' => 'Mango', 'variedad' => 'Edward', 'hectareas' => 2, 'distrito' => 'Chulucanas', 'pais_destino_codigo' => 'US', 'perfil_comprador_codigo' => 'US_IMPORTER'])->assertRedirect();
    $predio = $farmer->predios()->firstOrFail();
    $req = $predio->requisitos()->where('codigo_tramite', 'SNS-024')->firstOrFail();
    // La nueva transición exige antecedentes completos; el caso sigue comprobando conservación al publicar.
    $predio->requisitos()->where('id', '!=', $req->id)->get()->each(fn ($antecedente) => $antecedente->forceFill(['estado' => 'completado'])->saveQuietly());
    $req->update(['estado' => 'completado']);
    $doc = DocumentoRequisito::create(['user_id' => $farmer->id, 'requisito_roadmap_id' => $req->id, 'nombre_original' => 'expediente.pdf', 'ruta_archivo' => 'qa/expediente.pdf', 'mime_type' => 'application/pdf', 'tamano_bytes' => 20]);
    $catalogo = CatalogoRequisito::where('codigo', 'SNS-024')->firstOrFail();
    $this->actingAs($admin)->post(route('administracion.catalogo.versiones.store', $catalogo), borradorDatos())->assertRedirect();
    $version = VersionRequisito::where('version', 'qa.1')->firstOrFail();
    $cantidadPredios = Predio::count();
    $cantidadReq = RequisitoRoadmap::count();
    $this->post(route('administracion.catalogo.versiones.preview', [$catalogo, $version]), ['cultivo' => 'Mango', 'variedad' => 'Edward', 'presentacion' => 'fresco', 'pais_destino_codigo' => 'US', 'perfil_comprador_codigo' => 'US_IMPORTER', 'hectareas' => 2])->assertRedirect()->assertSessionHas('catalogo_preview');
    expect(Predio::count())->toBe($cantidadPredios)->and(RequisitoRoadmap::count())->toBe($cantidadReq);
    $this->patch(route('administracion.catalogo.versiones.publicar', [$catalogo, $version]), ['motivo' => 'Nueva guía revisada', 'current_password' => 'password'])->assertRedirect()->assertSessionHasNoErrors();
    expect($req->fresh()->estado)->toBe('completado')->and($req->fresh()->version_requisito_id)->not->toBe($version->id)->and($doc->fresh()->requisito_roadmap_id)->toBe($req->id);
    $this->actingAs($farmer)->post(route('predio.store'), ['nombre_unidad' => 'Fundo persistente', 'cultivo' => 'Mango', 'variedad' => 'Edward', 'hectareas' => 2, 'distrito' => 'Chulucanas', 'pais_destino_codigo' => 'US', 'perfil_comprador_codigo' => 'US_IMPORTER'])->assertRedirect();
    expect($req->fresh()->id)->toBe($req->id)->and($req->fresh()->estado)->toBe('completado')->and($req->fresh()->version_requisito_id)->toBe($version->id);
});
test('publicacion bloquea ciclos y fuentes no revisadas', function () {
    $admin = User::factory()->create(['rol' => 'administrador']);
    $catalogo = CatalogoRequisito::where('codigo', 'SNS-024')->firstOrFail();
    $servicio = app(PublicacionCatalogo::class);
    $version = $servicio->guardar($admin, $catalogo, null, borradorDatos(['dependencias' => ['SNS-024']]));
    expect(fn () => $servicio->publicar($admin, $version, 'Prueba de ciclo'))->toThrow(ValidationException::class);
    $version->update(['dependencias' => []]);
    $version->fuenteRegulatoria->update(['estado_revision' => 'por_revisar']);
    expect(fn () => $servicio->publicar($admin, $version, 'Fuente sin revisar'))->toThrow(ValidationException::class);
});
test('un seeder posterior no pisa una version administrada ni la fuente', function () {
    $admin = User::factory()->create(['rol' => 'administrador']);
    $catalogo = CatalogoRequisito::where('codigo', 'SNS-024')->firstOrFail();
    $version = $catalogo->versiones()->firstOrFail();
    $version->forceFill(['explicacion' => 'Texto mantenido desde el panel', 'gestion_administrativa' => true])->save();
    $fuente = $version->fuenteRegulatoria;
    $fuente->forceFill(['titulo' => 'Fuente mantenida desde administración', 'gestion_administrativa' => true])->save();
    $this->seed(RoadmapCatalogSeeder::class);
    expect($version->fresh()->explicacion)->toBe('Texto mantenido desde el panel')->and($fuente->fresh()->titulo)->toBe('Fuente mantenida desde administración');
});
test('condiciones desconocidas y codigo ejecutable se rechazan', function () {
    $admin = User::factory()->create(['rol' => 'administrador']);
    $catalogo = CatalogoRequisito::where('codigo', 'SNS-024')->firstOrFail();
    $this->actingAs($admin)->post(route('administracion.catalogo.versiones.store', $catalogo), borradorDatos(['condiciones' => ['sql' => 'drop table users']]))->assertSessionHasErrors('condiciones');
});

test('publicar exige preview vigente y editar invalida la simulacion anterior', function () {
    $admin = User::factory()->create(['rol' => 'administrador', 'password' => 'password']);
    $catalogo = CatalogoRequisito::where('codigo', 'SNS-024')->firstOrFail();
    $version = app(PublicacionCatalogo::class)->guardar($admin, $catalogo, null, borradorDatos());
    $publicar = route('administracion.catalogo.versiones.publicar', [$catalogo, $version]);
    $this->actingAs($admin)->patch($publicar, ['motivo' => 'Cambio revisado', 'current_password' => 'password'])->assertSessionHasErrors('publicacion');
    $this->post(route('administracion.catalogo.versiones.preview', [$catalogo, $version]), ['cultivo' => 'Mango', 'variedad' => 'Edward', 'presentacion' => 'fresco', 'pais_destino_codigo' => 'US', 'hectareas' => 2])->assertRedirect();
    $this->patch(route('administracion.catalogo.versiones.update', [$catalogo, $version]), borradorDatos(['explicacion' => 'Nueva instrucción después de la previsualización']))->assertRedirect();
    $this->patch($publicar, ['motivo' => 'Cambio revisado', 'current_password' => 'password'])->assertSessionHasErrors('publicacion');
    expect($version->fresh()->estado_catalogo)->toBe('borrador');
});

test('publicacion bloquea perfiles fuera del alcance y solapamientos parciales', function () {
    $admin = User::factory()->create(['rol' => 'administrador']);
    $catalogo = CatalogoRequisito::where('codigo', 'SNS-024')->firstOrFail();
    $servicio = app(PublicacionCatalogo::class);
    $fuera = $servicio->guardar($admin, $catalogo, null, borradorDatos(['condiciones' => ['cultivos' => ['Palto']]]));
    expect(fn () => $servicio->publicar($admin, $fuera, 'Ruta fuera del MVP'))->toThrow(ValidationException::class);
    $solapada = $servicio->guardar($admin, $catalogo, null, borradorDatos(['version' => 'qa.2', 'condiciones' => ['cultivos' => ['Mango']]]));
    expect(fn () => $servicio->publicar($admin, $solapada, 'Alcance demasiado amplio'))->toThrow(ValidationException::class);
});

test('el administrador clona una versión activa y puede deshabilitar el borrador', function () {
    $admin = User::factory()->create(['rol' => 'administrador', 'password' => 'password']);
    $catalogo = CatalogoRequisito::where('codigo', 'SNS-024')->firstOrFail();
    $original = $catalogo->versiones()->where('estado_catalogo', 'activo')->firstOrFail();

    // La versión publicada queda intacta al crear una nueva copia editable.
    $this->actingAs($admin)->post(route('administracion.catalogo.versiones.clonar', [$catalogo, $original]), [
        'version' => 'qa.clon',
    ])->assertRedirect()->assertSessionHasNoErrors();
    $copia = $catalogo->versiones()->where('version', 'qa.clon')->firstOrFail();
    expect($copia->estado_catalogo)->toBe('borrador')
        ->and($original->fresh()->estado_catalogo)->toBe('activo');

    // Deshabilitar la copia no retira la versión activa del catálogo.
    $this->patch(route('administracion.catalogo.versiones.deshabilitar', [$catalogo, $copia]), [
        'motivo' => 'Borrador descartado por revisión',
        'current_password' => 'password',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($copia->fresh()->estado_catalogo)->toBe('deshabilitado')
        ->and($original->fresh()->estado_catalogo)->toBe('activo');
});

test('el administrador registra y actualiza una fuente revisada', function () {
    $admin = User::factory()->create(['rol' => 'administrador']);
    $datos = [
        'codigo' => 'FUENTE-QA',
        'autoridad' => 'Entidad de prueba',
        'titulo' => 'Guía de prueba',
        'url' => 'https://example.org/guia',
        'estado_revision' => 'vigente',
        'verificada_en' => today()->toDateString(),
        'motivo' => 'Fuente revisada para prueba',
    ];

    $this->actingAs($admin)->post(route('administracion.fuentes.store'), $datos)
        ->assertRedirect()->assertSessionHasNoErrors();
    $fuente = FuenteRegulatoria::where('codigo', 'FUENTE-QA')->firstOrFail();
    expect($fuente->titulo)->toBe('Guía de prueba');

    // El mismo registro puede marcarse para una revisión posterior.
    $this->patch(route('administracion.fuentes.update', $fuente), [
        ...$datos,
        'titulo' => 'Guía actualizada',
        'estado_revision' => 'por_revisar',
        'motivo' => 'Actualizar la guía de prueba',
    ])->assertRedirect()->assertSessionHasNoErrors();
    $fuente = $fuente->fresh();
    expect($fuente->titulo)->toBe('Guía actualizada')
        ->and($fuente->estado_revision)->toBe('por_revisar');
});
