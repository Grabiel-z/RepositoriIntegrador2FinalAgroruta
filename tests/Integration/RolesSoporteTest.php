<?php

use App\Enums\RolUsuario;
use App\Models\DocumentoRequisito;
use App\Models\Predio;
use App\Models\RegistroAuditoria;
use App\Models\RequisitoRoadmap;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Notifications\AvisoSoporte;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array<string,mixed> */
function solicitudDatos(array $extra = []): array
{
    return [...['tema' => 'app', 'asunto' => 'Necesito orientación', 'cuerpo' => 'No sé cómo organizar mis documentos.', 'identificador_envio' => (string) Str::uuid(), 'documentos' => [], 'consentimiento' => false], ...$extra];
}
function usuarioRol(string $rol): User
{
    return User::factory()->create(['rol' => $rol, 'password' => 'password']);
}
function documentoSoporte(User $user): DocumentoRequisito
{
    $predio = Predio::create(['user_id' => $user->id, 'nombre_unidad' => 'Parcela privada', 'cultivo' => 'Mango', 'variedad' => 'Edward', 'hectareas' => 2, 'departamento' => 'Piura', 'provincia' => 'Piura', 'distrito' => 'Chulucanas', 'mercado_destino' => 'USA', 'perfil_comprador' => 'Importador comercial estadounidense']);
    $requisito = RequisitoRoadmap::create(['predio_id' => $predio->id, 'codigo_tramite' => 'SNS-024', 'nombre' => 'Requisito privado', 'categoria' => 'legal', 'estado' => 'en_proceso', 'costo_calculado' => 0]);
    Storage::disk('local')->put('qa/documento.pdf', '%PDF-1.4 prueba');

    return DocumentoRequisito::create(['user_id' => $user->id, 'requisito_roadmap_id' => $requisito->id, 'nombre_original' => 'documento.pdf', 'ruta_archivo' => 'qa/documento.pdf', 'mime_type' => 'application/pdf', 'tamano_bytes' => 20]);
}

