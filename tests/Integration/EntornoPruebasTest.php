<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

test('las pruebas escriben solo en SQLite en memoria aunque Docker configure MySQL', function () {
    $user = User::factory()->create();

    expect(app()->environment())->toBe('testing')
        ->and(DB::connection()->getDriverName())->toBe('sqlite')
        ->and(DB::connection()->getDatabaseName())->toBe(':memory:');
    $this->assertModelExists($user);
});

test('el acceso rechaza solicitudes sin protección CSRF fuera del entorno de pruebas', function () {
    $this->app['env'] = 'local';

    $this->post(route('login.store'), [
        'email' => 'prueba1@agroruta.test',
        'password' => 'password',
    ])->assertStatus(419);

    $this->assertGuest();
});
