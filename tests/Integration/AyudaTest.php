<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login from help', function () {
    $this->get(route('ayuda'))->assertRedirect(route('login'));
});

test('authenticated users can visit the help center', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('ayuda'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('ayuda'));
});

test('el agricultor sin predio puede abrir el formulario de solicitud de ayuda', function () {
    // Pedir orientación general no exige haber registrado un predio.
    $this->actingAs(User::factory()->create())
        ->get(route('ayuda.solicitudes.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('soporte/crear')
            ->has('archivos', 0)
            ->where('contexto', null));
});
