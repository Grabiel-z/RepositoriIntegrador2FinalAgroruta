<?php

use App\Models\DocumentoRequisito;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Notifications\AvisoSoporte;
use App\Services\Monitoreo\Observabilidad;
use App\Services\Monitoreo\RegistroTelemetria;
use App\Services\Soporte\AtencionSoporte;
use Database\Seeders\RoadmapCatalogSeeder;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;

beforeEach(function () {
    $this->monitorPath = sys_get_temp_dir().'/monitoreo-integracion-'.Str::uuid();
    config(['monitoring.enabled' => true, 'monitoring.path' => $this->monitorPath]);
    app()->forgetInstance(RegistroTelemetria::class);
    app()->forgetInstance(Observabilidad::class);
});
afterEach(function () {
    File::deleteDirectory($this->monitorPath);
});

test('registra ruta normalizada y errores sin contraseñas, parámetros ni consultas SQL', function () {
    Route::get('/qa-monitoreo/{id}', fn () => abort(422))->name('qa.monitoreo');
    $this->get('/qa-monitoreo/123?password=secreto-invisible', ['Authorization' => 'Bearer secreto-invisible'])->assertUnprocessable();
    $files = glob($this->monitorPath.'/events/*.ndjson');
    expect($files)->toHaveCount(1);
    $raw = file_get_contents($files[0]);
    $event = json_decode(trim($raw), true, flags: JSON_THROW_ON_ERROR);
    expect($event['route'])->toBe('qa.monitoreo')->and($event['status'])->toBe(422)->and($event['duration_ms'])->toBeGreaterThanOrEqual(0)->and($raw)->not->toContain('secreto-invisible')->not->toContain('/123')->not->toContain('Bearer');
});

test('el historial y las descargas son exclusivos del administrador y neutralizan fórmulas CSV', function () {
    $id = (string) Str::uuid();
    File::ensureDirectoryExists($this->monitorPath.'/runs');
    $report = ['id' => $id, 'tipo' => 'phpunit', 'estado' => 'passed', 'inicio' => now()->toIso8601String(), 'fin' => now()->toIso8601String(), 'duracion_segundos' => 1.2, 'cpu_segundos' => .5, 'memoria_pico_bytes' => 1048576, 'total' => 1, 'correctas' => 1, 'fallidas' => 0, 'omitidas' => 0, 'peticiones' => ['total' => 0, 'p95_ms' => null], 'casos' => [['suite' => 'Unit', 'nombre' => '=HYPERLINK("https://invalid.test")', 'estado' => 'passed', 'segundos' => .1, 'verificaciones' => 1]]];
    File::put($this->monitorPath.'/runs/'.$id.'.json', json_encode($report));
    $this->actingAs(User::factory()->create())->get('/administracion/monitoreo')->assertForbidden();
    $this->get('/administracion/monitoreo/reportes/'.$id.'/json')->assertForbidden();
    $admin = User::factory()->create(['rol' => 'administrador']);
    $this->actingAs($admin)->get('/administracion/monitoreo')->assertOk();
    $this->get('/administracion/monitoreo/reportes/'.$id.'/json')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $csv = $this->get('/administracion/monitoreo/reportes/'.$id.'/csv')->assertOk()->getContent();
    expect($csv)->toContain("'=HYPERLINK");
    $pdf = $this->get('/administracion/monitoreo/reportes/'.$id.'/pdf')->assertOk()->getContent();
    expect($pdf)->toStartWith('%PDF');
    $this->get('/administracion/monitoreo/reportes/'.$id.'/exe')->assertNotFound();
    config(['monitoring.enabled' => false]);
    $this->get('/administracion/monitoreo')->assertStatus(503);
});

