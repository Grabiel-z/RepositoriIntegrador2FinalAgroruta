<?php

// Comprueba que la portada pública responde sin iniciar sesión.
test('la portada pública está disponible', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});