test('el panel muestra una espera positiva para casos antiguos', function () {
    $this->freezeTime();
    $asesor = usuarioRol('asesor');
    SolicitudSoporte::create([
        'codigo' => 'AY-ESPERA', 'solicitante_id' => usuarioRol('agricultor')->id,
        'asesor_id' => $asesor->id, 'tema' => 'app', 'asunto' => 'Espera de atención',
        'ultima_actividad_en' => now()->subDay(), 'identificador_envio' => (string) Str::uuid(),
    ]);
    $this->actingAs(usuarioRol('administrador'))->get(route('administracion.index'))
        ->assertOk()->assertInertia(fn (Assert $p) => $p->where('carga_asesores.0.espera_promedio_horas', 24));
});
test('el registro publico nunca concede roles ni estados enviados', function () {
    $this->post(route('register.store'), ['name' => 'Agricultor', 'email' => 'registro@qa.test', 'password' => 'password', 'password_confirmation' => 'password', 'terms' => true, 'privacy_consent' => true, 'rol' => 'administrador', 'estado_cuenta' => 'suspendido'])->assertRedirect();
    $user = User::where('email', 'registro@qa.test')->firstOrFail();
    expect($user->rol)->toBe(RolUsuario::Agricultor)->and($user->estado_cuenta)->toBe('activo');
});
test('los paneles y el expediente rechazan otros roles', function (string $rol, string $ruta, bool $permitido) {
    $response = $this->actingAs(usuarioRol($rol))->get(route($ruta));
    if ($permitido) {
        $response->assertOk();
    } else {
        $response->assertForbidden();
    }
})->with([
    ['agricultor', 'administracion.index', false], ['asesor', 'administracion.index', false], ['administrador', 'administracion.index', true],
    ['agricultor', 'soporte.index', false], ['asesor', 'soporte.index', true], ['administrador', 'soporte.index', false],
    ['asesor', 'predio.create', false], ['administrador', 'predio.create', false], ['agricultor', 'predio.create', true],
]);
test('entrada conserva dashboard del agricultor y dirige personal', function () {
    $this->actingAs(usuarioRol('agricultor'))->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('dashboard'));
    $this->actingAs(usuarioRol('asesor'))->get(route('dashboard'))->assertRedirect(route('soporte.index'));
    $this->actingAs(usuarioRol('administrador'))->get(route('dashboard'))->assertRedirect(route('administracion.index'));
});
test('administracion muestra prioridades, tendencia y trazabilidad filtrable', function () {
    $admin = usuarioRol('administrador');
    $farmer = usuarioRol('agricultor');
    $asesor = usuarioRol('asesor');
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos())->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $caso->forceFill(['ultima_actividad_en' => now()->subDays(5)])->saveQuietly();
    $this->post(route('ayuda.solicitudes.store'), solicitudDatos())->assertRedirect();
    $casoAsignado = SolicitudSoporte::latest('id')->firstOrFail();
    $casoAsignado->update(['asesor_id' => $asesor->id]);
    RegistroAuditoria::registrar($admin, 'Solicitud revisada para control', $caso, ['motivo' => 'Seguimiento semanal']);
    $this->actingAs($admin)->get(route('administracion.casos.show', $casoAsignado))->assertOk();

    $this->get(route('administracion.index'))
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('gestion/inicio')
            ->where('alertas.sin_asignar', 1)
            ->where('alertas.sin_actividad.id', $caso->id)
            ->has('tendencia', 6)
            ->has('carga_asesores', 1)
            ->where('carga_asesores.0.id', $asesor->id)
            ->where('carga_asesores.0.casos_abiertos', 1)
            ->has('embudo_documental')
            ->has('usuarios.fuentes_vigentes')
            ->etc());

    $this->get(route('administracion.casos.index', ['asignacion' => 'sin_asignar']))
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('soporte/index')
            ->where('casos.data.0.id', $caso->id)
            ->where('filtros.asignacion', 'sin_asignar')
            ->etc());

    $this->get(route('administracion.casos.index', ['sin_leer' => 1, 'asignacion' => 'todas']))
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('soporte/index')
            ->where('casos.data.0.id', $caso->id)
            ->where('filtros.sin_leer', '1')
            ->etc());

    $this->get(route('administracion.casos.show', $caso))
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('soporte/show')
            ->where('caso.id', $caso->id)
            ->etc());

    $this->get(route('administracion.actividad', ['tipo' => 'solicitudes']))
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('administracion/actividad')
            ->where('resumen.solicitudes', 3)
            ->has('registros.data', 3)
            ->where('registros.data.0.accion', 'Solicitud revisada para control')
            ->etc());
});
test('administracion resume actividad de cuentas y el agricultor recibe indicadores por predio', function () {
    $admin = usuarioRol('administrador');
    $activo = usuarioRol('agricultor');
    $inactivo = usuarioRol('agricultor');
    $inactivo->forceFill(['created_at' => now()->subDays(31), 'updated_at' => now()->subDays(31)])->saveQuietly();
    $this->actingAs($activo)->post(route('ayuda.solicitudes.store'), solicitudDatos())->assertRedirect();

    $this->actingAs($admin)->get(route('administracion.usuarios.index', ['actividad' => 'reciente']))
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('administracion/usuarios')
            ->where('filtros.actividad', 'reciente')
            ->where('usuarios.data.0.id', $activo->id)
            ->has('usuarios.data.0.ultima_solicitud_en')
            ->etc());

    $this->get(route('administracion.usuarios.index', ['actividad' => 'inactiva_30']))
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('administracion/usuarios')
            ->where('filtros.actividad', 'inactiva_30')
            ->where('usuarios.data.0.id', $inactivo->id)
            ->where('resumen.inactivas_30', 1)
            ->etc());

    $this->actingAs($activo)->post(route('predio.store'), [
        'nombre_unidad' => 'Predio con avance',
        'cultivo' => 'Mango',
        'variedad' => 'Edward',
        'hectareas' => 2,
        'distrito' => 'Chulucanas',
        'pais_destino_codigo' => 'US',
        'perfil_comprador_codigo' => 'US_IMPORTER',
    ])->assertRedirect();
    $predio = $activo->predios()->where('nombre_unidad', 'Predio con avance')->firstOrFail();

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('dashboard')
            ->where('resumen_documental.id', $predio->id)
            ->has('resumen_documental.tipos_documentales_requeridos')
            ->has('resumen_documental.documentos_organizados')
            ->has('resumen_documental.pasos_documentales_organizados')
            ->has('indicadores_predios', 1)
            ->where('indicadores_predios.0.id', $predio->id)
            ->etc());
});
test('agricultor sin predio crea un caso privado y repetir no duplica', function () {
    $user = usuarioRol('agricultor');
    $datos = solicitudDatos();
    $this->actingAs($user)->post(route('ayuda.solicitudes.store'), $datos)->assertRedirect();
    $this->post(route('ayuda.solicitudes.store'), $datos)->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    expect(SolicitudSoporte::count())->toBe(1)->and($caso->mensajes()->count())->toBe(1);
    $this->actingAs(usuarioRol('agricultor'))->get(route('ayuda.solicitudes.show', $caso))->assertNotFound();
    $this->actingAs(usuarioRol('asesor'))->get(route('soporte.casos.show', $caso))->assertNotFound();
});
test('contexto y documentos de otro agricultor no pueden compartirse', function () {
    Storage::fake('local');
    $dueno = usuarioRol('agricultor');
    $doc = documentoSoporte($dueno);
    $intruso = usuarioRol('agricultor');
    $this->actingAs($intruso)->post(route('ayuda.solicitudes.store'), solicitudDatos(['requisito_roadmap_id' => $doc->requisito_roadmap_id]))->assertNotFound();
    $this->post(route('ayuda.solicitudes.store'), solicitudDatos(['documentos' => ['requisito:'.$doc->id], 'consentimiento' => true]))->assertNotFound();
    expect(SolicitudSoporte::count())->toBe(0);
});
test('solo asesor asignado descarga y la revocacion corta una pestaña antigua', function () {
    Storage::fake('local');
    $farmer = usuarioRol('agricultor');
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $otro = usuarioRol('asesor');
    $doc = documentoSoporte($farmer);
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos(['documentos' => ['requisito:'.$doc->id], 'consentimiento' => true]))->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), ['asesor_id' => $asesor->id, 'revision' => $caso->revision, 'motivo' => 'Asignación inicial'])->assertRedirect();
    $caso->refresh();
    $this->actingAs($farmer)->post(route('atencion.compartir', $caso), ['documento' => 'requisito:'.$doc->id, 'consentimiento' => true, 'revision' => $caso->revision])->assertRedirect();
    $caso->refresh();
    $grant = $caso->documentos()->whereNull('revocado_en')->firstOrFail();
    $url = route('soporte.documentos.download', [$caso, $grant]);
    $this->actingAs($asesor)->get($url)->assertDownload('documento.pdf');
    $this->actingAs($otro)->get($url)->assertNotFound();
    $this->actingAs($admin)->get($url)->assertForbidden();
    $this->actingAs($farmer)->delete(route('atencion.revocar', [$caso, $grant]), ['revision' => $caso->revision])->assertRedirect();
    $this->actingAs($asesor)->get($url)->assertNotFound();
    expect($doc->fresh()->ruta_archivo)->toBe('qa/documento.pdf');
});
test('revocar la autorización general también retira archivos compartidos', function () {
    Storage::fake('local');
    $farmer = usuarioRol('agricultor');
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $otro = usuarioRol('asesor');
    $doc = documentoSoporte($farmer);
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos(['documentos' => ['requisito:'.$doc->id], 'consentimiento' => true]))->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), ['asesor_id' => $asesor->id, 'revision' => $caso->revision, 'motivo' => 'Asignación inicial'])->assertRedirect();
    $caso->refresh();
    $this->actingAs($farmer)->post(route('atencion.compartir', $caso), ['documento' => 'requisito:'.$doc->id, 'consentimiento' => true, 'revision' => $caso->revision])->assertRedirect();
    $caso->refresh();
    $grant = $caso->documentos()->whereNull('revocado_en')->firstOrFail();
    $url = route('soporte.documentos.download', [$caso, $grant]);
    $this->actingAs($asesor)->get($url)->assertDownload('documento.pdf');
    $this->actingAs($otro)->get($url)->assertNotFound();
    $this->actingAs($admin)->get($url)->assertForbidden();
    $this->actingAs($farmer)->post('/privacidad/revocacion')->assertRedirect('/privacidad/mis-datos');
    $this->actingAs($asesor)->get($url)->assertNotFound();
    expect($doc->fresh()->ruta_archivo)->toBe('qa/documento.pdf');
});
test('una asignacion inicial conserva permisos del agricultor y reasignar los revoca', function () {
    Storage::fake('local');
    $farmer = usuarioRol('agricultor');
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $nuevo = usuarioRol('asesor');
    $doc = documentoSoporte($farmer);
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos(['documentos' => ['requisito:'.$doc->id], 'consentimiento' => true]))->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), ['asesor_id' => $asesor->id, 'revision' => $caso->revision, 'motivo' => 'Primera asignación'])->assertRedirect();
    expect($caso->documentos()->whereNull('revocado_en')->count())->toBe(1);
    $caso->refresh();
    $this->patch(route('administracion.casos.asignar', $caso), ['asesor_id' => $nuevo->id, 'revision' => $caso->revision, 'motivo' => 'Cambio de responsable'])->assertRedirect();
    expect($caso->documentos()->whereNull('revocado_en')->count())->toBe(0);
    $this->actingAs($asesor)->get(route('soporte.casos.show', $caso))->assertNotFound();
});
test('solucion reapertura y cierre no cambian estados oficiales ni restauran permisos', function () {
    Storage::fake('local');
    $farmer = usuarioRol('agricultor');
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $doc = documentoSoporte($farmer);
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos(['requisito_roadmap_id' => $doc->requisito_roadmap_id, 'documentos' => ['requisito:'.$doc->id], 'consentimiento' => true]))->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), ['asesor_id' => $asesor->id, 'revision' => $caso->revision, 'motivo' => 'Asignación inicial']);
    $caso->refresh();
    $this->actingAs($asesor)->patch(route('atencion.estado', $caso), ['accion' => 'resuelto', 'revision' => $caso->revision, 'motivo' => 'Organiza la copia legible y consulta la fuente.'])->assertRedirect();
    expect($caso->fresh()->estado)->toBe('resuelto')->and($caso->documentos()->whereNull('revocado_en')->count())->toBe(0)->and(RequisitoRoadmap::findOrFail($doc->requisito_roadmap_id)->estado)->toBe('en_proceso');
    $caso->refresh();
    $this->actingAs($farmer)->patch(route('atencion.estado', $caso), ['accion' => 'reabrir', 'revision' => $caso->revision])->assertRedirect();
    expect($caso->fresh()->estado)->toBe('en_atencion')->and($caso->documentos()->whereNull('revocado_en')->count())->toBe(0);
    $caso->refresh();
    $this->actingAs($asesor)->patch(route('atencion.estado', $caso), ['accion' => 'resuelto', 'revision' => $caso->revision, 'motivo' => 'La consulta fue atendida.'])->assertRedirect();
    $caso->refresh();
    $this->actingAs($farmer)->patch(route('atencion.estado', $caso), ['accion' => 'confirmar', 'revision' => $caso->revision])->assertRedirect();
    expect($caso->fresh()->estado)->toBe('cerrado');
    $this->actingAs($asesor)->post(route('atencion.mensaje', $caso), ['cuerpo' => 'Otro mensaje', 'identificador_envio' => (string) Str::uuid(), 'revision' => $caso->fresh()->revision])->assertNotFound();
});
test('respuesta deduplicada y peticion obsoleta no sobreescriben el caso', function () {
    $farmer = usuarioRol('agricultor');
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos());
    $caso = SolicitudSoporte::firstOrFail();
    $datos = ['cuerpo' => 'Mensaje adicional', 'identificador_envio' => (string) Str::uuid(), 'revision' => $caso->revision];
    $this->post(route('atencion.mensaje', $caso), $datos)->assertRedirect();
    $this->post(route('atencion.mensaje', $caso), $datos)->assertRedirect();
    expect($caso->mensajes()->count())->toBe(2);
    $this->patch(route('atencion.estado', $caso), ['accion' => 'cancelar', 'revision' => 1, 'motivo' => 'Ya no necesito ayuda'])->assertConflict();
    expect($caso->fresh()->estado)->toBe('abierto');
});
test('suspension bloquea sesion abierta y devuelve casos del asesor', function () {
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $farmer = usuarioRol('agricultor');
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos());
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), ['asesor_id' => $asesor->id, 'revision' => 1, 'motivo' => 'Asignación inicial']);
    $this->patch(route('administracion.usuarios.update', $asesor), ['estado_cuenta' => 'suspendido', 'motivo' => 'Cuenta de prueba suspendida', 'current_password' => 'password'])->assertRedirect();
    expect($caso->fresh()->asesor_id)->toBeNull()->and($caso->fresh()->estado)->toBe('abierto');
    $this->actingAs($asesor->fresh())->get(route('soporte.index'))->assertRedirect(route('login'));
    $this->assertGuest();
});
test('ultimo administrador protegido en panel y eliminacion propia', function () {
    $admin = usuarioRol('administrador');
    $this->actingAs($admin)->patch(route('administracion.usuarios.update', $admin), ['estado_cuenta' => 'suspendido', 'motivo' => 'Prueba de protección', 'current_password' => 'password'])->assertSessionHasErrors('cuenta');
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('password');
    expect($admin->fresh()->estado_cuenta)->toBe('activo');
});
test('crear personal e invitacion activa contraseña sin reactivar suspendido', function () {
    Notification::fake();
    $admin = usuarioRol('administrador');
    $this->actingAs($admin)->post(route('administracion.usuarios.store'), ['name' => 'Asesor nuevo', 'email' => 'nuevo@qa.test', 'rol' => 'asesor', 'current_password' => 'password'])->assertRedirect();
    $asesor = User::where('email', 'nuevo@qa.test')->firstOrFail();
    expect($asesor->estado_cuenta)->toBe('pendiente_activacion');
    $this->post(route('logout'))->assertRedirect();
    $token = Password::createToken($asesor);
    $this->post(route('password.update'), ['email' => $asesor->email, 'token' => $token, 'password' => 'password-nueva', 'password_confirmation' => 'password-nueva'])->assertRedirect()->assertSessionHasNoErrors();
    expect($asesor->fresh()->estado_cuenta)->toBe('activo');
    $asesor->forceFill(['estado_cuenta' => 'suspendido'])->save();
    $token = Password::createToken($asesor);
    $this->post(route('password.update'), ['email' => $asesor->email, 'token' => $token, 'password' => 'password-otra', 'password_confirmation' => 'password-otra'])->assertRedirect();
    expect($asesor->fresh()->estado_cuenta)->toBe('suspendido');
});

