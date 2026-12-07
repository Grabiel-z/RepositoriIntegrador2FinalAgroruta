<?php

use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use Database\Seeders\RoadmapCatalogSeeder;

beforeEach(function (): void {
    $this->seed(RoadmapCatalogSeeder::class);
});

test('guest is redirected from roadmap to login', function () {
    $response = $this->get('/roadmap');

    $response->assertRedirect('/login');
});

test('authenticated user can view predio profiling form', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/predio/crear');

    $response->assertOk();
});

test('user can save predio profiling and dynamic roadmap stages are generated', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/predio', [
        'nombre_unidad' => 'Fundo Los Algarrobos - Parcela B',
        'cultivo' => 'Mango',
        'variedad' => 'Edward',
        'hectareas' => 3.00,
        'departamento' => 'Piura',
        'provincia' => 'Morropón',
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)',
        'pais_destino_codigo' => 'US',
        'perfil_comprador' => 'Importador comercial estadounidense',
        'perfil_comprador_codigo' => 'US_IMPORTER',
    ]);

    $response->assertRedirect('/roadmap');

    $this->assertDatabaseHas('predios', [
        'user_id' => $user->id,
        'nombre_unidad' => 'Fundo Los Algarrobos - Parcela B',
        'cultivo' => 'Mango',
        'variedad' => 'Edward',
    ]);

    $predio = Predio::where('user_id', $user->id)->first();
    expect($predio)->not->toBeNull();
    expect($predio->requisitos()->count())->toBe(5);

    // Verify critical blocking dependency on stage 4
    $cosechaPte = $predio->requisitos()->where('codigo_tramite', 'COSECHA-PTE')->first();
    expect($cosechaPte->estado)->toBe('bloqueado');
    expect($cosechaPte->dependencia_codigo)->toBe('SNS-024');

    // La fuente vigente no publica un importe verificable: no se inventa un costo.
    $clp = $predio->requisitos()->where('codigo_tramite', 'SNS-024')->first();
    expect((float) $clp->costo_calculado)->toBe(0.0);
});

test('authenticated user can view roadmap index', function () {
    $user = User::where('email', 'productor@campo.pe')->first() ?? User::factory()->create();

    $response = $this->actingAs($user)->get('/roadmap');

    $response->assertOk();
});

test('authenticated user can view requirement detail and TUPA calculator', function () {
    $user = User::factory()->create();
    $predio = Predio::create([
        'user_id' => $user->id,
        'nombre_unidad' => 'Fundo Demo',
        'cultivo' => 'Mango',
        'variedad' => 'Kent',
        'hectareas' => 3.0,
        'departamento' => 'Piura',
        'provincia' => 'Morropón',
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'USA',
        'perfil_comprador' => 'GLOBALGAP',
    ]);
    $requisito = RequisitoRoadmap::create([
        'predio_id' => $predio->id,
        'codigo_tramite' => 'SNS-024',
        'nombre' => 'Certificación CLP',
        'categoria' => 'legal',
        'estado' => 'en_revision',
        'costo_calculado' => 190.50,
    ]);

    $response = $this->actingAs($user)->get("/requisitos/{$requisito->id}");
    $response->assertOk();
});

test('farmer can login using their DNI', function () {
    $user = User::factory()->create([
        'dni' => '72635412',
        'password' => bcrypt('secret123'),
    ]);

    $response = $this->post('/login', [
        'email' => '72635412', // Login using DNI in username field
        'password' => 'secret123',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
});
