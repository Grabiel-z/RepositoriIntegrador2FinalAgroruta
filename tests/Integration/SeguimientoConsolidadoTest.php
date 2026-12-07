<?php

use App\Jobs\GenerarReporteConsolidado;
use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\OrganizacionProductora;
use App\Models\PasoCertificacion;
use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use App\Services\Seguimiento\IndicadoresAvance;
use App\Services\Seguimiento\ReportesConsolidados;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

function escenarioSeguimiento(): array
{
    $usuario = User::factory()->create();
    $predio = Predio::create(['user_id' => $usuario->id, 'nombre_unidad' => 'Predio de prueba', 'cultivo' => 'Mango', 'variedad' => 'Kent', 'hectareas' => 2, 'distrito' => 'Piura', 'mercado_destino' => 'USA', 'pais_destino_codigo' => 'US', 'presentacion' => 'fresco', 'perfil_comprador' => 'Importador comercial estadounidense']);
    $org = OrganizacionProductora::create(['user_id' => $usuario->id, 'nombre' => 'Cooperativa de prueba', 'tipo' => 'cooperativa']);
    $cert = Certificacion::create(['organizacion_productora_id' => $org->id, 'predio_id' => $predio->id, 'codigo' => 'BPA-SENASA', 'nombre' => 'BPA']);
    $paso = PasoCertificacion::create(['certificacion_id' => $cert->id, 'codigo' => 'PRUEBA', 'nombre' => 'Paso de prueba', 'descripcion' => 'Evidencia', 'orden' => 1, 'documentos_esperados' => [['codigo' => 'evidencia', 'nombre' => 'Evidencia']]]);

    return [$usuario, $predio, $org, $cert, $paso];
}

function generarReportePrueba($test, User $usuario, array $filtros = []): string
{
    $respuesta = $test->actingAs($usuario)->postJson('/reportes', $filtros)->assertAccepted();
    $id = $respuesta->json('id');
    (new GenerarReporteConsolidado($id))->handle(app(ReportesConsolidados::class));

    return $id;
}

test('el tablero distingue ausencia de requisitos y muestra predios autorizados', function () {
    [$usuario] = escenarioSeguimiento();
    $this->actingAs($usuario)->getJson('/indicadores')->assertOk()->assertJsonPath('predios.0.avance', null)->assertJsonPath('promedio_dias_etapa', null);
    $otro = User::factory()->create();
    $this->actingAs($otro)->getJson('/indicadores')->assertOk()->assertJsonCount(0, 'predios');
    $this->getJson('/indicadores?predio_id=1')->assertForbidden();
});

test('todas las dependencias se cumplen y consultar no modifica el historial', function () {
    [$usuario, $predio] = escenarioSeguimiento();
    $campos = ['predio_id' => $predio->id, 'nombre' => 'Requisito', 'categoria' => 'legal', 'estado' => 'en_proceso'];
    $a = RequisitoRoadmap::create(['codigo_tramite' => 'A', ...$campos]);
    $b = RequisitoRoadmap::create(['codigo_tramite' => 'B', ...$campos]);
    $c = RequisitoRoadmap::create(['codigo_tramite' => 'C', ...$campos, 'estado' => 'bloqueado', 'dependencias' => ['A', 'B']]);
    $this->actingAs($usuario)->patch("/requisitos/{$c->id}/estado", ['estado' => 'completado', 'estado_esperado' => 'bloqueado'])->assertSessionHasErrors('estado');
    $a->update(['estado' => 'completado']);
    expect($c->fresh()->estado)->toBe('bloqueado');
    $b->update(['estado' => 'completado']);
    expect($c->fresh()->estado)->toBe('en_proceso');
    $cantidad = DB::table('eventos_avance')->count();
    $this->get('/roadmap')->assertOk();
    expect(DB::table('eventos_avance')->count())->toBe($cantidad);
    $a->update(['estado' => 'en_proceso']);
    expect($c->fresh()->estado)->toBe('bloqueado');
});

