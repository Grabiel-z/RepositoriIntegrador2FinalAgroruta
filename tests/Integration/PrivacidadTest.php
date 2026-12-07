<?php

use App\Models\SolicitudDerecho;
use App\Models\SolicitudSoporte;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

test('el aviso de privacidad es público y explica el alcance del servicio', function () {
    $this->get('/privacidad')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('aviso.version', 'pe-piloto-2026-11-04')
        ->where('aviso.demostracion', true)
        ->where('aviso.finalidad', fn (string $texto) => str_contains($texto, 'no emite certificados')));
});

test('la exportación personal no permite elegir otra cuenta ni revela secretos', function () {
    $titular = User::factory()->create(['email' => 'titular@qa.test']);
    $otro = User::factory()->create(['email' => 'ajeno@qa.test']);
    $respuesta = $this->actingAs($titular)->get('/privacidad/exportacion?user_id='.$otro->id);
    $respuesta->assertOk()->assertJsonPath('cuenta.email', 'titular@qa.test')->assertJsonMissingPath('cuenta.password');
    expect($respuesta->getContent())->not->toContain('ajeno@qa.test')->not->toContain('remember_token');
    expect($respuesta->headers->get('Cache-Control'))->toContain('no-store');
});

test('una solicitud de derechos y su respuesta solo son visibles por el titular y el administrador', function () {
    $titular = User::factory()->create();
    $otro = User::factory()->create();
    $admin = User::factory()->create(['rol' => 'administrador']);
    $this->actingAs($titular)->post('/privacidad/solicitudes', ['tipo' => 'rectificacion', 'detalle' => 'Solicito rectificar el distrito de mi perfil.'])->assertRedirect('/privacidad/mis-datos');
    $this->get('/privacidad/mis-datos')->assertInertia(fn (Assert $p) => $p->has('solicitudes', 1)->where('solicitudes.0.estado', 'recibida'));
    $id = SolicitudDerecho::firstOrFail()->id;
    $this->actingAs($otro)->get('/privacidad/mis-datos')->assertInertia(fn (Assert $p) => $p->has('solicitudes', 0));
    $this->patch('/administracion/privacidad/'.$id, ['estado' => 'respondida', 'respuesta' => 'Intento no autorizado.'])->assertForbidden();
    $this->actingAs($admin)->patch('/administracion/privacidad/'.$id, ['estado' => 'respondida', 'respuesta' => 'Se verificó tu solicitud y se rectificó el distrito solicitado.'])->assertRedirect();
    $this->actingAs($titular)->get('/privacidad/mis-datos')->assertInertia(fn (Assert $p) => $p->where('solicitudes.0.estado', 'respondida')->where('solicitudes.0.respuesta', 'Se verificó tu solicitud y se rectificó el distrito solicitado.'));
});

test('una cuenta anterior debe decidir sin perder acceso a sus derechos o perfil', function () {
    $usuario = User::factory()->create(['privacidad_aceptada_en' => null]);
    $this->actingAs($usuario)->get('/mis-archivos')->assertRedirect('/privacidad/mis-datos');
    $this->get('/privacidad/mis-datos')->assertOk()->assertInertia(fn (Assert $p) => $p->where('vigente', false));
    $this->get('/settings/profile')->assertOk();
    $this->post('/privacidad/aceptacion', ['terms' => true, 'privacy_consent' => true])->assertRedirect('/privacidad/mis-datos');
    $this->get('/privacidad/mis-datos')->assertInertia(fn (Assert $p) => $p->where('vigente', true)->has('historial', 1)->where('historial.0.accion', 'otorgado'));
    $this->get('/mis-archivos')->assertOk();
    $this->post('/privacidad/revocacion')->assertRedirect('/privacidad/mis-datos');
    $this->get('/mis-archivos')->assertRedirect('/privacidad/mis-datos');
    $this->get('/privacidad/mis-datos')->assertOk()->assertInertia(fn (Assert $p) => $p->where('vigente', false)->has('historial', 2));
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

test('eliminar la cuenta retira textos privados conservando el estado técnico del caso', function () {
    $titular = User::factory()->create();
    $admin = User::factory()->create(['rol' => 'administrador']);
    $this->actingAs($titular)->post(route('ayuda.solicitudes.store'), ['tema' => 'app', 'asunto' => 'Consulta ficticia privada', 'cuerpo' => 'Documento ficticio ABC123 privado.', 'identificador_envio' => (string) Str::uuid(), 'documentos' => [], 'consentimiento' => false])->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->patch(route('atencion.estado', $caso), ['accion' => 'cancelar', 'revision' => $caso->revision, 'motivo' => 'Documento ficticio ABC123 privado.'])->assertRedirect();
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
    $this->actingAs($admin)->get(route('administracion.casos.show', $caso))->assertOk()->assertInertia(fn (Assert $p) => $p->where('caso.estado', 'cerrado')->where('caso.asunto', 'Cuenta eliminada')->where('caso.sla.resolucion.estado', 'cancelado'));
    expect($this->get(route('administracion.casos.show', $caso))->getContent())->not->toContain('ABC123');
});

test('la verificación operativa falla si faltan responsable y condiciones de tratamiento', function () {
    $this->artisan('privacidad:verificar', ['--operacion' => true])->assertFailed();
});

test('la ventana de respaldo rechaza nuevas peticiones sin bloquear la salud básica', function () {
    $ruta = tempnam(sys_get_temp_dir(), 'qa-respaldo-');
    file_put_contents($ruta.'.writer', '');
    $lock = fopen($ruta, 'r+');
    config(['operacion.lock_path' => $ruta]);
    try {
        flock($lock, LOCK_EX);
        $this->get('/privacidad')->assertStatus(503)->assertHeader('Retry-After', '30');
        $this->get('/up')->assertOk();
        flock($lock, LOCK_UN);
        $this->get('/privacidad')->assertOk();
    } finally {
        fclose($lock);
        unlink($ruta);
        unlink($ruta.'.writer');
    }
});
