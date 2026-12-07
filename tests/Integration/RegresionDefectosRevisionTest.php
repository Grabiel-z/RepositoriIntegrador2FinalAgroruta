<?php

use App\Jobs\ProcesarLimpiezaArchivos;
use App\Models\AdjuntoSoporte;
use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\OrganizacionProductora;
use App\Models\PasoCertificacion;
use App\Models\Predio;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Notifications\AvisoSoporte;
use App\Services\Administracion\GestionCuentas;
use App\Services\Almacenamiento\LimpiezaArchivosPendientes;
use App\Services\Roadmap\ContextosProductivos;
use App\Services\Seguimiento\IndicadoresAvance;
use App\Services\Soporte\AtencionSoporte;
use App\Services\Soporte\PresentacionSoporte;
use Database\Seeders\RoadmapCatalogSeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array<string, mixed> */
function datosPredioRegresion(array $extra = []): array
{
    return array_replace([
        'nuevo' => true,
        'operacion' => (string) Str::uuid(),
        'nombre_unidad' => 'Terreno inicial',
        'cultivo' => 'Mango',
        'variedad' => 'Edward',
        'presentacion' => 'fresco',
        'uso_producto' => 'consumo',
        'hectareas' => 3,
        'departamento' => 'Piura',
        'provincia' => 'Morropón',
        'distrito' => 'Chulucanas',
        'campana' => '2026/2027',
        'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)',
        'pais_destino_codigo' => 'US',
        'perfil_comprador' => 'Importador comercial estadounidense',
        'perfil_comprador_codigo' => 'US_IMPORTER',
    ], $extra);
}

function perfilRegresion(User $user, array $extra = []): Predio
{
    $predio = $user->predios()->create(array_diff_key(datosPredioRegresion($extra), ['nuevo' => true]));
    app(ContextosProductivos::class)->vincular($predio);

    return $predio;
}

