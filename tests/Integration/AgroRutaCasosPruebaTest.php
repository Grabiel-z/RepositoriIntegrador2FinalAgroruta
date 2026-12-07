<?php

use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use Database\Seeders\RoadmapCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RoadmapCatalogSeeder::class);
});

test('CPF-01: Autenticación Dual por DNI (HU-10)', function () {
    // 1. Crear usuario con DNI y contraseña conocida
    $user = User::factory()->create([
        'name' => 'Juan Carlos Mendoza',
        'email' => 'productor@campo.pe',
        'dni' => '45892134',
        'password' => Hash::make('password'),
    ]);

    // 2. Realizar POST al login usando el DNI en el campo 'email' unificado
    $response = $this->post(route('login'), [
        'email' => '45892134',
        'password' => 'password',
    ]);

    // 3. Verificar que el usuario quede autenticado y redirigido a dashboard/roadmap
    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/dashboard');
});

test('CPF-02: Perfilamiento y Generación de Roadmap Dinámico (HU-01)', function () {
    // 1. Autenticar usuario productor
    $user = User::factory()->create([
        'dni' => '45892134',
    ]);
    $this->actingAs($user);

    // 2. Enviar datos agronómicos del predio al endpoint store
    $response = $this->post(route('predio.store'), [
        'nombre_unidad' => 'Fundo Los Algarrobos - Parcela B',
        'cultivo' => 'Mango',
        'variedad' => 'Edward',
        'hectareas' => 3.00,
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'USA (USDA / APHIS)',
        'pais_destino_codigo' => 'US',
        'perfil_comprador_codigo' => 'US_IMPORTER',
    ]);

    // 3. Verificar redirección exitosa al roadmap
    $response->assertRedirect(route('roadmap.index'));

    // 4. Verificar persistencia en tabla predios
    $this->assertDatabaseHas('predios', [
        'user_id' => $user->id,
        'cultivo' => 'Mango',
        'variedad' => 'Edward',
        'hectareas' => 3.00,
        'distrito' => 'Chulucanas',
    ]);

    $predio = Predio::where('user_id', $user->id)->first();
    expect($predio)->not->toBeNull();

    // 5. El perfil piloto vigente genera solo requisitos con fuente confirmada.
    // GLOBALG.A.P. no se agrega: su fuente comercial está pendiente de revisión.
    $codigosGenerados = $predio->requisitos()->pluck('codigo_tramite')->toArray();
    expect($codigosGenerados)->toContain('PREDIO-PERFIL')
        ->toContain('DESTINO-CONSULTA-VIGENTE')
        ->toContain('US-ACIR-EDWARD')
        ->toContain('SNS-024')
        ->toContain('COSECHA-PTE')
        ->not->toContain('GLOBALGAP-IFA');

    $this->assertDatabaseHas('requisitos_roadmap', [
        'predio_id' => $predio->id,
        'codigo_tramite' => 'SNS-024',
        'estado' => 'bloqueado',
    ]);
});

test('CPF-03: Bloqueo Estricto de Cosecha/PTE por CLP Pendiente (HU-04)', function () {
    // 1. Crear usuario y predio con requisito SNS-024 en revisión
    $user = User::factory()->create();
    $predio = Predio::create([
        'user_id' => $user->id,
        'nombre_unidad' => 'Fundo Los Algarrobos - Parcela B',
        'cultivo' => 'Mango',
        'variedad' => 'Kent',
        'hectareas' => 3.00,
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'USA (USDA / APHIS)',
        'perfil_comprador' => 'Importador comercial estadounidense',
    ]);

    RequisitoRoadmap::create([
        'predio_id' => $predio->id,
        'codigo_tramite' => 'SNS-024',
        'nombre' => 'Certificación de Lugar de Producción (CLP)',
        'categoria' => 'legal',
        'estado' => 'en_revision',
        'dependencia_codigo' => null,
        'costo_calculado' => 190.50,
    ]);

    RequisitoRoadmap::create([
        'predio_id' => $predio->id,
        'codigo_tramite' => 'COSECHA-PTE',
        'nombre' => 'Cosecha y Envío a Planta de Tratamiento Empaque (PTE)',
        'categoria' => 'destino',
        'estado' => 'bloqueado',
        'dependencia_codigo' => 'SNS-024',
        'costo_calculado' => 65.00,
    ]);

    // 2. Consultar GET /roadmap como usuario autenticado
    $response = $this->actingAs($user)->get(route('roadmap.index'));

    $response->assertOk();

    // 3. Verificar que la respuesta Inertia contenga la alerta HU-04 y el estado bloqueado en COSECHA-PTE
    $response->assertInertia(fn (Assert $page) => $page
        ->component('roadmap/index')
        ->where('alerta_bloqueo_hu04', true)
        ->has('requisitos', fn (Assert $page) => $page
            ->each(fn (Assert $req) => $req
                ->where('codigo_tramite', fn ($codigo) => in_array($codigo, ['SNS-024', 'COSECHA-PTE']))
                ->etc()
            )
        )
    );

    $pteRequisito = RequisitoRoadmap::where('predio_id', $predio->id)
        ->where('codigo_tramite', 'COSECHA-PTE')
        ->first();

    expect($pteRequisito->estado)->toBe('bloqueado');
});