test('el administrador filtra personal pendiente y reenvía su activación', function () {
    Notification::fake();
    $administrador = usuarioRol('administrador');
    $pendiente = User::factory()->create([
        'name' => 'Asesor pendiente',
        'rol' => 'asesor',
        'estado_cuenta' => 'pendiente_activacion',
    ]);
    usuarioRol('asesor');

    // El filtro administrativo muestra la cuenta que aún no activó su acceso.
    $this->actingAs($administrador)
        ->get(route('administracion.usuarios.index', ['estado' => 'pendiente_activacion']))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('administracion/usuarios')
            ->has('usuarios.data', 1)
            ->where('usuarios.data.0.id', $pendiente->id)
            ->etc());

    // Solo el administrador, confirmando su clave, puede solicitar otro enlace.
    $this->post(route('administracion.usuarios.invitar', $pendiente), [
        'current_password' => 'password',
    ])->assertRedirect()->assertSessionHas('success');
    Notification::assertSentTo($pendiente, ResetPassword::class);
});
test('notificaciones pertenecen solo al destinatario y no muestran expediente', function () {
    $farmer = usuarioRol('agricultor');
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos());
    $aviso = $farmer->notifications()->firstOrFail();
    $this->actingAs(usuarioRol('agricultor'))->patch(route('notificaciones.leer', $aviso->id))->assertNotFound();
    $this->actingAs($farmer)->get(route('notificaciones.index'))->assertOk();
});

