<?php

namespace App\Providers;

use App\Console\Commands\InformePruebasCommand;
use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\OrganizacionProductora;
use App\Models\PasoCertificacion;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use App\Observers\AvanceObserver;
use App\Observers\CuentaSeguimientoObserver;
use App\Observers\OrganizacionObserver;
use App\Observers\VigenciaDocumentoObserver;
use App\Services\Monitoreo\Observabilidad;
use App\Services\Monitoreo\RegistroTelemetria;
use App\Services\Observability\CoordinacionRespaldos;
use App\Support\CorreosSinteticos;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use NunoMaduro\Collision\Adapters\Laravel\Commands\TestCommand;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RegistroTelemetria::class, fn () => new RegistroTelemetria((bool) config('monitoring.enabled'), (string) config('monitoring.path'), app()->environment(), getenv('AGRORUTA_TEST_RUN_ID') ?: null));
        $this->app->singleton(Observabilidad::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        TrustProxies::at(config()->string('observability.trusted_proxies', '*'));
        app(CoordinacionRespaldos::class)->registrar();
        Event::listen(RequestHandled::class, fn ($e) => app(Observabilidad::class)->request($e));
        Event::listen(MessageSending::class, function (MessageSending $event): ?bool {
            $destinatarios = array_merge(
                $event->message->getTo(),
                $event->message->getCc(),
                $event->message->getBcc(),
            );
            foreach ($destinatarios as $direccion) {
                if (CorreosSinteticos::esSintetico($direccion->getAddress())) {
                    return false;
                }
            }

            return null;
        });
        Event::listen(MessageSent::class, fn ($e) => app(Observabilidad::class)->mailSent($e));
        Event::listen(JobQueued::class, fn ($e) => app(Observabilidad::class)->jobQueued($e));
        DB::listen(fn ($e) => app(Observabilidad::class)->query($e));
        Queue::before(fn ($e) => app(Observabilidad::class)->jobStarted($e));
        Queue::after(fn ($e) => app(Observabilidad::class)->jobFinished($e));
        Queue::failing(fn ($e) => app(Observabilidad::class)->jobFinished($e));
        RequisitoRoadmap::observe(AvanceObserver::class);
        PasoCertificacion::observe(AvanceObserver::class);
        OrganizacionProductora::observe(OrganizacionObserver::class);
        DocumentoRequisito::observe(VigenciaDocumentoObserver::class);
        DocumentoCertificacion::observe(VigenciaDocumentoObserver::class);
        Certificacion::observe(VigenciaDocumentoObserver::class);
        User::observe(CuentaSeguimientoObserver::class);
        $this->configureDefaults();
        RateLimiter::for('reportes', fn (Request $request) => Limit::perMinute(10)->by('reportes:'.$request->user()?->id));
        RateLimiter::for('cargas', fn (Request $request) => Limit::perMinute(120)->by('cargas:'.$request->user()?->id));
        RateLimiter::for('miembros', fn (Request $request) => Limit::perHour(20)->by('miembros:'.$request->user()?->id));
        if (class_exists(TestCommand::class)) {
            $this->commands([InformePruebasCommand::class]);
        }
        RateLimiter::for('soporte-solicitudes', fn (Request $request) => Limit::perHour(5)->by('solicitudes:'.$request->user()?->id));
        RateLimiter::for('soporte-mensajes', fn (Request $request) => Limit::perMinute(10)->by('mensajes:'.$request->user()?->id));
        RateLimiter::for('health', fn (Request $request) => Limit::perMinute(12)->by('health:'.$request->ip()));
        RateLimiter::for('personal', function (Request $request): array {
            $destinatario = $request->route('usuario');
            $clave = $destinatario instanceof User ? $destinatario->id : ($destinatario ?? $request->input('email'));

            return [Limit::perHour(10)->by('personal:'.$request->user()?->id), Limit::perHour(3)->by('destinatario:'.$clave)];
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
