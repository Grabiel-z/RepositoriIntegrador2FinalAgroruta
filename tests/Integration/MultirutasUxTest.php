<?php

use App\Models\AdjuntoSoporte;
use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\Predio;
use App\Models\SolicitudSoporte;
use App\Models\UnidadProductiva;
use App\Models\User;
use App\Services\Soporte\AtencionSoporte;
use Database\Seeders\RoadmapCatalogSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function perfilMultiruta(array $cambios = []): array
{
    return array_replace([
        'nuevo' => true, 'operacion' => (string) Str::uuid(), 'nombre_unidad' => 'Parcela familiar',
        'cultivo' => 'Mango', 'variedad' => 'Edward', 'presentacion' => 'fresco', 'uso_producto' => 'consumo',
        'hectareas' => 3, 'departamento' => 'Piura', 'provincia' => 'Morropón', 'distrito' => 'Chulucanas',
        'campana' => '2026/2027', 'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)',
        'pais_destino_codigo' => 'US', 'perfil_comprador' => 'Importador comercial estadounidense', 'perfil_comprador_codigo' => 'US_IMPORTER',
    ], $cambios);
}

function crearPerfilMultiruta($test, User $user, array $cambios = []): Predio
{
    $test->actingAs($user)->post('/predio', perfilMultiruta($cambios))->assertRedirect()->assertSessionHasNoErrors();

    return $user->predios()->latest('id')->firstOrFail();
}

beforeEach(function (): void {
    $this->seed(RoadmapCatalogSeeder::class);
    Storage::fake('local');
});

test('dos cultivos y dos destinos conviven en un solo terreno sin mezclar avance', function () {
    $user = User::factory()->create();
    $mango = crearPerfilMultiruta($this, $user);
    $unidad = $mango->cultivoCampana->unidad_productiva_id;
    $palto = crearPerfilMultiruta($this, $user, ['unidad_productiva_id' => $unidad, 'cultivo' => 'Palto', 'variedad' => 'Hass']);
    $europa = crearPerfilMultiruta($this, $user, ['unidad_productiva_id' => $unidad, 'mercado_destino' => 'Unión Europea', 'pais_destino_codigo' => 'EU']);
    expect(UnidadProductiva::count())->toBe(1)->and($user->predios()->count())->toBe(3)
        ->and($mango->cultivoCampana->id)->toBe($europa->cultivoCampana->id)
        ->and($palto->cultivoCampana->id)->not->toBe($mango->cultivoCampana->id);
    $this->get('/mis-rutas')->assertOk()->assertInertia(fn (Assert $p) => $p->component('rutas/index')->has('rutas', 3));
    $this->get('/dashboard?predio_id='.$mango->id)->assertInertia(fn (Assert $p) => $p->where('predio.id', $mango->id));
    $this->get('/roadmap?predio_id='.$palto->id)->assertInertia(fn (Assert $p) => $p->where('predio.id', $palto->id));
});

test('editar por identificador y renombrar no crea otro predio ni edita el ultimo', function () {
    $user = User::factory()->create();
    $primero = crearPerfilMultiruta($this, $user);
    $segundo = crearPerfilMultiruta($this, $user, ['nombre_unidad' => 'Otro terreno']);
    $this->get('/predio/crear?predio_id='.$primero->id)->assertInertia(fn (Assert $p) => $p->where('predio.id', $primero->id)->where('nuevo', false));
    $this->patch('/predio/'.$primero->id, perfilMultiruta(['nuevo' => false, 'nombre_unidad' => 'Nombre corregido']))->assertRedirect('/roadmap?predio_id='.$primero->id)->assertSessionHasNoErrors();
    expect($user->predios()->count())->toBe(2)->and($primero->fresh()->nombre_unidad)->toBe('Nombre corregido')->and($segundo->fresh()->nombre_unidad)->toBe('Otro terreno');
});

