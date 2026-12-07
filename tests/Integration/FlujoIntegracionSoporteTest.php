<?php

use App\Enums\RolUsuario;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Estas son pruebas de integración: hacen peticiones HTTP con tres roles y
// comprueban la respuesta que recibiría cada usuario. La base es SQLite en memoria.

/** @return array{agricultor: User, asesor: User, administrador: User} */
function equipoPruebaSoporte(): array
{
    return [
        'agricultor' => User::factory()->create(['name' => 'Agricultor de prueba', 'rol' => RolUsuario::Agricultor]),
        'asesor' => User::factory()->create(['name' => 'Soporte de prueba', 'rol' => RolUsuario::Asesor]),
        'administrador' => User::factory()->create(['name' => 'Administrador de prueba', 'rol' => RolUsuario::Administrador]),
    ];
}

function solicitarAyudaDePrueba(TestCase $prueba, User $agricultor, string $asunto, string $mensaje): int
{
    $respuesta = $prueba->actingAs($agricultor)->post(route('ayuda.solicitudes.store'), [
        'tema' => 'app',
        'asunto' => $asunto,
        'cuerpo' => $mensaje,
        'identificador_envio' => (string) Str::uuid(),
        'documentos' => [],
        'consentimiento' => false,
    ]);

    $respuesta->assertRedirect();

    return (int) basename(parse_url($respuesta->headers->get('Location'), PHP_URL_PATH));
}

test('el agricultor pide ayuda, el administrador asigna y soporte atiende hasta el cierre', function () {
    // Caso feliz completo: solicitud -> asignación -> respuesta -> solución -> cierre.
    ['agricultor' => $agricultor, 'asesor' => $asesor, 'administrador' => $administrador] = equipoPruebaSoporte();
    $casoId = solicitarAyudaDePrueba($this, $agricultor, 'No encuentro mis requisitos', 'Necesito ayuda para revisar los requisitos de mi cultivo.');

    $this->actingAs($administrador)
        ->get(route('administracion.casos.show', $casoId))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina->component('soporte/show')
            ->where('caso.estado', 'abierto')
            ->where('caso.asesor', null)
            ->where('caso.mensajes.0.cuerpo', 'Necesito ayuda para revisar los requisitos de mi cultivo.')
            ->etc());

    // Solo después de la asignación el asesor puede ver y atender el caso.
    $this->patch(route('administracion.casos.asignar', $casoId), [
        'asesor_id' => $asesor->id,
        'revision' => 1,
        'motivo' => 'Atender consulta de prueba',
    ])->assertRedirect();

    $this->actingAs($asesor)
        ->get(route('soporte.casos.show', $casoId))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina->component('soporte/show')
            ->where('caso.estado', 'en_atencion')
            ->where('caso.asesor', 'Soporte de prueba')
            ->where('caso.puede_responder', true)
            ->etc());

    $this->post(route('atencion.mensaje', $casoId), [
        'cuerpo' => 'Revisa la sección de requisitos en tu panel. Te acompaño con el siguiente paso.',
        'identificador_envio' => (string) Str::uuid(),
        'revision' => 2,
    ])->assertRedirect();

    $this->patch(route('atencion.estado', $casoId), [
        'accion' => 'resuelto',
        'revision' => 3,
        'motivo' => 'Se explicó dónde consultar los requisitos y cómo continuar.',
    ])->assertRedirect();

    $this->actingAs($agricultor)
        ->get(route('ayuda.solicitudes.show', $casoId))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina->component('soporte/show')
            ->where('caso.estado', 'resuelto')
            ->has('caso.mensajes', 3)
            ->where('caso.mensajes.1.cuerpo', 'Revisa la sección de requisitos en tu panel. Te acompaño con el siguiente paso.')
            ->etc());

    $this->patch(route('atencion.estado', $casoId), [
        'accion' => 'confirmar',
        'revision' => 4,
    ])->assertRedirect();

    // La pantalla del agricultor confirma que el caso terminó cerrado.
    $this->get(route('ayuda.solicitudes.show', $casoId))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina->component('soporte/show')
            ->where('caso.estado', 'cerrado')
            ->where('caso.puede_responder', false)
            ->etc());
});

test('el agricultor pide ayuda y el caso sin asignar permanece sin atender', function () {
    // Caso pendiente: sigue visible para agricultor y administrador, pero no para un asesor sin asignación.
    ['agricultor' => $agricultor, 'asesor' => $asesor, 'administrador' => $administrador] = equipoPruebaSoporte();
    $casoId = solicitarAyudaDePrueba($this, $agricultor, 'Consulta pendiente de soporte', 'Necesito ayuda para entender el estado de mi solicitud.');

    $this->actingAs($administrador)
        ->get(route('administracion.casos.show', $casoId))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina->component('soporte/show')
            ->where('caso.estado', 'abierto')
            ->where('caso.asesor', null)
            ->has('caso.mensajes', 1)
            ->etc());

    $this->get(route('administracion.casos.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina->component('soporte/index')
            ->where('casos.data.0.id', $casoId)
            ->where('casos.data.0.estado', 'abierto')
            ->etc());

    $this->actingAs($asesor)
        ->get(route('soporte.casos.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina->component('soporte/index')
            ->has('casos.data', 0)
            ->etc());

    $this
        ->get(route('soporte.casos.show', $casoId))
        ->assertNotFound();

    $this->post(route('atencion.mensaje', $casoId), [
        'cuerpo' => 'Intento de respuesta sin asignación',
        'identificador_envio' => (string) Str::uuid(),
        'revision' => 1,
    ])->assertNotFound();

    // El agricultor conserva su solicitud abierta con el mensaje original.
    $this->actingAs($agricultor)
        ->get(route('ayuda.solicitudes.show', $casoId))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina->component('soporte/show')
            ->where('caso.estado', 'abierto')
            ->where('caso.asesor', null)
            ->has('caso.mensajes', 1)
            ->where('caso.mensajes.0.cuerpo', 'Necesito ayuda para entender el estado de mi solicitud.')
            ->etc());
});