test('lectura del caso elimina el indicador sin afectar otras cuentas', function () {
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $farmer = usuarioRol('agricultor');
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos());
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), ['asesor_id' => $asesor->id, 'revision' => 1, 'motivo' => 'Asignación inicial']);
    $this->actingAs($asesor)->get(route('soporte.index'))->assertInertia(fn (Assert $p) => $p->where('mensajes_nuevos', 1));
    $this->get(route('soporte.casos.show', $caso))->assertOk();
    $this->get(route('soporte.index'))->assertInertia(fn (Assert $p) => $p->where('mensajes_nuevos', 0));
    $this->get(route('soporte.casos.index', ['sin_leer' => 1]))->assertInertia(fn (Assert $p) => $p->has('casos.data', 0));
});

test('consentimiento maximo de archivos y suspension no restauran accesos', function () {
    Storage::fake('local');
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $farmer = usuarioRol('agricultor');
    $documento = documentoSoporte($farmer);
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos(['documentos' => ['requisito:'.$documento->id]]))->assertSessionHasErrors('consentimiento');
    $this->post(route('ayuda.solicitudes.store'), solicitudDatos(['documentos' => ['requisito:1', 'requisito:2', 'requisito:3', 'requisito:4'], 'consentimiento' => true]))->assertSessionHasErrors('documentos');
    $this->post(route('ayuda.solicitudes.store'), solicitudDatos(['documentos' => ['requisito:'.$documento->id], 'consentimiento' => true]))->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), ['asesor_id' => $asesor->id, 'revision' => 1, 'motivo' => 'Asignación inicial']);
    $this->patch(route('administracion.usuarios.update', $farmer), ['estado_cuenta' => 'suspendido', 'motivo' => 'Suspensión de prueba', 'current_password' => 'password'])->assertRedirect();
    $this->patch(route('administracion.usuarios.update', $farmer), ['estado_cuenta' => 'activo', 'motivo' => 'Reactivación de prueba', 'current_password' => 'password'])->assertRedirect();
    $vinculo = $caso->documentos()->firstOrFail();
    expect($vinculo->revocado_en)->not->toBeNull();
    $this->actingAs($asesor)->get(route('soporte.documentos.download', [$caso, $vinculo]))->assertNotFound();
});