test('CPF-04: Cálculo Oficial TUPA SNS-024 (HU-08)', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // 1. Probar cálculo de 3.00 ha: Base S/ 115.50 + (3 * 25.00) = S/ 190.50
    $calculo3Ha = RequisitoRoadmap::calcularTupaSns024(3.00);
    expect($calculo3Ha['monto_total'])->toBe(190.50)
        ->and($calculo3Ha['tarifa_base'])->toBe(115.50)
        ->and($calculo3Ha['costo_variable'])->toBe(75.00)
        ->and($calculo3Ha['codigo_tributo'])->toBe('0422');

    // 2. Probar cálculo de 4.00 ha: Base S/ 115.50 + (4 * 25.00) = S/ 215.50
    $calculo4Ha = RequisitoRoadmap::calcularTupaSns024(4.00);
    expect($calculo4Ha['monto_total'])->toBe(215.50)
        ->and($calculo4Ha['tarifa_base'])->toBe(115.50)
        ->and($calculo4Ha['costo_variable'])->toBe(100.00)
        ->and($calculo4Ha['codigo_tributo'])->toBe('0422');

    // 3. Probar vía endpoint HTTP oficial
    $response = $this->postJson(route('requisitos.calcular-tupa'), [
        'hectareas' => 3.00,
    ]);

    $response->assertOk()
        ->assertJson([
            'hectareas' => 3.00,
            'tarifa_base' => 115.50,
            'costo_variable' => 75.00,
            'monto_total' => 190.50,
            'codigo_tributo' => '0422',
        ]);
});

test('CPF-05: Transición de Desbloqueo al Aprobar CLP', function () {
    // 1. Configurar predio con SNS-024 y COSECHA-PTE bloqueado
    $user = User::factory()->create();
    $predio = Predio::create([
        'user_id' => $user->id,
        'nombre_unidad' => 'Fundo Los Algarrobos - Parcela B',
        'cultivo' => 'Mango',
        'variedad' => 'Kent',
        'hectareas' => 3.00,
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'USA (USDA / APHIS)',
        'perfil_comprador' => 'Importador comercial estadounidense',
    ]);

    $sns024 = RequisitoRoadmap::create([
        'predio_id' => $predio->id,
        'codigo_tramite' => 'SNS-024',
        'nombre' => 'Certificación de Lugar de Producción (CLP)',
        'categoria' => 'legal',
        'estado' => 'en_revision',
        'dependencia_codigo' => null,
        'costo_calculado' => 190.50,
    ]);

    $cosechaPte = RequisitoRoadmap::create([
        'predio_id' => $predio->id,
        'codigo_tramite' => 'COSECHA-PTE',
        'nombre' => 'Cosecha y Envío a Planta de Tratamiento Empaque (PTE)',
        'categoria' => 'destino',
        'estado' => 'bloqueado',
        'dependencia_codigo' => 'SNS-024',
        'costo_calculado' => 65.00,
    ]);

    // 2. Simular aprobación de SENASA: dictamen pasa a completado
    $sns024->update(['estado' => 'completado']);

    // 3. Evaluar el estado del roadmap solicitando la ruta
    $response = $this->actingAs($user)->get(route('roadmap.index'));

    $response->assertOk();

    // 4. Verificar que COSECHA-PTE haya salido de estado bloqueado
    $cosechaPte->refresh();
    expect($cosechaPte->estado)->not->toBe('bloqueado')
        ->and($cosechaPte->estado)->toBe('en_proceso');

    // 5. Verificar que la alerta crítica HU-04 ya no esté activa
    $response->assertInertia(fn (Assert $page) => $page
        ->component('roadmap/index')
        ->where('alerta_bloqueo_hu04', false)
    );
});

test('CPNF-02: Seguridad y Protección contra IDOR (Acceso cruzado entre predios)', function () {
    // 1. Crear Usuario A con Predio A y requisito
    $usuarioA = User::factory()->create(['name' => 'Usuario A']);
    $predioA = Predio::create([
        'user_id' => $usuarioA->id,
        'nombre_unidad' => 'Fundo Parcela A',
        'cultivo' => 'Mango',
        'variedad' => 'Kent',
        'hectareas' => 3.00,
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'USA',
        'perfil_comprador' => 'Exportador',
    ]);

    $requisitoA = RequisitoRoadmap::create([
        'predio_id' => $predioA->id,
        'codigo_tramite' => 'SNS-024',
        'nombre' => 'CLP Predio A Privado',
        'categoria' => 'legal',
        'estado' => 'en_revision',
        'costo_calculado' => 190.50,
    ]);

    // 2. Crear Usuario B con su propio predio
    $usuarioB = User::factory()->create(['name' => 'Usuario B']);
    Predio::create([
        'user_id' => $usuarioB->id,
        'nombre_unidad' => 'Fundo Parcela B',
        'cultivo' => 'Uva',
        'variedad' => 'Red Globe',
        'hectareas' => 5.00,
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'Europa',
        'perfil_comprador' => 'Exportador',
    ]);

    // 3. Usuario B intenta acceder al requisito confidencial del Predio A
    $response = $this->actingAs($usuarioB)->get(route('requisitos.show', $requisitoA->id));

    // 4. Verificar que se bloquee el acceso con HTTP 403 Forbidden
    $response->assertForbidden();
});
