<?php

namespace App\Services\Observability;

use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Events\JobPopping;
use Illuminate\Queue\Events\WorkerIdle;
use Illuminate\Support\Facades\Event;

class CoordinacionRespaldos
{
    /** @var resource|false|null */
    private mixed $trabajo = null;

    /** @var list<resource|false|null> */
    private array $comandos = [];

    private bool $heredado;

    public function __construct(private VentanaRespaldo $ventana)
    {
        $this->heredado = getenv('AGRORUTA_OPERATION_PARENT_LOCK') === '1';
    }

    public function registrar(): void
    {
        // Incluye la reserva y la limpieza/reprogramación posterior del worker.
        Event::listen(JobPopping::class, function (): void {
            if (! $this->heredado && ! $this->comandos && ! is_resource($this->trabajo)) {
                $this->trabajo = $this->ventana->entrar(true);
            }
        });
        $liberar = function (): void {
            $this->ventana->salir($this->trabajo);
            $this->trabajo = null;
        };
        Event::listen(JobAttempted::class, $liberar);
        Event::listen(WorkerIdle::class, $liberar);
        Event::listen(CommandStarting::class, function (CommandStarting $evento): void {
            if ($this->persistente($evento->command)) {
                return;
            }
            $lock = ($this->heredado || $this->comandos || is_resource($this->trabajo)) ? null : $this->ventana->entrar(true);
            $this->comandos[] = $lock;
            if (is_resource($lock)) {
                putenv('AGRORUTA_OPERATION_PARENT_LOCK=1');
            }
        });
        Event::listen(CommandFinished::class, function (CommandFinished $evento): void {
            if ($this->persistente($evento->command)) {
                return;
            }
            $this->ventana->salir(array_pop($this->comandos));
            if (! $this->comandos && ! $this->heredado) {
                putenv('AGRORUTA_OPERATION_PARENT_LOCK');
            }
        });
    }

    private function persistente(?string $nombre): bool
    {
        return in_array($nombre, ['queue:work', 'schedule:work', 'octane:start', 'octane:frankenphp', 'octane:roadrunner', 'octane:swoole', 'serve'], true);
    }
}