test('desactivar gestion mantiene agricultor y bloquea paneles nuevos', function () {
    config(['gestion.enabled' => false]);
    $this->actingAs(usuarioRol('agricultor'))->get(route('dashboard'))->assertOk();
    $this->get(route('ayuda.solicitudes.index'))->assertStatus(503);
    $this->actingAs(usuarioRol('administrador'))->get(route('administracion.index'))->assertStatus(503);
});

test('perfil fuera de cobertura muestra limite del MVP sin impedir uso', function () {
    $farmer = usuarioRol('agricultor');
    $this->actingAs($farmer)->post(route('predio.store'), ['cultivo' => 'Palto', 'variedad' => 'Hass', 'hectareas' => 2, 'distrito' => 'Chulucanas', 'pais_destino_codigo' => 'US'])->assertRedirect();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $p) => $p->where('cobertura_mvp', false));
});

test('revertir y reaplicar migraciones nuevas conserva el expediente anterior', function () {
    Storage::fake('local');
    $farmer = usuarioRol('agricultor');
    $documento = documentoSoporte($farmer);
    $idPredio = Predio::firstOrFail()->id;
    $migraciones = array_map(fn ($archivo) => require database_path('migrations/'.$archivo), [
        '2026_10_06_103903_add_roles_and_account_state_to_users_table.php',
        '2026_10_06_103904_create_support_workspace_tables.php',
        '2026_10_06_104445_add_catalog_editor_protection_to_versions.php',
    ]);
    foreach (array_reverse($migraciones) as $migracion) {
        $migracion->down();
    }
    expect(Predio::firstOrFail()->id)->toBe($idPredio)->and(DocumentoRequisito::find($documento->id))->not->toBeNull();
    Storage::disk('local')->assertExists($documento->ruta_archivo);
    foreach ($migraciones as $migracion) {
        $migracion->up();
    }
    expect($farmer->fresh()->rol)->toBe(RolUsuario::Agricultor)->and(DocumentoRequisito::count())->toBe(1);
});

