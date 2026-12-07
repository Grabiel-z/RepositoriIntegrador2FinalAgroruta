<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('password.confirm'));

    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/confirm-password'),
    );
});

test('password confirmation requires authentication', function () {
    $response = $this->get(route('password.confirm'));

    $response->assertRedirect(route('login'));
});

test('la contraseña correcta confirma la identidad para acciones sensibles', function () {
    $user = User::factory()->create(['password' => 'password']);

    // El usuario confirma su clave y Fortify guarda la confirmación en la sesión.
    $this->actingAs($user)->get(route('password.confirmation'))
        ->assertOk()->assertJsonPath('confirmed', false);
    $this->post(route('password.confirm.store'), [
        'password' => 'password',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect(session()->has('auth.password_confirmed_at'))->toBeTrue();
    $this->get(route('password.confirmation'))
        ->assertOk()->assertJsonPath('confirmed', true);
});

test('una contraseña incorrecta no confirma la identidad', function () {
    $user = User::factory()->create(['password' => 'password']);

    $this->actingAs($user)->post(route('password.confirm.store'), [
        'password' => 'equivocada',
    ])->assertSessionHasErrors('password');
    expect(session()->has('auth.password_confirmed_at'))->toBeFalse();
});