test('cambiar cultivo compara requisitos y crea una version sin heredar documentos o estados', function () {
    $user = User::factory()->create();
    $original = crearPerfilMultiruta($this, $user);
    $req = $original->requisitos()->where('codigo_tramite', 'DESTINO-CONSULTA-VIGENTE')->firstOrFail();
    $req->update(['estado' => 'completado']);
    $this->post('/requisitos/'.$req->id.'/documentos', ['archivo' => UploadedFile::fake()->create('mango.pdf', 10, 'application/pdf')])->assertRedirect();
    $cambios = perfilMultiruta(['nuevo' => false, 'cultivo' => 'Palto', 'variedad' => 'Hass']);
    $this->post('/predio/'.$original->id.'/preview', $cambios)->assertOk()->assertJsonStructure(['nuevos', 'revisar', 'anteriores', 'total']);
    $this->patch('/predio/'.$original->id, $cambios)->assertSessionHasErrors('confirmar_cambio');
    expect($user->predios()->count())->toBe(1);
    $this->patch('/predio/'.$original->id, [...$cambios, 'confirmar_cambio' => true, 'archivar_anterior' => true])->assertRedirect()->assertSessionHasNoErrors();
    $nuevo = $user->predios()->latest('id')->firstOrFail();
    expect($nuevo->getAttribute('perfil_anterior_id'))->toBe($original->id)->and($nuevo->cultivo)->toBe('Palto')
        ->and($original->fresh()->cultivo)->toBe('Mango')->and($original->fresh()->getAttribute('archivado_en'))->not->toBeNull()
        ->and($req->fresh()->estado)->toBe('completado')->and($req->documentos()->count())->toBe(1)
        ->and($nuevo->requisitos()->where('codigo_tramite', '!=', 'PREDIO-PERFIL')->where('estado', 'completado')->count())->toBe(0);
    $this->get('/roadmap?predio_id='.$original->id)->assertOk();
});

test('repetir la creacion y la carga no duplica y las rutas ajenas se rechazan', function () {
    $user = User::factory()->create();
    $datos = perfilMultiruta();
    $this->actingAs($user)->post('/predio', $datos)->assertRedirect();
    $this->post('/predio', $datos)->assertRedirect();
    expect($user->predios()->count())->toBe(1);
    $predio = $user->predios()->firstOrFail();
    $req = $predio->requisitos()->firstOrFail();
    $op = (string) Str::uuid();
    foreach (range(1, 2) as $intento) {
        $this->post('/mis-archivos', ['tipo' => 'requisito', 'paso_id' => $req->id, 'operacion' => $op, 'archivos' => [UploadedFile::fake()->create('evidencia.pdf', 10, 'application/pdf')]])->assertRedirect()->assertSessionHasNoErrors();
    }
    expect(DocumentoRequisito::count())->toBe(1);
    $otro = User::factory()->create();
    $this->actingAs($otro)->get('/roadmap?predio_id='.$predio->id)->assertForbidden();
    $this->get('/predio/crear?predio_id='.$predio->id)->assertNotFound();
    $this->patch('/predio/'.$predio->id, $datos)->assertForbidden();
    $this->post('/mis-archivos', ['tipo' => 'requisito', 'paso_id' => $req->id, 'operacion' => (string) Str::uuid(), 'archivos' => [UploadedFile::fake()->create('ajeno.pdf', 10, 'application/pdf')]])->assertNotFound();
    $this->patch('/mis-rutas/exportacion/'.$predio->id.'/archivo', ['archivada' => true])->assertNotFound();
});

test('dos certificaciones y una nueva campaña mantienen expedientes propios y aparecen en archivos', function () {
    $user = User::factory()->create();
    $p = crearPerfilMultiruta($this, $user);
    $this->get('/certificaciones')->assertOk();
    $org = $user->organizacionesProductoras()->where('tipo', 'individual')->firstOrFail();
    foreach (['BPA-SENASA', 'ORGANICA-SENASA'] as $codigo) {
        $this->post('/certificaciones', ['organizacion_productora_id' => $org->id, 'predio_id' => $p->id, 'codigo' => $codigo])->assertRedirect();
    }
    $cert = Certificacion::where('codigo', 'BPA-SENASA')->firstOrFail();
    $paso = $cert->pasos()->firstOrFail();
    $this->post('/mis-archivos', ['tipo' => 'certificacion', 'paso_id' => $paso->id, 'operacion' => (string) Str::uuid(), 'archivos' => [UploadedFile::fake()->create('bpa.pdf', 10, 'application/pdf')]])->assertSessionHasNoErrors();
    $nueva = crearPerfilMultiruta($this, $user, ['unidad_productiva_id' => $p->cultivoCampana->unidad_productiva_id, 'campana' => '2027/2028']);
    $this->post('/certificaciones', ['organizacion_productora_id' => $org->id, 'predio_id' => $nueva->id, 'codigo' => 'BPA-SENASA'])->assertRedirect();
    expect(Certificacion::count())->toBe(3)->and(DocumentoCertificacion::count())->toBe(1);
    $this->get('/mis-archivos?ruta=certificacion:'.$cert->id)->assertInertia(fn (Assert $p) => $p->has('documentos', 1)->where('documentos.0.referencia', 'certificacion:'.DocumentoCertificacion::firstOrFail()->id)->where('documentos.0.nombre_original', 'bpa.pdf'));
});