test('orientacion del equipo admite ambos roles sin abrirla al agricultor', function () {
    $this->actingAs(usuarioRol('asesor'))->get(route('orientacion'))->assertOk();
    $this->actingAs(usuarioRol('administrador'))->get(route('orientacion'))->assertOk();
    $this->actingAs(usuarioRol('agricultor'))->get(route('orientacion'))->assertForbidden();
});

test('filtros hasta sin desde son validos y fechas invertidas se rechazan', function () {
    $admin = usuarioRol('administrador');
    $this->actingAs($admin)->get(route('administracion.casos.index', ['hasta' => today()->toDateString()]))->assertOk();
    $this->get(route('administracion.actividad', ['hasta' => today()->toDateString()]))->assertOk();
    $this->get(route('administracion.casos.index', ['desde' => '2026-10-06', 'hasta' => '2026-10-01']))->assertSessionHasErrors('hasta');
});

test('eliminar al asesor retira su nombre del historial visible a otros solicitantes', function () {
    $farmer = usuarioRol('agricultor');
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $asesor->update(['name' => 'NombrePrivadoAsesorQA']);
    $this->actingAs($farmer)->post(route('ayuda.solicitudes.store'), solicitudDatos())->assertRedirect();
    $caso = SolicitudSoporte::firstOrFail();
    $this->actingAs($admin)->patch(route('administracion.casos.asignar', $caso), ['asesor_id' => $asesor->id, 'revision' => $caso->revision, 'motivo' => 'NombrePrivadoAsesorQA atiende esta consulta'])->assertRedirect();
    $this->actingAs($asesor)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
    $this->actingAs($admin)->get(route('administracion.casos.show', $caso))->assertOk();
    expect($this->get(route('administracion.casos.show', $caso))->getContent())->not->toContain('NombrePrivadoAsesorQA');
});

