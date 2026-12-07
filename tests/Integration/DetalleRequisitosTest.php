<?php

use App\Models\RequisitoRoadmap;
use App\Models\User;
use App\Services\Privacidad\AvisoPrivacidad;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Cada agricultor debe poder abrir los requisitos creados para su propio predio.
test('el dueño puede ver el detalle de todos sus requisitos de ejemplo', function () {
    $this->seed(DatabaseSeeder::class);
    User::all()->each(fn (User $u) => app(AvisoPrivacidad::class)->registrar($u, true));

    $requisitos = RequisitoRoadmap::with('predio.user')->get();

    expect($requisitos->count())->toBe(10);

    foreach ($requisitos as $req) {
        $owner = $req->predio->user;
        $response = $this->actingAs($owner)->get(route('requisitos.show', $req->id));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('requisitos/show')
            ->has('requisito')
            ->has('predio')
            ->has('documentos')
            ->where('requisito.id', $req->id)
        );
    }
});

test('el detalle de cosecha se muestra al dueño y se oculta a otra cuenta', function () {
    $this->seed(DatabaseSeeder::class);
    User::all()->each(fn (User $u) => app(AvisoPrivacidad::class)->registrar($u, true));

    $req8 = RequisitoRoadmap::with('predio.user')->where('codigo_tramite', 'COSECHA-PTE')->whereHas('predio', fn ($q) => $q->where('nombre_unidad', 'Finca El Valle - Parcela San Isidro'))->firstOrFail();
    $owner = $req8->predio->user;

    // El dueño puede abrir el detalle del requisito bloqueado.
    $response = $this->actingAs($owner)->get(route('requisitos.show', $req8->id));
    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('requisitos/show')
        ->where('requisito.id', $req8->id)
        ->where('requisito.codigo_tramite', 'COSECHA-PTE')
        ->where('requisito.estado', 'bloqueado')
    );

    // Otra cuenta no puede consultar un requisito ajeno por su URL.
    $otherUser = User::where('id', '!=', $owner->id)->firstOrFail();
    $this->actingAs($otherUser)
        ->get(route('requisitos.show', $req8->id))
        ->assertForbidden();
});