test('adjuntar directamente a soporte funciona sin predio y solo el asesor asignado descarga', function () {
    $user = User::factory()->create();
    $datos = ['tema' => 'app', 'asunto' => 'Ayuda con mi cuenta', 'cuerpo' => 'No encuentro dónde organizar mis evidencias.', 'identificador_envio' => (string) Str::uuid(), 'consentimiento' => true];
    foreach (range(1, 2) as $intento) {
        $this->actingAs($user)->post('/ayuda/solicitudes', [...$datos, 'archivos' => [UploadedFile::fake()->create('captura.png', 10, 'image/png')]])->assertRedirect()->assertSessionHasNoErrors();
    }
    expect(SolicitudSoporte::count())->toBe(1)->and(AdjuntoSoporte::count())->toBe(1);
    $caso = SolicitudSoporte::firstOrFail();
    $doc = $caso->documentos()->firstOrFail();
    $adjunto = AdjuntoSoporte::firstOrFail();
    Storage::disk('local')->assertExists($adjunto->ruta_archivo);
    $this->get('/ayuda/adjuntos/'.$adjunto->id.'/descargar')->assertOk();
    $this->get('/mis-archivos')->assertInertia(fn (Assert $p) => $p->where('documentos.0.origen', 'soporte'));
    $asesor = User::factory()->create(['rol' => 'asesor']);
    $admin = User::factory()->create(['rol' => 'administrador']);
    app(AtencionSoporte::class)->asignar($admin, $caso, $asesor->id, $caso->revision, 'Asignación de prueba');
    $url = '/soporte/casos/'.$caso->id.'/documentos/'.$doc->id.'/descargar';
    $this->actingAs($asesor)->get($url)->assertOk();
    $otro = User::factory()->create(['rol' => 'asesor']);
    $this->actingAs($otro)->get($url)->assertNotFound();
    $this->actingAs($admin)->get($url)->assertForbidden();
    $caso->refresh();
    $this->actingAs($user)->delete('/atencion/'.$caso->id.'/documentos/'.$doc->id, ['revision' => $caso->revision])->assertRedirect();
    $this->actingAs($asesor)->get($url)->assertNotFound();
});