test('monitoreo:snapshot-negocio emite métricas agregadas de negocio sin datos personales', function () {
    $this->artisan('monitoreo:snapshot-negocio')->assertSuccessful();
    $files = glob($this->monitorPath.'/events/*.ndjson');
    expect($files)->toHaveCount(1);
    $lines = file($files[0], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $events = array_map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), $lines ?: []);
    $types = array_column($events, 'type');
    expect($types)->toContain('business_snapshot')->toContain('support_sla');
    $snapshot = collect($events)->firstWhere('type', 'business_snapshot');
    expect($snapshot)->toHaveKeys(['solicitudes_estado', 'solicitudes_prioridad', 'incidentes_resueltos', 'documentos', 'jobs_pendientes', 'jobs_fallidos', 'correos_encolados']);
});

test('qa:preparar se bloquea si QA_ACCOUNTS_ENABLED es false y funciona de forma idempotente cuando esta habilitado', function () {
    $this->seed(RoadmapCatalogSeeder::class);
    Storage::fake('local');
    config(['monitoring.qa_accounts_enabled' => false, 'monitoring.qa_synthetic_password' => 'SinteticoSeguro2026!']);
    $this->artisan('qa:preparar')->assertFailed();

    config(['monitoring.qa_accounts_enabled' => true, 'monitoring.qa_synthetic_password' => 'SinteticoSeguro2026!']);
    $this->artisan('qa:preparar', ['--load-users' => 2])->assertSuccessful();
    $this->artisan('qa:preparar', ['--load-users' => 2])->assertSuccessful();

    expect(User::where('email', 'qa.agricultor@qa.agroruta.test')->exists())->toBeTrue()
        ->and(User::where('email', 'qa.asesor@qa.agroruta.test')->exists())->toBeTrue()
        ->and(User::where('email', 'qa.admin@qa.agroruta.test')->exists())->toBeTrue()
        ->and(User::where('email', 'like', '%@qa.agroruta.test')->count())->toBe(5)
        ->and(Storage::disk('local')->exists('canary/agroruta-qa-canary.pdf'))->toBeTrue();
});

test('qa:limpiar elimina solo registros temporales QA y preserva usuarios reales y el archivo canary', function () {
    $this->seed(RoadmapCatalogSeeder::class);
    Storage::fake('local');
    config(['monitoring.qa_accounts_enabled' => true, 'monitoring.qa_synthetic_password' => 'SinteticoSeguro2026!']);
    $this->artisan('qa:preparar', ['--load-users' => 1])->assertSuccessful();

    $realUser = User::factory()->create(['email' => 'productor.real@agroruta-real.org', 'rol' => 'agricultor']);
    $realAdmin = User::factory()->create(['email' => 'admin.real@agroruta-real.org', 'rol' => 'administrador']);
    $qaFarmer = User::where('email', 'qa.agricultor@qa.agroruta.test')->firstOrFail();
    $qaAdmin = User::where('email', 'qa.admin@qa.agroruta.test')->firstOrFail();

    Notification::fake();
    $casoQa = app(AtencionSoporte::class)->crear($qaFarmer, [
        'tema' => 'app',
        'prioridad' => 'alta',
        'asunto' => '[QA-E2E] Solicitud de prueba',
        'cuerpo' => 'Mensaje QA temporal.',
        'identificador_envio' => (string) Str::uuid(),
    ]);
    // El admin real NO recibe notificaciones de tickets QA; solo el admin QA.
    Notification::assertNotSentTo($realAdmin, AvisoSoporte::class);
    Notification::assertSentTo($qaAdmin, AvisoSoporte::class, fn (AvisoSoporte $n, array $channels) => $channels === ['database']);
    Notification::assertSentTo($qaFarmer, AvisoSoporte::class, fn (AvisoSoporte $n, array $channels) => $channels === ['database']);

    $casoReal = app(AtencionSoporte::class)->crear($realUser, [
        'tema' => 'app',
        'prioridad' => 'media',
        'asunto' => 'Solicitud real de usuario',
        'cuerpo' => 'Mensaje real que debe conservarse.',
        'identificador_envio' => (string) Str::uuid(),
    ]);
    Notification::assertSentTo($realAdmin, AvisoSoporte::class, fn (AvisoSoporte $n, array $channels) => $channels === ['database', 'mail']);
    Notification::assertNotSentTo($qaAdmin, AvisoSoporte::class, fn (AvisoSoporte $n) => $n->solicitudId === $casoReal->id);

    $this->artisan('qa:limpiar')->assertSuccessful();

    expect(SolicitudSoporte::whereKey($casoQa->id)->exists())->toBeFalse()
        ->and(SolicitudSoporte::whereKey($casoReal->id)->exists())->toBeTrue()
        ->and(User::whereKey($realUser->id)->exists())->toBeTrue()
        ->and(DocumentoRequisito::where('ruta_archivo', 'canary/agroruta-qa-canary.pdf')->exists())->toBeTrue();
});