test('solicitudes de soporte aceptan prioridad, usan media por defecto, rechazan valores invalidos y filtran en la bandeja', function () {
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $farmer = usuarioRol('agricultor');

    // Sin enviar prioridad -> valor por defecto "media".
    $this->actingAs($farmer)
        ->post(route('ayuda.solicitudes.store'), solicitudDatos(['asunto' => 'Caso prioridad por defecto']))
        ->assertRedirect();
    $casoMedia = SolicitudSoporte::where('asunto', 'Caso prioridad por defecto')->firstOrFail();
    expect($casoMedia->prioridad)->toBe('media');

    // Prioridad explicita "critica".
    $this->actingAs($farmer)
        ->post(route('ayuda.solicitudes.store'), solicitudDatos(['asunto' => 'Incidente critico en exportacion', 'prioridad' => 'critica']))
        ->assertRedirect();
    $casoCritica = SolicitudSoporte::where('asunto', 'Incidente critico en exportacion')->firstOrFail();
    expect($casoCritica->prioridad)->toBe('critica');

    // Prioridad fuera del catalogo -> error de validacion.
    $this->actingAs($farmer)
        ->post(route('ayuda.solicitudes.store'), solicitudDatos(['asunto' => 'Prioridad invalida', 'prioridad' => 'urgente']))
        ->assertSessionHasErrors('prioridad');

    // Mostrar y filtrar por prioridad en la bandeja del administrador.
    $this->actingAs($admin)
        ->get(route('administracion.casos.index', ['asignacion' => 'todas', 'prioridad' => 'critica']))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('soporte/index')
            ->has('casos.data', 1)
            ->where('casos.data.0.id', $casoCritica->id)
            ->where('casos.data.0.prioridad', 'critica')
            ->where('filtros.prioridad', 'critica')
            ->etc());

    // Filtro invalido rechazado.
    $this->actingAs($admin)
        ->get(route('administracion.casos.index', ['prioridad' => 'invalida']))
        ->assertSessionHasErrors('prioridad');

    // Asignar caso critico al asesor y comprobar vista detalle y bandeja del asesor.
    $this->actingAs($admin)
        ->patch(route('administracion.casos.asignar', $casoCritica), ['asesor_id' => $asesor->id, 'revision' => $casoCritica->revision, 'motivo' => 'Atencion inmediata'])
        ->assertRedirect();

    $this->actingAs($asesor)
        ->get(route('soporte.casos.index', ['prioridad' => 'critica']))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('soporte/index')
            ->has('casos.data', 1)
            ->where('casos.data.0.prioridad', 'critica')
            ->etc());

    $this->actingAs($asesor)
        ->get(route('soporte.casos.show', $casoCritica))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('soporte/show')
            ->where('caso.prioridad', 'critica')
            ->etc());
});