test('el limite combinado y la cuota de soporte revierten los archivos de una carga fallida', function () {
    $user = User::factory()->create();
    $datos = ['tema' => 'app', 'asunto' => 'Consulta con archivos', 'cuerpo' => 'Necesito ayuda para organizar mis documentos.', 'identificador_envio' => (string) Str::uuid(), 'consentimiento' => true];
    Config::set('expediente.max_archivos_por_usuario', 1);
    $this->actingAs($user)->post('/ayuda/solicitudes', [...$datos, 'archivos' => [UploadedFile::fake()->create('uno.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('dos.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('archivos');
    expect(SolicitudSoporte::count())->toBe(0)->and(AdjuntoSoporte::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
    $this->post('/ayuda/solicitudes', [...$datos, 'consentimiento' => false, 'archivos' => [UploadedFile::fake()->create('uno.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('consentimiento');
});

test('una consulta guarda el cultivo original y archivar permite recuperar la ruta', function () {
    $user = User::factory()->create();
    $p = crearPerfilMultiruta($this, $user);
    $this->post('/ayuda/solicitudes', ['tema' => 'requisito', 'predio_id' => $p->id, 'asunto' => 'Ayuda con mango', 'cuerpo' => 'Necesito orientación para continuar mi ruta.', 'identificador_envio' => (string) Str::uuid()])->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->patch('/predio/'.$p->id, perfilMultiruta(['nuevo' => false, 'confirmar_cambio' => true, 'cultivo' => 'Palto', 'variedad' => 'Hass']))->assertRedirect();
    expect($caso->fresh()->contexto_snapshot['cultivo'])->toBe('Mango');
    $this->patch('/mis-rutas/exportacion/'.$p->id.'/archivo', ['archivada' => true])->assertRedirect();
    expect($p->fresh()->getAttribute('archivado_en'))->not->toBeNull();
    $this->patch('/mis-rutas/exportacion/'.$p->id.'/archivo', ['archivada' => false])->assertRedirect();
    expect($p->fresh()->getAttribute('archivado_en'))->toBeNull();
});

test('adjuntos posteriores son idempotentes y no aceptan revision obsoleta ni archivos de otra cuenta', function () {
    $user = User::factory()->create();
    $caso = app(AtencionSoporte::class)->crear($user, ['tema' => 'app', 'asunto' => 'Consulta general', 'cuerpo' => 'Necesito asistencia con la aplicación.', 'identificador_envio' => (string) Str::uuid()]);
    $op = (string) Str::uuid();
    foreach (range(1, 2) as $intento) {
        $this->actingAs($user)->post('/atencion/'.$caso->id.'/adjuntos', ['revision' => $caso->revision, 'operacion' => $op, 'consentimiento' => true, 'archivos' => [UploadedFile::fake()->create('captura.pdf', 10, 'application/pdf')]])->assertRedirect()->assertSessionHasNoErrors();
    }
    expect(AdjuntoSoporte::count())->toBe(1);
    $this->post('/atencion/'.$caso->id.'/adjuntos', ['revision' => $caso->revision, 'operacion' => (string) Str::uuid(), 'consentimiento' => true, 'archivos' => [UploadedFile::fake()->create('otra.pdf', 10, 'application/pdf')]])->assertConflict();
    $otro = User::factory()->create();
    $this->actingAs($otro)->get('/ayuda/adjuntos/'.AdjuntoSoporte::firstOrFail()->id.'/descargar')->assertNotFound();
});

test('las cuotas del terreno incluyen sus otros cultivos y una carga fallida no deja archivos huérfanos', function () {
    $user = User::factory()->create();
    $mango = crearPerfilMultiruta($this, $user);
    $palto = crearPerfilMultiruta($this, $user, ['unidad_productiva_id' => $mango->cultivoCampana->unidad_productiva_id, 'cultivo' => 'Palto', 'variedad' => 'Hass']);
    Config::set('expediente.max_archivos_por_predio', 1);
    $datos = ['tipo' => 'requisito', 'paso_id' => $mango->requisitos()->firstOrFail()->id, 'operacion' => (string) Str::uuid(), 'archivos' => [UploadedFile::fake()->create('mango.pdf', 10, 'application/pdf')]];
    $this->post('/mis-archivos', $datos)->assertSessionHasNoErrors();
    $this->post('/mis-archivos', ['tipo' => 'requisito', 'paso_id' => $palto->requisitos()->firstOrFail()->id, 'operacion' => (string) Str::uuid(), 'archivos' => [UploadedFile::fake()->create('palto.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('archivo');
    expect(DocumentoRequisito::count())->toBe(1)->and(Storage::disk('local')->allFiles())->toHaveCount(1);
    $this->post('/mis-archivos', [...$datos, 'paso_id' => $palto->requisitos()->firstOrFail()->id])->assertConflict();
});

test('la migración de perfiles conserva documentos, identificadores y estados de una base poblada', function () {
    $migracion = require database_path('migrations/2026_11_05_000001_separate_productive_contexts.php');
    $soporte = require database_path('migrations/2026_11_05_000002_add_direct_support_attachments.php');
    $soporte->down();
    $migracion->down();
    $user = User::factory()->create();
    $p = Predio::create(['user_id' => $user->id, ...array_diff_key(perfilMultiruta(), array_flip(['nuevo', 'operacion']))]);
    $req = $p->requisitos()->create(['codigo_tramite' => 'HISTORICO', 'nombre' => 'Requisito histórico', 'categoria' => 'legal', 'estado' => 'completado', 'costo_calculado' => 0]);
    Storage::disk('local')->put('expedientes/historico.txt', 'Documento anterior a la migración');
    $doc = DocumentoRequisito::create(['user_id' => $user->id, 'requisito_roadmap_id' => $req->id, 'nombre_original' => 'historico.txt', 'ruta_archivo' => 'expedientes/historico.txt', 'mime_type' => 'text/plain', 'tamano_bytes' => 35]);
    $caso = SolicitudSoporte::create(['solicitante_id' => $user->id, 'codigo' => 'AY-HISTORICO', 'tema' => 'requisito', 'asunto' => 'Consulta anterior', 'identificador_envio' => (string) Str::uuid(), 'ultima_actividad_en' => now()]);
    $mensaje = $caso->mensajes()->create(['autor_id' => $user->id, 'cuerpo' => 'Conversación previa conservada', 'identificador_envio' => (string) Str::uuid()]);
    $migracion->up();
    $soporte->up();
    expect($p->fresh()->cultivoCampana->unidadProductiva->nombre)->toBe('Parcela familiar')
        ->and($req->fresh()->estado)->toBe('completado')->and($doc->fresh()->requisito_roadmap_id)->toBe($req->id)
        ->and(Predio::count())->toBe(1)->and(DocumentoRequisito::count())->toBe(1);
    Storage::disk('local')->assertExists($doc->ruta_archivo);
    expect($mensaje->fresh()->cuerpo)->toBe('Conversación previa conservada')->and($caso->fresh()->asunto)->toBe('Consulta anterior');
});