test('cooperativa requiere consentimiento y la revocación impide descargar reportes previos', function () {
    Storage::fake('local');
    [$responsable, , $org] = escenarioSeguimiento();
    [$miembro, $predio, , , $paso] = escenarioSeguimiento();
    $this->actingAs($miembro)->post(route('certificaciones.documentos.store', $paso), ['archivo' => UploadedFile::fake()->create('privado.pdf', 10, 'application/pdf'), 'tipo_documento_codigo' => 'evidencia'])->assertSessionHasNoErrors();
    $this->actingAs($responsable)->post("/organizaciones/{$org->id}/miembros", ['email' => $miembro->email])->assertSessionHasNoErrors();
    $id = DB::table('miembros_organizacion')->where('organizacion_productora_id', $org->id)->where('user_id', $miembro->id)->value('id');
    $this->getJson('/indicadores')->assertJsonCount(1, 'predios');
    $this->actingAs($miembro)->patch("/organizaciones/miembros/{$id}", ['accion' => 'aceptar', 'predios' => [$predio->id], 'documentos' => false])->assertSessionHasNoErrors();
    $this->actingAs($responsable)->getJson('/indicadores')->assertJsonCount(2, 'predios')->assertJsonCount(0, 'evidencias');
    $this->actingAs($miembro)->patch("/organizaciones/miembros/{$id}", ['accion' => 'aceptar', 'predios' => [$predio->id], 'documentos' => true])->assertSessionHasNoErrors();
    $reporte = generarReportePrueba($this, $responsable);
    $this->get("/reportes/{$reporte}/descargar/pdf")->assertOk();
    $this->actingAs($miembro)->patch("/organizaciones/miembros/{$id}", ['accion' => 'revocar'])->assertSessionHasNoErrors();
    $this->actingAs($responsable)->get("/reportes/{$reporte}/descargar/pdf")->assertForbidden();
});