test('MessageSending bloquea SMTP hacia direcciones sinteticas QA y permite destinatarios reales', function () {
    $correoQa = (new Email)->from('noreply@agroruta.local')->to('qa.agricultor@qa.agroruta.test')->subject('QA');
    $resultadoQa = Event::until(new MessageSending($correoQa));
    expect($resultadoQa)->toBeFalse();

    $correoReal = (new Email)->from('noreply@agroruta.local')->to('usuario.real@agroruta-real.org')->subject('Real');
    $resultadoReal = Event::until(new MessageSending($correoReal));
    expect($resultadoReal)->toBeNull();
});

test('expone cabecera X-AgroRuta-Instance y etiqueta instance en telemetria HTTP y /ops/health', function () {
    config([
        'observability.instance_id' => 'A',
        'observability.instance_role' => 'primary',
        'observability.health_token' => str_repeat('a', 32),
    ]);

    $this->get('/up')
        ->assertOk()
        ->assertHeader('X-AgroRuta-Instance', 'A');

    $this->get('/ops/health', ['X-Health-Token' => str_repeat('a', 32)])
        ->assertOk()
        ->assertHeader('X-AgroRuta-Instance', 'A')
        ->assertJsonPath('instance', 'A')
        ->assertJsonPath('role', 'primary');

    $files = glob($this->monitorPath.'/events/*.ndjson');
    expect($files)->not->toBeEmpty();
    $lines = file($files[0], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $events = array_map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), $lines ?: []);
    $httpEvents = array_values(array_filter($events, fn ($e) => ($e['type'] ?? null) === 'http'));
    expect($httpEvents)->not->toBeEmpty()
        ->and($httpEvents[0]['instance'])->toBe('A');
});

test('endpoint /ready aplica ventana de estabilidad anti-flapping antes de devolver 200 sin crear sesion', function () {
    $bootFile = sys_get_temp_dir().'/agroruta-boot-test-'.Str::uuid();
    try {
        file_put_contents($bootFile, (string) time());
        config([
            'observability.instance_id' => 'A',
            'observability.instance_role' => 'primary',
            'observability.failback_stability_seconds' => 15,
            'observability.boot_epoch_file' => $bootFile,
        ]);

        // Recien arrancado (< 15s): debe devolver 503 warming_up para evitar failback prematuro.
        $this->get('/ready')
            ->assertStatus(503)
            ->assertHeader('X-AgroRuta-Instance', 'A')
            ->assertJsonPath('status', 'warming_up');

        // Tras superar la ventana de estabilidad (>= 15s): debe devolver 200 ready sin cookie de sesion.
        file_put_contents($bootFile, (string) (time() - 20));
        $resp = $this->get('/ready')
            ->assertOk()
            ->assertHeader('X-AgroRuta-Instance', 'A')
            ->assertJsonPath('status', 'ready');
        expect($resp->headers->getCookies())->toBeEmpty();
    } finally {
        @unlink($bootFile);
    }
});
