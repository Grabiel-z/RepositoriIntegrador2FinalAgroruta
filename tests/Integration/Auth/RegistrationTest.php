<?php

use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => true,
        'privacy_consent' => true,
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('el registro rechaza omitir la autorización de tratamiento y los términos', function () {
    $this->post(route('register.store'), [
        'name' => 'Persona ficticia', 'email' => 'privacidad@qa.test',
        'password' => 'password', 'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['terms', 'privacy_consent']);
    $this->assertGuest();
});