test('reportes generan PDF y Excel reales con el mismo alcance y cadenas seguras', function () {
    Storage::fake('local');
    [$usuario, , , , $paso] = escenarioSeguimiento();
    $this->actingAs($usuario)->post(route('certificaciones.documentos.store', $paso), ['archivo' => UploadedFile::fake()->create('=SUM(1).pdf', 10, 'application/pdf'), 'tipo_documento_codigo' => 'evidencia'])->assertSessionHasNoErrors();
    $id = generarReportePrueba($this, $usuario);
    expect(DB::table('reportes_consolidados')->where('id', $id)->value('estado'))->toBe('listo');
    expect(Storage::disk('local')->get("reportes/{$id}/consolidado.pdf"))->toStartWith('%PDF');
    $libro = IOFactory::load(Storage::disk('local')->path("reportes/{$id}/consolidado.xlsx"));
    expect($libro->getSheetByName('Evidencias')->getCell('A2')->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($libro->getSheetByName('Evidencias')->getCell('A2')->getValue())->toBe('=SUM(1).pdf');
    $libro->disconnectWorksheets();
    $this->get("/reportes/{$id}/descargar/xlsx")->assertOk();
    $this->travel(8)->days();
    $this->get("/reportes/{$id}/descargar/pdf")->assertStatus(410);
    $this->artisan('seguimiento:mantener-reportes')->assertSuccessful();
    Storage::disk('local')->assertMissing("reportes/{$id}/consolidado.pdf");
});

test('un reporte fallido se reintenta sin cambiar su captura', function () {
    Queue::fake();
    [$usuario] = escenarioSeguimiento();
    $id = (string) Str::uuid();
    $captura = app(IndicadoresAvance::class)->captura($usuario);
    DB::table('reportes_consolidados')->insert([
        'id' => $id,
        'user_id' => $usuario->id,
        'filtros' => json_encode([], JSON_THROW_ON_ERROR),
        'captura' => json_encode($captura, JSON_THROW_ON_ERROR),
        'estado' => 'fallido',
        'error' => 'Error temporal de generación.',
        'vence_en' => now()->addDays(7),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($usuario)->post("/reportes/{$id}/reintentar")->assertRedirect();

    expect(DB::table('reportes_consolidados')->where('id', $id)->value('estado'))->toBe('pendiente')
        ->and(DB::table('reportes_consolidados')->where('id', $id)->value('error'))->toBeNull();
    Queue::assertPushed(GenerarReporteConsolidado::class, fn (GenerarReporteConsolidado $job): bool => $job->id === $id);
});

test('el mantenimiento caduca archivos y recupera trabajos interrumpidos', function () {
    Storage::fake('local');
    [$usuario] = escenarioSeguimiento();
    $caducado = (string) Str::uuid();
    $interrumpido = (string) Str::uuid();
    foreach ([$caducado => ['listo', now()->subDay()], $interrumpido => ['procesando', now()->addDays(6)]] as $id => [$estado, $vence]) {
        DB::table('reportes_consolidados')->insert([
            'id' => $id,
            'user_id' => $usuario->id,
            'filtros' => json_encode([], JSON_THROW_ON_ERROR),
            'captura' => json_encode([], JSON_THROW_ON_ERROR),
            'estado' => $estado,
            'vence_en' => $vence,
            'created_at' => now()->subMinutes(11),
            'updated_at' => now()->subMinutes(11),
        ]);
    }
    Storage::disk('local')->put("reportes/{$caducado}/consolidado.pdf", 'privado');

    $this->artisan('seguimiento:mantener-reportes')->assertSuccessful();

    expect(DB::table('reportes_consolidados')->where('id', $caducado)->value('estado'))->toBe('caducado')
        ->and(Storage::disk('local')->exists("reportes/{$caducado}/consolidado.pdf"))->toBeFalse()
        ->and(DB::table('reportes_consolidados')->where('id', $interrumpido)->value('estado'))->toBe('fallido');
});

test('el rango filtra evidencias sin falsificar el estado actual y valida fechas invertidas', function () {
    Storage::fake('local');
    [$usuario, , , , $paso] = escenarioSeguimiento();
    $this->actingAs($usuario)->post(route('certificaciones.documentos.store', $paso), ['archivo' => UploadedFile::fake()->create('hoy.pdf', 10, 'application/pdf')]);
    $this->getJson('/indicadores?desde=2001-01-01&hasta=2001-02-01')->assertOk()->assertJsonCount(0, 'evidencias')->assertJsonCount(1, 'certificaciones');
    $this->getJson('/indicadores?desde=2026-10-20&hasta=2026-10-01')->assertUnprocessable();
});

test('un lote idempotente recupera confirmaciones perdidas sin duplicar el archivo', function () {
    Storage::fake('local');
    [$usuario, , , $cert, $paso] = escenarioSeguimiento();
    $operacion = (string) Str::uuid();
    $this->actingAs($usuario);
    $id = $this->postJson("/certificaciones/{$cert->id}/cargas", ['operacion' => $operacion])->assertOk()->json('id');
    $this->postJson("/certificaciones/{$cert->id}/cargas", ['operacion' => $operacion])->assertJsonPath('id', $id);
    $item = (string) Str::uuid();
    $datos = ['operacion' => $item, 'paso_id' => $paso->id, 'archivo' => UploadedFile::fake()->create('registro.pdf', 10, 'application/pdf'), 'tipo_documento_codigo' => 'evidencia'];
    $this->postJson("/cargas/{$id}/archivos", $datos)->assertOk();
    $datos['archivo'] = UploadedFile::fake()->create('registro.pdf', 10, 'application/pdf');
    $this->postJson("/cargas/{$id}/archivos", $datos)->assertOk();
    expect(DocumentoCertificacion::count())->toBe(1);
    $this->getJson("/cargas/{$id}")->assertJsonPath('items.0.estado', 'guardado');
    [, , , , $otroPaso] = escenarioSeguimiento();
    $datos['paso_id'] = $otroPaso->id;
    $this->postJson("/cargas/{$id}/archivos", $datos)->assertNotFound();
});

test('los lotes son privados y un ítem cancelado no acepta una carga tardía', function () {
    Storage::fake('local');
    [$usuario, , , $certificacion, $paso] = escenarioSeguimiento();
    $lote = $this->actingAs($usuario)
        ->postJson("/certificaciones/{$certificacion->id}/cargas", ['operacion' => (string) Str::uuid()])
        ->assertOk()
        ->json('id');
    $intruso = User::factory()->create();
    $this->actingAs($intruso)->getJson("/cargas/{$lote}")->assertNotFound();

    $item = (string) Str::uuid();
    $operacion = (string) Str::uuid();
    DB::table('items_carga')->insert([
        'id' => $item,
        'lote_id' => $lote,
        'operacion' => $operacion,
        'paso_certificacion_id' => $paso->id,
        'metadatos' => json_encode(['paso_id' => $paso->id], JSON_THROW_ON_ERROR),
        'estado' => 'pendiente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($usuario)->deleteJson("/cargas/{$lote}/archivos/{$item}")->assertOk()->assertJsonPath('estado', 'cancelado');
    $this->postJson("/cargas/{$lote}/archivos", [
        'operacion' => $operacion,
        'paso_id' => $paso->id,
        'archivo' => UploadedFile::fake()->create('tardio.pdf', 10, 'application/pdf'),
    ])->assertConflict();

    expect(DocumentoCertificacion::count())->toBe(0)
        ->and(DB::table('items_carga')->where('id', $item)->value('estado'))->toBe('cancelado');
});

test('cuotas incluyen evidencias de requisitos y certificaciones', function () {
    Storage::fake('local');
    [$usuario, $predio, , , $paso] = escenarioSeguimiento();
    config(['expediente.max_archivos_por_usuario' => 1]);
    $req = RequisitoRoadmap::create(['predio_id' => $predio->id, 'codigo_tramite' => 'X', 'nombre' => 'X', 'categoria' => 'legal']);
    $this->actingAs($usuario)->post(route('requisitos.documentos.store', $req), ['archivo' => UploadedFile::fake()->create('primero.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
    $this->post(route('certificaciones.documentos.store', $paso), ['archivo' => UploadedFile::fake()->create('segundo.pdf', 10, 'application/pdf')])->assertSessionHasErrors('archivo');
    expect(DocumentoRequisito::count())->toBe(1)->and(DocumentoCertificacion::count())->toBe(0);
});

test('organizar requiere evidencia completa y permite exclusiones justificadas solo si son condicionales', function () {
    [$usuario, , , , $paso] = escenarioSeguimiento();
    $this->actingAs($usuario)->patch(route('certificaciones.pasos.update', $paso), ['estado' => 'organizado'])->assertSessionHasErrors('estado');
    $this->patch("/certificaciones/pasos/{$paso->id}/exclusiones", ['exclusiones' => ['evidencia' => 'No quiero adjuntarlo']])->assertUnprocessable();
    $paso->update(['documentos_esperados' => [['codigo' => 'grupo_si_aplica', 'nombre' => 'Grupo']]]);
    $this->patch("/certificaciones/pasos/{$paso->id}/exclusiones", ['exclusiones' => ['grupo_si_aplica' => 'La operación corresponde a un productor individual.']])->assertSessionHasNoErrors();
    $this->patch(route('certificaciones.pasos.update', $paso), ['estado' => 'organizado'])->assertSessionHasNoErrors();
    expect($paso->fresh()->estado)->toBe('organizado');
});

test('avisos de vencimiento son únicos y desaparecen al renovar', function () {
    Storage::fake('local');
    [$usuario, , , , $paso] = escenarioSeguimiento();
    $this->actingAs($usuario)->post(route('certificaciones.documentos.store', $paso), ['archivo' => UploadedFile::fake()->create('vence.pdf', 10, 'application/pdf'), 'fecha_documento' => now()->subDays(10)->toDateString(), 'fecha_vencimiento' => now()->addDays(3)->toDateString()]);
    $this->artisan('seguimiento:vencimientos')->assertSuccessful();
    $this->artisan('seguimiento:vencimientos')->assertSuccessful();
    expect(DB::table('alertas_documentales')->count())->toBe(1)->and($usuario->notifications()->count())->toBe(1);
    DocumentoCertificacion::firstOrFail()->update(['fecha_vencimiento' => now()->addDays(100)]);
    $this->artisan('seguimiento:vencimientos')->assertSuccessful();
    expect(DB::table('alertas_documentales')->count())->toBe(0)->and($usuario->notifications()->count())->toBe(0);
});

test('tiempos excluyen los días de una etapa ya cerrada antes de reabrirla', function () {
    Storage::fake('local');
    [$usuario, , , , $paso] = escenarioSeguimiento();
    $this->actingAs($usuario)->post(route('certificaciones.documentos.store', $paso), ['archivo' => UploadedFile::fake()->create('evidencia.pdf', 10, 'application/pdf'), 'tipo_documento_codigo' => 'evidencia', 'sin_vencimiento' => true])->assertSessionHasNoErrors();
    $this->travel(2)->days();
    $this->patch(route('certificaciones.pasos.update', $paso), ['estado' => 'organizado'])->assertSessionHasNoErrors();
    $this->travel(5)->days();
    $this->patch(route('certificaciones.pasos.update', $paso), ['estado' => 'en_proceso'])->assertSessionHasNoErrors();
    $this->travel(3)->days();
    $this->patch(route('certificaciones.pasos.update', $paso), ['estado' => 'organizado'])->assertSessionHasNoErrors();
    $this->getJson('/indicadores')->assertOk()->assertJsonPath('promedio_dias_etapa', 5)->assertJsonPath('muestra_etapas', 1)->assertJsonPath('certificaciones.0.vigencias_sin_confirmar', 0);
});

test('los límites de carga no consumen el cupo de generar reportes', function () {
    Storage::fake('local');
    [$usuario, , , $cert, $paso] = escenarioSeguimiento();
    $this->actingAs($usuario);
    $lote = $this->postJson("/certificaciones/{$cert->id}/cargas", ['operacion' => (string) Str::uuid()])->json('id');
    for ($i = 0; $i < 12; $i++) {
        $this->postJson("/cargas/{$lote}/archivos", ['operacion' => (string) Str::uuid(), 'paso_id' => $paso->id, 'archivo' => UploadedFile::fake()->create("prueba-{$i}.pdf", 10, 'application/pdf')])->assertOk();
    }
    $this->postJson('/reportes')->assertAccepted();
});

test('las estimaciones requieren diez cierres comparables autorizados', function () {
    [$usuario, $predio] = escenarioSeguimiento();
    $base = ['predio_id' => $predio->id, 'codigo_tramite' => 'COMPARABLE', 'nombre' => 'Actividad comparable', 'categoria' => 'legal', 'estado' => 'en_proceso'];
    $abierto = RequisitoRoadmap::create($base);
    DB::table('eventos_avance')->where('requisito_roadmap_id', $abierto->id)->update(['ocurrido_en' => now()->subDays(5)]);
    $this->actingAs($usuario)->getJson('/indicadores')->assertJsonPath('requisitos.0.estimacion', null);
    for ($i = 0; $i < 10; $i++) {
        $p = Predio::create(['user_id' => $usuario->id, 'nombre_unidad' => "Comparable {$i}", 'cultivo' => 'Mango', 'variedad' => 'Kent', 'hectareas' => 1, 'distrito' => 'Piura', 'mercado_destino' => 'USA', 'perfil_comprador' => 'Importador']);
        $r = RequisitoRoadmap::create([...$base, 'predio_id' => $p->id]);
        DB::table('eventos_avance')->where('requisito_roadmap_id', $r->id)->update(['ocurrido_en' => now()->subDays(4)]);
        $r->update(['estado' => 'completado']);
        DB::table('eventos_avance')->where('requisito_roadmap_id', $r->id)->where('estado', 'completado')->update(['ocurrido_en' => now()->subDays(2)]);
    }
    $fila = collect($this->getJson('/indicadores')->assertOk()->json('requisitos'))->firstWhere('id', 'ruta-'.$abierto->id);
    expect($fila['muestra'])->toBe(10)->and($fila['estimacion'])->toBe(now()->subDays(3)->toDateString())->and($fila['riesgo_retraso'])->toBeTrue();
    $otro = User::factory()->create();
    $this->actingAs($otro)->getJson('/indicadores')->assertJsonCount(0, 'requisitos');
});

test('suspender una cuenta invalida sus avisos y desactivar el módulo cierra sus rutas', function () {
    Storage::fake('local');
    [$usuario, , , , $paso] = escenarioSeguimiento();
    $this->actingAs($usuario)->post(route('certificaciones.documentos.store', $paso), ['archivo' => UploadedFile::fake()->create('vence.pdf', 10, 'application/pdf'), 'fecha_vencimiento' => now()->addDays(3)->toDateString()])->assertSessionHasNoErrors();
    $this->artisan('seguimiento:vencimientos')->assertSuccessful();
    expect($usuario->notifications()->count())->toBe(1);
    $usuario->forceFill(['estado_cuenta' => 'suspendido'])->save();
    expect($usuario->notifications()->count())->toBe(0);
    $usuario->forceFill(['estado_cuenta' => 'activo'])->save();
    config(['seguimiento.enabled' => false]);
    $this->getJson('/indicadores')->assertStatus(503);
    $this->postJson('/reportes')->assertStatus(503);
});