test('aviso de soporte envia canales database y mail en cola database sin exponer contenido privado', function () {
    $admin = usuarioRol('administrador');
    $asesor = usuarioRol('asesor');
    $farmer = usuarioRol('agricultor');

    Notification::fake();

    $this->actingAs($farmer)
        ->post(route('ayuda.solicitudes.store'), solicitudDatos([
            'asunto' => 'Duda con certificado',
            'cuerpo' => 'Contenido confidencial del expediente privado 998877.',
            'prioridad' => 'alta',
        ]))
        ->assertRedirect();

    $caso = SolicitudSoporte::firstOrFail();

    Notification::assertSentTo($farmer, AvisoSoporte::class, function (AvisoSoporte $notificacion, array $channels) use ($farmer, $caso): bool {
        $mail = $notificacion->toMail($farmer);

        return $notificacion instanceof ShouldQueue
            && $channels === ['database', 'mail']
            && $mail->subject === '[AgroRuta] Actualización en solicitud '.$caso->codigo
            && $mail->actionUrl === route('ayuda.solicitudes.show', $caso->id)
            && ! str_contains(implode(' ', $mail->introLines), '998877');
    });

    Notification::assertSentTo($admin, AvisoSoporte::class, function (AvisoSoporte $notificacion, array $channels) use ($admin, $caso): bool {
        $mail = $notificacion->toMail($admin);

        return $channels === ['database', 'mail']
            && $mail->actionUrl === route('administracion.casos.show', $caso->id);
    });
});

test('aviso de soporte guarda notificacion in-app al instante y encola el correo en la conexion database', function () {
    $asesor = usuarioRol('asesor');
    $farmer = usuarioRol('agricultor');
    $caso = SolicitudSoporte::create([
        'codigo' => 'AY-COLA-MAIL',
        'solicitante_id' => $farmer->id,
        'asesor_id' => $asesor->id,
        'tema' => 'app',
        'prioridad' => 'alta',
        'asunto' => 'Prueba de cola SMTP',
        'ultima_actividad_en' => now(),
        'identificador_envio' => (string) Str::uuid(),
    ]);

    config(['queue.default' => 'database']);

    $asesor->notify(new AvisoSoporte($caso->id, $caso->codigo, 'Se te asignó una solicitud.'));

    expect($asesor->notifications()->count())->toBe(1)
        ->and(DB::table('jobs')->count())->toBe(1);

    Queue::fake();
    $asesor->notify(new AvisoSoporte($caso->id, $caso->codigo, 'Tienes una nueva respuesta.'));

    Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job) use ($caso, $asesor): bool {
        return $job->connection === 'database'
            && $job->channels === ['mail']
            && $job->notification instanceof AvisoSoporte
            && $job->notification->solicitudId === $caso->id
            && $job->notification->toMail($asesor)->actionUrl === route('soporte.casos.show', $caso->id);
    });
});
