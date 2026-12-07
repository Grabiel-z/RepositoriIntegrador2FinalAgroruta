<?php

use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\OrganizacionProductora;
use App\Models\PasoCertificacion;
use App\Models\Predio;
use App\Models\User;
use App\Services\Certificaciones\CatalogoCertificaciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function productorConPredio(): array
{
    $user = User::factory()->create(['unidad_productiva' => 'Fundo Asociado']);
    $predio = Predio::create([
        'user_id' => $user->id,
        'nombre_unidad' => 'Fundo Asociado',
        'cultivo' => 'Mango',
        'variedad' => 'Kent',
        'hectareas' => 2,
        'departamento' => 'Piura',
        'provincia' => 'Morropón',
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'Unión Europea',
        'perfil_comprador' => 'Comercializador frontera',
    ]);

    return [$user, $predio];
}

test('crea una organización individual y muestra el módulo de certificaciones', function () {
    [$user] = productorConPredio();

    $this->actingAs($user)
        ->get(route('certificaciones.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('certificaciones/index')
            ->has('organizaciones', 1)
            ->where('organizaciones.0.tipo', 'individual')
            ->has('catalogo', 5)
        );

    expect(OrganizacionProductora::where('user_id', $user->id)->where('tipo', 'individual')->exists())->toBeTrue();
});

test('una asociación puede iniciar la ruta completa de GLOBALG.A.P.', function () {
    [$user, $predio] = productorConPredio();
    $organizacion = OrganizacionProductora::create([
        'user_id' => $user->id,
        'nombre' => 'Asociación Valle Verde',
        'tipo' => 'asociacion',
        'ruc' => '20123456789',
        'cantidad_miembros' => 18,
    ]);

    $this->actingAs($user)
        ->post(route('certificaciones.store'), [
            'organizacion_productora_id' => $organizacion->id,
            'predio_id' => $predio->id,
            'codigo' => 'GLOBALGAP-IFA',
            'exigida_por_comprador' => true,
        ])
        ->assertRedirect();

    $certificacion = Certificacion::firstOrFail();
    expect($certificacion->organizacion_productora_id)->toBe($organizacion->id)
        ->and($certificacion->estado)->toBe('en_preparacion')
        ->and($certificacion->exigida_por_comprador)->toBeTrue()
        ->and($certificacion->pasos()->count())->toBe(8);
});

test('el agricultor registra su asociación y la ve en el módulo', function () {
    [$agricultor] = productorConPredio();

    // El formulario crea una organización asociada a quien inició sesión.
    $this->actingAs($agricultor)->post(route('certificaciones.organizaciones.store'), [
        'nombre' => 'Asociación Valle Verde',
        'tipo' => 'asociacion',
        'ruc' => '20123456789',
        'cantidad_miembros' => 18,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('certificaciones.index'))->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('certificaciones/index')
            ->has('organizaciones', 2)
            ->where('organizaciones.0.nombre', 'Asociación Valle Verde')
            ->etc());
});

test('cada certificación ofrece una ruta con requisitos propios', function () {
    $catalogo = app(CatalogoCertificaciones::class);

    expect($catalogo->obtener('BPA-SENASA')['pasos'])->toHaveCount(6)
        ->and($catalogo->obtener('ORGANICA-SENASA')['pasos'])->toHaveCount(7)
        ->and($catalogo->obtener('GLOBALGAP-IFA')['pasos'])->toHaveCount(8)
        ->and($catalogo->obtener('FAIRTRADE')['pasos'])->toHaveCount(8)
        ->and($catalogo->obtener('RAINFOREST-ALLIANCE')['pasos'])->toHaveCount(10);
});

test('solo la cuenta administradora puede ver y guardar evidencia de una certificación', function () {
    Storage::fake('local');
    [$owner, $predio] = productorConPredio();
    $organizacion = OrganizacionProductora::create(['user_id' => $owner->id, 'nombre' => 'Cooperativa Norte', 'tipo' => 'cooperativa']);
    $certificacion = Certificacion::create([
        'organizacion_productora_id' => $organizacion->id,
        'predio_id' => $predio->id,
        'codigo' => 'BPA-SENASA',
        'nombre' => 'BPA – SENASA',
    ]);
    $paso = PasoCertificacion::create([
        'certificacion_id' => $certificacion->id,
        'codigo' => 'BPA-SOLICITUD',
        'nombre' => 'Planifica',
        'descripcion' => 'Organiza tu predio.',
        'orden' => 1,
        'documentos_esperados' => [['codigo' => 'solicitud_bpa', 'nombre' => 'Solicitud BPA']],
    ]);
    $intruso = User::factory()->create();

    $this->actingAs($intruso)->get(route('certificaciones.show', $certificacion))->assertForbidden();
    $this->actingAs($intruso)->post(route('certificaciones.documentos.store', $paso), [
        'archivo' => UploadedFile::fake()->create('solicitud.pdf', 100, 'application/pdf'),
    ])->assertForbidden();

    $this->actingAs($owner)->post(route('certificaciones.documentos.store', $paso), [
        'titulo' => 'Solicitud BPA',
        'tipo_documento_codigo' => 'solicitud_bpa',
        'archivo' => UploadedFile::fake()->create('registro-de-campo.xlsx', 100, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
    ])->assertRedirect();

    expect(DocumentoCertificacion::count())->toBe(1);
    Storage::disk('local')->assertExists(DocumentoCertificacion::firstOrFail()->ruta_archivo);
});

test('cuando todos los pasos se organizan la ruta queda lista para auditoría', function () {
    [$user, $predio] = productorConPredio();
    $organizacion = OrganizacionProductora::create(['user_id' => $user->id, 'nombre' => 'Mi unidad', 'tipo' => 'individual']);
    $certificacion = Certificacion::create([
        'organizacion_productora_id' => $organizacion->id,
        'predio_id' => $predio->id,
        'codigo' => 'BPA-SENASA',
        'nombre' => 'BPA – SENASA',
    ]);
    $paso = PasoCertificacion::create(['certificacion_id' => $certificacion->id, 'codigo' => 'BPA-1', 'nombre' => 'Paso', 'descripcion' => 'Paso', 'orden' => 1]);

    $this->actingAs($user)
        ->patch(route('certificaciones.pasos.update', $paso), ['estado' => 'organizado'])
        ->assertRedirect();

    expect($certificacion->fresh()->estado)->toBe('listo_para_auditoria');
});

test('un paso con varios antecedentes exige todos y conserva su historial', function () {
    [$user, $predio] = productorConPredio();
    $organizacion = OrganizacionProductora::create(['user_id' => $user->id, 'nombre' => 'Mi unidad', 'tipo' => 'individual']);
    $certificacion = Certificacion::create([
        'organizacion_productora_id' => $organizacion->id,
        'predio_id' => $predio->id,
        'codigo' => 'BPA-SENASA',
        'nombre' => 'BPA – SENASA',
    ]);
    $a = PasoCertificacion::create(['certificacion_id' => $certificacion->id, 'codigo' => 'A', 'nombre' => 'Antecedente A', 'descripcion' => 'Primero', 'orden' => 1]);
    $b = PasoCertificacion::create(['certificacion_id' => $certificacion->id, 'codigo' => 'B', 'nombre' => 'Antecedente B', 'descripcion' => 'Segundo', 'orden' => 2]);
    $c = PasoCertificacion::create(['certificacion_id' => $certificacion->id, 'codigo' => 'C', 'nombre' => 'Paso dependiente', 'descripcion' => 'Después', 'orden' => 3, 'dependencias' => ['A', 'B']]);

    $this->actingAs($user)
        ->patch(route('certificaciones.pasos.update', $c), ['estado' => 'organizado'])
        ->assertSessionHasErrors('estado');

    $this->patch(route('certificaciones.pasos.update', $a), ['estado' => 'organizado'])->assertRedirect();
    $this->patch(route('certificaciones.pasos.update', $b), ['estado' => 'organizado'])->assertRedirect();
    $this->patch(route('certificaciones.pasos.update', $c), ['estado' => 'organizado'])->assertRedirect();

    expect($c->fresh()->estado)->toBe('organizado')
        ->and(DB::table('eventos_avance')->where('paso_certificacion_id', $a->id)->where('anterior', 'por_organizar')->where('estado', 'organizado')->count())->toBe(1)
        ->and(DB::table('eventos_avance')->where('paso_certificacion_id', $b->id)->where('anterior', 'por_organizar')->where('estado', 'organizado')->count())->toBe(1)
        ->and(DB::table('eventos_avance')->where('paso_certificacion_id', $c->id)->where('anterior', 'por_organizar')->where('estado', 'organizado')->count())->toBe(1);
});

test('el dueño sube descarga y elimina su evidencia mientras otra cuenta no puede acceder', function () {
    Storage::fake('local');
    [$dueno, $predio] = productorConPredio();
    $intruso = User::factory()->create();

    // La ruta se crea por HTTP, como lo haría el agricultor desde la aplicación.
    $this->actingAs($dueno)->get(route('certificaciones.index'))->assertOk();
    $organizacion = $dueno->organizacionesProductoras()->firstOrFail();
    $this->post(route('certificaciones.store'), [
        'organizacion_productora_id' => $organizacion->id,
        'predio_id' => $predio->id,
        'codigo' => 'BPA-SENASA',
    ])->assertRedirect()->assertSessionHasNoErrors();
    $paso = Certificacion::firstOrFail()->pasos()->firstOrFail();

    $this->post(route('certificaciones.documentos.store', $paso), [
        'archivo' => UploadedFile::fake()->create('evidencia.pdf', 100, 'application/pdf'),
    ])->assertRedirect()->assertSessionHasNoErrors();
    $documento = DocumentoCertificacion::firstOrFail();
    Storage::disk('local')->assertExists($documento->ruta_archivo);

    // La evidencia privada se descarga por su dueño y se oculta a otro usuario.
    $this->get(route('certificaciones.documentos.download', $documento))->assertDownload('evidencia.pdf');
    $this->actingAs($intruso)->get(route('certificaciones.documentos.download', $documento))->assertForbidden();
    $this->delete(route('certificaciones.documentos.destroy', $documento))->assertForbidden();

    // Al eliminarla el dueño, desaparecen tanto el registro como el archivo.
    $this->actingAs($dueno)->delete(route('certificaciones.documentos.destroy', $documento))->assertRedirect();
    expect(DocumentoCertificacion::whereKey($documento->id)->exists())->toBeFalse();
    Storage::disk('local')->assertMissing($documento->ruta_archivo);
});