test('P1: si falla la eliminación de cuenta se conservan archivos, reportes y no quedan tareas pendientes', function () {
    Storage::fake('local');
    $usuario = User::factory()->create();
    $predio = perfilRegresion($usuario);
    $req = $predio->requisitos()->create(['codigo_tramite' => 'PRUEBA', 'nombre' => 'Requisito propio', 'categoria' => 'legal', 'costo_calculado' => 0]);

    $rutaDoc = 'expedientes/rollback-doc.txt';
    Storage::disk('local')->put($rutaDoc, 'Archivo ficticio que debe conservarse ante rollback.');
    $doc = DocumentoRequisito::create([
        'user_id' => $usuario->id,
        'requisito_roadmap_id' => $req->id,
        'nombre_original' => 'rollback-doc.txt',
        'ruta_archivo' => $rutaDoc,
        'mime_type' => 'text/plain',
        'tamano_bytes' => 52,
    ]);

    $reporteId = (string) Str::uuid();
    Storage::disk('local')->put("reportes/{$reporteId}/resumen.pdf", '%PDF-1.4 reporte');
    DB::table('reportes_consolidados')->insert([
        'id' => $reporteId,
        'user_id' => $usuario->id,
        'filtros' => '{}',
        'captura' => json_encode(['predios' => [['id' => $predio->id]]], JSON_THROW_ON_ERROR),
        'estado' => 'listo',
        'vence_en' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    User::deleting(function (User $actual) use ($usuario): void {
        if ($actual->id === $usuario->id) {
            throw new RuntimeException('Fallo sintético antes de confirmar eliminación');
        }
    });

    try {
        app(GestionCuentas::class)->eliminar($usuario);
        $this->fail('Debió producirse la excepción sintética.');
    } catch (RuntimeException $error) {
        expect($error->getMessage())->toBe('Fallo sintético antes de confirmar eliminación');
    } finally {
        User::flushEventListeners();
    }

    expect(User::find($usuario->id))->not->toBeNull()
        ->and(User::findOrFail($usuario->id)->estado_cuenta)->toBe('activo')
        ->and(DocumentoRequisito::find($doc->id))->not->toBeNull()
        ->and(DB::table('reportes_consolidados')->where('id', $reporteId)->exists())->toBeTrue()
        ->and(DB::table('archivos_pendientes_eliminacion')->count())->toBe(0);

    Storage::disk('local')->assertExists($rutaDoc);
    Storage::disk('local')->assertExists("reportes/{$reporteId}/resumen.pdf");
});

test('P1: la eliminación de cuenta persiste tareas durables recuperables si el proceso o cola se interrumpe', function () {
    Storage::fake('local');
    Queue::fake();

    $usuario = User::factory()->create();
    $predio = perfilRegresion($usuario);
    $req = $predio->requisitos()->create(['codigo_tramite' => 'PRUEBA', 'nombre' => 'Requisito propio', 'categoria' => 'legal', 'costo_calculado' => 0]);

    $rutaDoc = 'expedientes/cuenta-eliminada.pdf';
    Storage::disk('local')->put($rutaDoc, '%PDF-1.4 doc');
    DocumentoRequisito::create([
        'user_id' => $usuario->id,
        'requisito_roadmap_id' => $req->id,
        'nombre_original' => 'cuenta-eliminada.pdf',
        'ruta_archivo' => $rutaDoc,
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 12,
    ]);

    $caso = SolicitudSoporte::create([
        'codigo' => 'AY-DEL-01',
        'solicitante_id' => $usuario->id,
        'tema' => 'app',
        'asunto' => 'Consulta previa',
        'identificador_envio' => (string) Str::uuid(),
        'ultima_actividad_en' => now(),
    ]);
    $rutaAdjunto = 'expedientes/soporte/adjunto-eliminado.pdf';
    Storage::disk('local')->put($rutaAdjunto, '%PDF-1.4 adj');
    AdjuntoSoporte::create([
        'user_id' => $usuario->id,
        'solicitud_soporte_id' => $caso->id,
        'operacion' => (string) Str::uuid(),
        'nombre_original' => 'adjunto-eliminado.pdf',
        'ruta_archivo' => $rutaAdjunto,
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 12,
    ]);

    $reporteId = (string) Str::uuid();
    Storage::disk('local')->put("reportes/{$reporteId}/reporte.pdf", '%PDF-1.4 rep');
    DB::table('reportes_consolidados')->insert([
        'id' => $reporteId,
        'user_id' => $usuario->id,
        'filtros' => '{}',
        'captura' => json_encode(['predios' => [['id' => $predio->id]]], JSON_THROW_ON_ERROR),
        'estado' => 'listo',
        'vence_en' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    app(GestionCuentas::class)->eliminar($usuario);

    // Con la cola detenida/interrumpida, las tareas siguen durably registradas en base.
    expect(User::find($usuario->id))->toBeNull()
        ->and(DB::table('reportes_consolidados')->where('id', $reporteId)->exists())->toBeFalse()
        ->and(DB::table('archivos_pendientes_eliminacion')->count())->toBe(3);
    Queue::assertPushed(ProcesarLimpiezaArchivos::class);
    Storage::disk('local')->assertExists($rutaDoc);
    Storage::disk('local')->assertExists($rutaAdjunto);
    Storage::disk('local')->assertExists("reportes/{$reporteId}/reporte.pdf");

    // El comando programado recupera y completa la limpieza física verificada.
    $this->artisan('almacenamiento:limpiar-pendientes')->assertSuccessful();

    expect(DB::table('archivos_pendientes_eliminacion')->count())->toBe(0);
    Storage::disk('local')->assertMissing($rutaDoc);
    Storage::disk('local')->assertMissing($rutaAdjunto);
    Storage::disk('local')->assertMissing("reportes/{$reporteId}/reporte.pdf");
});

test('P1: un error físico de borrado no se ignora y permite reintentar hasta eliminar', function () {
    $ids = app(LimpiezaArchivosPendientes::class)->registrar(['expedientes/reintento.pdf']);

    $discoFallido = Mockery::mock(Filesystem::class);
    $discoFallido->shouldReceive('exists')->with('expedientes/reintento.pdf')->andReturn(true);
    $discoFallido->shouldReceive('delete')->with('expedientes/reintento.pdf')->andReturn(false);
    Storage::shouldReceive('disk')->with('local')->andReturn($discoFallido)->byDefault();

    $primerIntento = app(LimpiezaArchivosPendientes::class)->procesar($ids);
    $fila = DB::table('archivos_pendientes_eliminacion')->where('id', $ids[0])->first();

    expect($primerIntento)->toBe(['eliminados' => 0, 'fallidos' => 1])
        ->and($fila)->not->toBeNull()
        ->and((int) $fila->intentos)->toBe(1)
        ->and($fila->ultimo_error)->toContain('No se pudo eliminar');

    $discoOk = Mockery::mock(Filesystem::class);
    $discoOk->shouldReceive('exists')->with('expedientes/reintento.pdf')->andReturn(true, false);
    $discoOk->shouldReceive('delete')->with('expedientes/reintento.pdf')->andReturn(true);
    Storage::shouldReceive('disk')->with('local')->andReturn($discoOk);

    $reintento = app(LimpiezaArchivosPendientes::class)->procesar($ids, 100, true);

    expect($reintento)->toBe(['eliminados' => 1, 'fallidos' => 0])
        ->and(DB::table('archivos_pendientes_eliminacion')->count())->toBe(0);
});

test('P2: soporte rechaza combinaciones incompatibles o ajenas y deriva el predio canónico', function () {
    $usuario = User::factory()->create();
    $otro = User::factory()->create();
    $predioA = perfilRegresion($usuario, ['nombre_unidad' => 'Predio A']);
    $predioB = perfilRegresion($usuario, ['nombre_unidad' => 'Predio B']);
    $predioAjeno = perfilRegresion($otro, ['nombre_unidad' => 'Predio ajeno']);

    $reqA = $predioA->requisitos()->create(['codigo_tramite' => 'REQ-A', 'nombre' => 'Requisito A', 'categoria' => 'legal', 'costo_calculado' => 0]);

    $org = OrganizacionProductora::create(['user_id' => $usuario->id, 'tipo' => 'individual', 'nombre' => 'Org propia']);
    $certA = Certificacion::create([
        'organizacion_productora_id' => $org->id,
        'predio_id' => $predioA->id,
        'codigo' => 'BPA-SENASA',
        'nombre' => 'BPA SENASA',
        'estado' => 'en_preparacion',
        'alcance' => ['cultivo' => 'Mango', 'variedad' => 'Edward', 'campana' => '2026/2027'],
    ]);

    // Requisito propio + predio ajeno => 404
    $this->actingAs($usuario)->post('/ayuda/solicitudes', [
        'tema' => 'requisito',
        'asunto' => 'Consulta con predio ajeno',
        'cuerpo' => 'Necesito ayuda con este requisito.',
        'identificador_envio' => (string) Str::uuid(),
        'requisito_roadmap_id' => $reqA->id,
        'predio_id' => $predioAjeno->id,
    ])->assertNotFound();

    // Requisito propio + otro predio propio incompatible => 422
    $this->actingAs($usuario)->post('/ayuda/solicitudes', [
        'tema' => 'requisito',
        'asunto' => 'Consulta con predio distinto',
        'cuerpo' => 'Necesito ayuda con este requisito.',
        'identificador_envio' => (string) Str::uuid(),
        'requisito_roadmap_id' => $reqA->id,
        'predio_id' => $predioB->id,
    ])->assertSessionHasErrors('predio_id');

    // Certificación propia + predio ajeno => 404; + otro predio propio => 422
    $this->actingAs($usuario)->post('/ayuda/solicitudes', [
        'tema' => 'certificacion',
        'asunto' => 'Consulta certificación ajena',
        'cuerpo' => 'Necesito ayuda con esta certificación.',
        'identificador_envio' => (string) Str::uuid(),
        'certificacion_id' => $certA->id,
        'predio_id' => $predioAjeno->id,
    ])->assertNotFound();

    $this->actingAs($usuario)->post('/ayuda/solicitudes', [
        'tema' => 'certificacion',
        'asunto' => 'Consulta certificación incompatible',
        'cuerpo' => 'Necesito ayuda con esta certificación.',
        'identificador_envio' => (string) Str::uuid(),
        'certificacion_id' => $certA->id,
        'predio_id' => $predioB->id,
    ])->assertSessionHasErrors('predio_id');

    // Exportación directa con predio ajeno => 404
    $this->actingAs($usuario)->post('/ayuda/solicitudes', [
        'tema' => 'requisito',
        'asunto' => 'Consulta exportación ajena',
        'cuerpo' => 'Necesito ayuda con esta ruta.',
        'identificador_envio' => (string) Str::uuid(),
        'predio_id' => $predioAjeno->id,
    ])->assertNotFound();

    expect(SolicitudSoporte::count())->toBe(0);
});

test('P2: soporte deriva de forma canónica predio_id para requisito, certificación y exportación propia', function () {
    $usuario = User::factory()->create();
    $predioA = perfilRegresion($usuario, ['nombre_unidad' => 'Predio A']);
    $reqA = $predioA->requisitos()->create(['codigo_tramite' => 'REQ-A', 'nombre' => 'Requisito A', 'categoria' => 'legal', 'costo_calculado' => 0]);

    $org = OrganizacionProductora::create(['user_id' => $usuario->id, 'tipo' => 'individual', 'nombre' => 'Org propia']);
    $certA = Certificacion::create([
        'organizacion_productora_id' => $org->id,
        'predio_id' => $predioA->id,
        'codigo' => 'BPA-SENASA',
        'nombre' => 'BPA SENASA',
        'estado' => 'en_preparacion',
        'alcance' => ['cultivo' => 'Mango', 'variedad' => 'Edward', 'campana' => '2026/2027'],
    ]);

    // Requisito propio sin predio_id explícito => deriva predio_id canónico
    $this->actingAs($usuario)->post('/ayuda/solicitudes', [
        'tema' => 'requisito',
        'asunto' => 'Consulta válida de requisito',
        'cuerpo' => 'Necesito ayuda con el requisito de mi predio.',
        'identificador_envio' => (string) Str::uuid(),
        'requisito_roadmap_id' => $reqA->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    // Certificación propia sin predio_id explícito => deriva predio_id canónico
    $this->actingAs($usuario)->post('/ayuda/solicitudes', [
        'tema' => 'certificacion',
        'asunto' => 'Consulta válida de certificación',
        'cuerpo' => 'Necesito ayuda con la certificación de mi predio.',
        'identificador_envio' => (string) Str::uuid(),
        'certificacion_id' => $certA->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $casos = SolicitudSoporte::orderBy('id')->get();
    expect($casos)->toHaveCount(2)
        ->and($casos[0]->predio_id)->toBe($predioA->id)
        ->and($casos[0]->requisito_roadmap_id)->toBe($reqA->id)
        ->and($casos[0]->contexto_snapshot['predio_id'])->toBe($predioA->id)
        ->and($casos[1]->predio_id)->toBe($predioA->id)
        ->and($casos[1]->certificacion_id)->toBe($certA->id)
        ->and($casos[1]->contexto_snapshot['predio_id'])->toBe($predioA->id);
});

test('P2: editar predio y cambiar alcance en un envío sincroniza unidad y perfiles activos conservando instantáneas', function () {
    $this->seed(RoadmapCatalogSeeder::class);
    $usuario = User::factory()->create();

    $inicial = perfilRegresion($usuario);
    $unidadId = $inicial->cultivoCampana->unidad_productiva_id;
    $hermanoActivo = $usuario->predios()->create(array_diff_key(datosPredioRegresion([
        'mercado_destino' => 'Unión Europea',
        'pais_destino_codigo' => 'EU',
    ]), ['nuevo' => true]));
    app(ContextosProductivos::class)->vincular($hermanoActivo, $unidadId);

    $historicoArchivado = $usuario->predios()->create([
        ...array_diff_key(datosPredioRegresion([
            'cultivo' => 'Uva',
            'variedad' => 'Red Globe',
        ]), ['nuevo' => true]),
        'archivado_en' => now()->subDay(),
    ]);
    app(ContextosProductivos::class)->vincular($historicoArchivado, $unidadId);

    $casoPrevio = app(AtencionSoporte::class)->crear($usuario, [
        'tema' => 'requisito',
        'asunto' => 'Consulta previa al cambio',
        'cuerpo' => 'Consulta creada sobre el perfil inicial.',
        'identificador_envio' => (string) Str::uuid(),
        'predio_id' => $inicial->id,
    ]);

    $this->actingAs($usuario)->patch('/predio/'.$inicial->id, datosPredioRegresion([
        'nuevo' => false,
        'confirmar_cambio' => true,
        'archivar_anterior' => true,
        'cultivo' => 'Palto',
        'variedad' => 'Hass',
        'nombre_unidad' => 'Terreno corregido',
        'distrito' => 'Distrito corregido',
    ]))->assertRedirect()->assertSessionHasNoErrors();

    $nuevo = $usuario->predios()->latest('id')->firstOrFail();

    expect($nuevo->nombre_unidad)->toBe('Terreno corregido')
        ->and($nuevo->distrito)->toBe('Distrito corregido')
        ->and($nuevo->cultivo)->toBe('Palto')
        ->and($nuevo->cultivoCampana->unidadProductiva->nombre)->toBe('Terreno corregido')
        ->and($nuevo->cultivoCampana->unidadProductiva->distrito)->toBe('Distrito corregido')
        ->and($hermanoActivo->fresh()->nombre_unidad)->toBe('Terreno corregido')
        ->and($hermanoActivo->fresh()->distrito)->toBe('Distrito corregido')
        // Perfiles archivados e instantáneas de soporte conservan sus datos históricos.
        ->and($inicial->fresh()->getAttribute('archivado_en'))->not->toBeNull()
        ->and($inicial->fresh()->nombre_unidad)->toBe('Terreno inicial')
        ->and($inicial->fresh()->distrito)->toBe('Chulucanas')
        ->and($historicoArchivado->fresh()->nombre_unidad)->toBe('Terreno inicial')
        ->and($historicoArchivado->fresh()->distrito)->toBe('Chulucanas')
        ->and($casoPrevio->fresh()->contexto_snapshot['cultivo'])->toBe('Mango');
});

test('P2: filtrar Archivos por ruta aplica a listas documentales y alertas respetando alcance autorizado y cuota global', function () {
    $usuario = User::factory()->create();
    $otro = User::factory()->create();

    $predioA = perfilRegresion($usuario, ['nombre_unidad' => 'Terreno A']);
    $predioB = perfilRegresion($usuario, ['nombre_unidad' => 'Terreno B']);
    $predioAjeno = perfilRegresion($otro, ['nombre_unidad' => 'Terreno ajeno']);

    $reqA = $predioA->requisitos()->create([
        'codigo_tramite' => 'CHECK-A',
        'nombre' => 'Lista A',
        'categoria' => 'legal',
        'estado' => 'en_proceso',
        'costo_calculado' => 0,
        'origen_regla' => ['documentos_organizacion' => [['codigo' => 'DOC_A', 'nombre' => 'Documento A']]],
    ]);
    $reqB = $predioB->requisitos()->create([
        'codigo_tramite' => 'CHECK-B',
        'nombre' => 'Lista B',
        'categoria' => 'legal',
        'estado' => 'en_proceso',
        'costo_calculado' => 0,
        'origen_regla' => ['documentos_organizacion' => [['codigo' => 'DOC_B', 'nombre' => 'Documento B']]],
    ]);

    DocumentoRequisito::create([
        'user_id' => $usuario->id,
        'requisito_roadmap_id' => $reqA->id,
        'tipo_documento_codigo' => 'DOC_A',
        'nombre_original' => 'alerta-a.pdf',
        'ruta_archivo' => 'expedientes/alerta-a.pdf',
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 100,
        'fecha_vencimiento' => today()->addDays(5),
    ]);
    DocumentoRequisito::create([
        'user_id' => $usuario->id,
        'requisito_roadmap_id' => $reqB->id,
        'tipo_documento_codigo' => 'DOC_B',
        'nombre_original' => 'alerta-b.pdf',
        'ruta_archivo' => 'expedientes/alerta-b.pdf',
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 250,
        'fecha_vencimiento' => today()->subDay(),
    ]);

    $org = OrganizacionProductora::create(['user_id' => $usuario->id, 'tipo' => 'individual', 'nombre' => 'Org propia']);
    $cert = Certificacion::create([
        'organizacion_productora_id' => $org->id,
        'predio_id' => $predioA->id,
        'codigo' => 'BPA-SENASA',
        'nombre' => 'BPA SENASA',
        'estado' => 'en_preparacion',
        'alcance' => ['cultivo' => 'Mango'],
    ]);
    $paso = PasoCertificacion::create([
        'certificacion_id' => $cert->id,
        'codigo' => 'PASO-1',
        'nombre' => 'Registro BPA',
        'descripcion' => 'Organizar evidencia del registro BPA.',
        'orden' => 1,
        'estado' => 'por_organizar',
    ]);
    DocumentoCertificacion::create([
        'paso_certificacion_id' => $paso->id,
        'user_id' => $usuario->id,
        'nombre_original' => 'cert-vence.pdf',
        'ruta_archivo' => 'expedientes/cert-vence.pdf',
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 150,
        'fecha_vencimiento' => today()->addDays(8),
    ]);

    // Filtrar por ruta de exportación A muestra solo checklists, documentos y alertas de A; la cuota sigue siendo global.
    $this->actingAs($usuario)
        ->get('/mis-archivos?ruta=exportacion:'.$predioA->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('documentos', 1)
            ->where('documentos.0.nombre_original', 'alerta-a.pdf')
            ->has('checklists', 1)
            ->where('checklists.0.requisito.id', $reqA->id)
            ->has('alertas_vencimiento', 1)
            ->where('alertas_vencimiento.0.nombre', 'alerta-a.pdf')
            ->where('resumen.proximos_30_dias', 1)
            ->where('resumen.vencidos', 0)
            ->where('resumen.total_documentos', 3)
            ->where('resumen.bytes_usados', 500)
        );

    // Filtrar por certificación no muestra checklists de exportaciones ni alertas de otras rutas.
    $this->actingAs($usuario)
        ->get('/mis-archivos?ruta=certificacion:'.$cert->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('documentos', 1)
            ->where('documentos.0.nombre_original', 'cert-vence.pdf')
            ->has('checklists', 0)
            ->has('alertas_vencimiento', 1)
            ->where('alertas_vencimiento.0.nombre', 'cert-vence.pdf')
            ->where('resumen.proximos_30_dias', 1)
            ->where('resumen.vencidos', 0)
            ->where('resumen.total_documentos', 3)
        );

    // Ruta de otra cuenta se rechaza.
    $this->actingAs($usuario)
        ->get('/mis-archivos?ruta=exportacion:'.$predioAjeno->id)
        ->assertForbidden();
});

test('P2: adjuntar documentos en soporte genera pendiente de lectura, notifica al asesor tras commit y reanuda espera', function () {
    Storage::fake('local');
    Notification::fake();

    $agricultor = User::factory()->create();
    $asesor = User::factory()->create(['rol' => 'asesor']);
    $caso = app(AtencionSoporte::class)->crear($agricultor, [
        'tema' => 'app',
        'asunto' => 'Consulta de documentos',
        'cuerpo' => 'Necesito ayuda con mis documentos.',
        'identificador_envio' => (string) Str::uuid(),
    ]);
    $caso->update(['asesor_id' => $asesor->id, 'estado' => 'esperando_agricultor']);

    DB::table('lecturas_soporte')->insert([
        'solicitud_soporte_id' => $caso->id,
        'user_id' => $asesor->id,
        'ultimo_mensaje_id' => $caso->mensajes()->max('id'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $notificacionesAntes = Notification::sent($asesor, AvisoSoporte::class)->count();

    $this->actingAs($agricultor)
        ->post('/atencion/'.$caso->id.'/adjuntos', [
            'revision' => $caso->revision,
            'operacion' => (string) Str::uuid(),
            'consentimiento' => true,
            'archivos' => [UploadedFile::fake()->create('evidencia.pdf', 10, 'application/pdf')],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $presentacion = app(PresentacionSoporte::class);

    expect($caso->documentos()->count())->toBe(1)
        ->and($presentacion->sinLeer($presentacion->consulta($asesor), $asesor)->exists())->toBeTrue()
        ->and($presentacion->sinLeer($presentacion->consulta($agricultor), $agricultor)->exists())->toBeFalse()
        ->and($caso->fresh()->estado)->toBe('en_atencion')
        ->and(Notification::sent($asesor, AvisoSoporte::class)->count())->toBe($notificacionesAntes + 1);

    // Al leer el caso el asesor, desaparece el indicador de pendiente de lectura.
    $this->actingAs($asesor)->get(route('soporte.casos.show', $caso))->assertOk();
    expect($presentacion->sinLeer($presentacion->consulta($asesor), $asesor)->exists())->toBeFalse();

    // Un envío rechazado por revisión obsoleta (conflicto / rollback) no notifica al asesor.
    $this->actingAs($agricultor)
        ->post('/atencion/'.$caso->id.'/adjuntos', [
            'revision' => 1,
            'operacion' => (string) Str::uuid(),
            'consentimiento' => true,
            'archivos' => [UploadedFile::fake()->create('conflicto.pdf', 10, 'application/pdf')],
        ])
        ->assertConflict();

    expect(Notification::sent($asesor, AvisoSoporte::class)->count())->toBe($notificacionesAntes + 1);
});

test('P2: indicadores de seguimiento evitan consultas repetidas de completados conservando resultados y permisos', function () {
    $agricultor = User::factory()->create();
    $asesor = User::factory()->create(['rol' => 'asesor']);
    $predio = perfilRegresion($agricultor);

    $req1 = $predio->requisitos()->create([
        'codigo_tramite' => 'PASO-1',
        'nombre' => 'Paso 1',
        'categoria' => 'legal',
        'estado' => 'completado',
        'visible_en_roadmap' => true,
        'costo_calculado' => 0,
    ]);
    $req2 = $predio->requisitos()->create([
        'codigo_tramite' => 'PASO-2',
        'nombre' => 'Paso 2',
        'categoria' => 'legal',
        'estado' => 'en_proceso',
        'dependencia_codigo' => 'PASO-1',
        'visible_en_roadmap' => true,
        'costo_calculado' => 0,
    ]);
    $req3 = $predio->requisitos()->create([
        'codigo_tramite' => 'PASO-3',
        'nombre' => 'Paso 3',
        'categoria' => 'legal',
        'estado' => 'bloqueado',
        'dependencia_codigo' => 'PASO-2',
        'visible_en_roadmap' => true,
        'costo_calculado' => 0,
    ]);
    foreach (range(4, 20) as $n) {
        $predio->requisitos()->create([
            'codigo_tramite' => 'PASO-'.$n,
            'nombre' => 'Paso '.$n,
            'categoria' => 'legal',
            'estado' => 'en_proceso',
            'dependencia_codigo' => $n % 2 === 0 ? 'PASO-1' : null,
            'visible_en_roadmap' => true,
            'costo_calculado' => 0,
        ]);
    }

    $this->actingAs($agricultor);
    DB::enableQueryLog();
    DB::flushQueryLog();
    $captura = app(IndicadoresAvance::class)->captura($agricultor);
    $consultas = DB::getQueryLog();
    DB::disableQueryLog();

    $consultasCompletados = array_filter(
        $consultas,
        fn (array $q): bool => str_contains($q['query'], 'from "requisitos_roadmap"') && str_contains($q['query'], '"estado" = ?'),
    );

    $filasPorId = collect($captura['requisitos'])->keyBy('id');
    expect($consultasCompletados)->toHaveCount(1)
        ->and($filasPorId->get('ruta-'.$req1->id)['pendientes'])->toBe([])
        ->and($filasPorId->get('ruta-'.$req2->id)['pendientes'])->toBe([])
        ->and($filasPorId->get('ruta-'.$req3->id)['pendientes'])->toBe(['PASO-2']);

    // Comprobar alcance del asesor: solo ve los requisitos de sus casos asignados,
    // pero sus dependencias contra pasos completados del predio siguen siendo exactas.
    $caso = SolicitudSoporte::create([
        'codigo' => 'AY-SEG-01',
        'solicitante_id' => $agricultor->id,
        'asesor_id' => $asesor->id,
        'predio_id' => $predio->id,
        'requisito_roadmap_id' => $req2->id,
        'tema' => 'requisito',
        'asunto' => 'Apoyo paso 2',
        'estado' => 'en_atencion',
        'identificador_envio' => (string) Str::uuid(),
        'ultima_actividad_en' => now(),
    ]);
    expect($caso->id)->toBeGreaterThan(0);

    $capturaAsesor = app(IndicadoresAvance::class)->captura($asesor);
    expect($capturaAsesor['requisitos'])->toHaveCount(1)
        ->and($capturaAsesor['requisitos'][0]['id'])->toBe('ruta-'.$req2->id)
        ->and($capturaAsesor['requisitos'][0]['pendientes'])->toBe([]);
});

test('P1: mantener-reportes caduca y limpia de forma durable los directorios de reportes vencidos', function () {
    Storage::fake('local');
    $usuario = User::factory()->create();
    $reporteId = (string) Str::uuid();
    Storage::disk('local')->put("reportes/{$reporteId}/export.pdf", '%PDF-1.4 vencido');
    DB::table('reportes_consolidados')->insert([
        'id' => $reporteId,
        'user_id' => $usuario->id,
        'filtros' => '{}',
        'captura' => '{"predios":[]}',
        'estado' => 'listo',
        'vence_en' => now()->subMinute(),
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);

    $this->artisan('seguimiento:mantener-reportes')->assertSuccessful();

    $reporte = DB::table('reportes_consolidados')->where('id', $reporteId)->first();
    expect($reporte)->not->toBeNull()
        ->and($reporte->estado)->toBe('caducado')
        ->and(DB::table('archivos_pendientes_eliminacion')->count())->toBe(0);
    Storage::disk('local')->assertMissing("reportes/{$reporteId}/export.pdf");
});

test('P2: indicadores sin dependencias no ejecutan consultas extra de completados y certificaciones resuelven en lote', function () {
    $agricultor = User::factory()->create();
    $predio = perfilRegresion($agricultor);
    foreach (range(1, 10) as $n) {
        $predio->requisitos()->create([
            'codigo_tramite' => 'SIN-DEP-'.$n,
            'nombre' => 'Sin dep '.$n,
            'categoria' => 'legal',
            'estado' => 'en_proceso',
            'visible_en_roadmap' => true,
            'costo_calculado' => 0,
        ]);
    }
    $org = OrganizacionProductora::create(['user_id' => $agricultor->id, 'tipo' => 'individual', 'nombre' => 'Org']);
    $cert = Certificacion::create([
        'organizacion_productora_id' => $org->id,
        'predio_id' => $predio->id,
        'codigo' => 'BPA-SENASA',
        'nombre' => 'BPA SENASA',
        'estado' => 'en_preparacion',
        'alcance' => ['cultivo' => 'Mango'],
    ]);
    $p1 = PasoCertificacion::create([
        'certificacion_id' => $cert->id,
        'codigo' => 'CERT-1',
        'nombre' => 'Paso 1',
        'descripcion' => 'Primer paso',
        'orden' => 1,
        'estado' => 'organizado',
    ]);
    $p2 = PasoCertificacion::create([
        'certificacion_id' => $cert->id,
        'codigo' => 'CERT-2',
        'nombre' => 'Paso 2',
        'descripcion' => 'Segundo paso',
        'orden' => 2,
        'estado' => 'por_organizar',
        'dependencias' => ['CERT-1'],
    ]);
    $p3 = PasoCertificacion::create([
        'certificacion_id' => $cert->id,
        'codigo' => 'CERT-3',
        'nombre' => 'Paso 3',
        'descripcion' => 'Tercer paso',
        'orden' => 3,
        'estado' => 'por_organizar',
        'dependencias' => ['CERT-2'],
    ]);

    $this->actingAs($agricultor);
    DB::enableQueryLog();
    DB::flushQueryLog();
    $captura = app(IndicadoresAvance::class)->captura($agricultor);
    $consultas = DB::getQueryLog();
    DB::disableQueryLog();

    $consultasReqCompletados = array_filter(
        $consultas,
        fn (array $q): bool => str_contains($q['query'], 'from "requisitos_roadmap"') && str_contains($q['query'], '"estado" = ?'),
    );
    $consultasPasosOrganizados = array_filter(
        $consultas,
        fn (array $q): bool => str_contains($q['query'], 'from "pasos_certificacion"') && str_contains($q['query'], '"estado" = ?'),
    );

    $filas = collect($captura['requisitos'])->keyBy('id');
    expect($consultasReqCompletados)->toHaveCount(0)
        ->and($consultasPasosOrganizados)->toHaveCount(1)
        ->and($filas->get('paso-'.$p1->id)['pendientes'])->toBe([])
        ->and($filas->get('paso-'.$p2->id)['pendientes'])->toBe([])
        ->and($filas->get('paso-'.$p3->id)['pendientes'])->toBe(['CERT-2']);
});
