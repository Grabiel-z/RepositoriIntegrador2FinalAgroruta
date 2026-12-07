<?php

use App\Models\SolicitudSoporte;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

test('un caso nuevo conserva su objetivo y muestra el vencimiento de primera respuesta', function () {
    $this->freezeTime();
    config(['soporte.sla.respuesta_minutos' => 60, 'soporte.sla.resolucion_minutos' => 120]);
    $agricultor = User::factory()->create();
    $this->actingAs($agricultor)->post(route('ayuda.solicitudes.store'), [
        'tema' => 'app', 'asunto' => 'Consulta de atención', 'cuerpo' => 'Necesito ayuda con mi expediente.',
        'identificador_envio' => (string) Str::uuid(),
    ])->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->travel(61)->minutes();
    config(['soporte.sla.respuesta_minutos' => 500]);
    $this->get(route('ayuda.solicitudes.show', $caso))->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('caso.sla.respuesta.objetivo_minutos', 60)
        ->where('caso.sla.respuesta.estado', 'vencido')
        ->where('caso.sla.resolucion.estado', 'pendiente'));
});

test('confirmar no borra la primera respuesta ni la primera solución del SLA', function () {
    $this->freezeTime();
    config(['soporte.sla.respuesta_minutos' => 60, 'soporte.sla.resolucion_minutos' => 120]);
    $agricultor = User::factory()->create();
    $asesor = User::factory()->create(['rol' => 'asesor']);
    $admin = User::factory()->create(['rol' => 'administrador']);
    $this->actingAs($agricultor)->post(route('ayuda.solicitudes.store'), [
        'tema' => 'app', 'asunto' => 'Consulta con solución', 'cuerpo' => 'Necesito orientación para mis documentos.',
        'identificador_envio' => (string) Str::uuid(),
    ])->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), [
        'asesor_id' => $asesor->id, 'revision' => 1, 'motivo' => 'Asignación de prueba',
    ])->assertRedirect();
    $this->travel(30)->minutes();
    $this->actingAs($asesor)->post(route('atencion.mensaje', $caso), [
        'cuerpo' => 'Estamos revisando tu consulta.', 'revision' => 2, 'identificador_envio' => (string) Str::uuid(),
    ])->assertRedirect();
    $this->travel(100)->minutes();
    $this->patch(route('atencion.estado', $caso), ['accion' => 'resuelto', 'revision' => 3, 'motivo' => 'Esta es la solución propuesta.'])->assertRedirect();
    $this->actingAs($agricultor)->patch(route('atencion.estado', $caso), ['accion' => 'confirmar', 'revision' => 4, 'motivo' => 'Confirmo la solución.'])->assertRedirect();
    $this->get(route('ayuda.solicitudes.show', $caso))->assertInertia(fn (Assert $p) => $p
        ->where('caso.sla.respuesta.estado', 'en_plazo')
        ->where('caso.sla.resolucion.estado', 'vencido'));
});

test('las solicitudes anteriores a la política no reciben un SLA inventado', function () {
    $agricultor = User::factory()->create();
    $caso = SolicitudSoporte::create([
        'codigo' => 'AY-HISTORICO', 'solicitante_id' => $agricultor->id, 'tema' => 'app',
        'asunto' => 'Consulta histórica', 'ultima_actividad_en' => now()->subDays(60),
        'identificador_envio' => (string) Str::uuid(),
    ]);
    $this->actingAs($agricultor)->get(route('ayuda.solicitudes.show', $caso))->assertInertia(fn (Assert $p) => $p
        ->where('caso.sla.politica', null)->where('caso.sla.respuesta.estado', 'sin_medicion'));
});

test('eliminar al asesor conserva la primera respuesta histórica', function () {
    $this->freezeTime();
    $agricultor = User::factory()->create();
    $asesor = User::factory()->create(['rol' => 'asesor']);
    $admin = User::factory()->create(['rol' => 'administrador']);
    $this->actingAs($agricultor)->post(route('ayuda.solicitudes.store'), [
        'tema' => 'app', 'asunto' => 'Consulta histórica del SLA', 'cuerpo' => 'Necesito ayuda con los documentos.',
        'identificador_envio' => (string) Str::uuid(),
    ])->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), [
        'asesor_id' => $asesor->id, 'revision' => 1, 'motivo' => 'Asignación de prueba',
    ])->assertRedirect();
    $this->travel(30)->minutes();
    $respuestaEn = now()->toIso8601String();
    $this->actingAs($asesor)->post(route('atencion.mensaje', $caso), [
        'cuerpo' => 'Revisamos tu consulta.', 'revision' => 2, 'identificador_envio' => (string) Str::uuid(),
    ])->assertRedirect();
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors()->assertRedirect();
    expect($asesor->fresh())->toBeNull();
    $this->travel(2)->days();
    $this->actingAs($agricultor)->get(route('ayuda.solicitudes.show', $caso))->assertInertia(fn (Assert $p) => $p
        ->where('caso.sla.respuesta.estado', 'en_plazo')
        ->where('caso.sla.respuesta.atendido_en', $respuestaEn));
});

test('cancelar se distingue de confirmar aunque el motivo use el mismo texto', function () {
    $agricultor = User::factory()->create();
    $this->actingAs($agricultor)->post(route('ayuda.solicitudes.store'), [
        'tema' => 'app', 'asunto' => 'Cancelar solicitud', 'cuerpo' => 'Necesito orientación sobre la app.',
        'identificador_envio' => (string) Str::uuid(),
    ])->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->patch(route('atencion.estado', $caso), ['accion' => 'cancelar', 'revision' => 1, 'motivo' => 'Solución confirmada'])->assertRedirect();
    $this->get(route('ayuda.solicitudes.show', $caso))->assertInertia(fn (Assert $p) => $p
        ->where('caso.sla.respuesta.estado', 'cancelado')
        ->where('caso.sla.resolucion.estado', 'cancelado'));
});
