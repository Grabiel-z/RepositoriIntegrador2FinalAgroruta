<?php

namespace Tests\Support;

use App\Services\Monitoreo\RegistroTelemetria;
use PHPUnit\Event\Test\Errored;
use PHPUnit\Event\Test\ErroredSubscriber;
use PHPUnit\Event\Test\Failed;
use PHPUnit\Event\Test\FailedSubscriber;
use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\FinishedSubscriber;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;
use PHPUnit\Event\Test\Skipped;
use PHPUnit\Event\Test\SkippedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

final class MonitorearPruebas implements Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $enabled = filter_var(getenv('MONITORING_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN);
        if (! $enabled) {
            return;
        }
        $state = new EstadoPruebas(new RegistroTelemetria(true, getenv('MONITORING_PATH') ?: dirname(__DIR__, 2).'/storage/app/private/monitoring', 'testing', getenv('AGRORUTA_TEST_RUN_ID') ?: null));
        $facade->registerSubscribers(
            new class($state) implements PreparationStartedSubscriber
            {
                public function __construct(private EstadoPruebas $state) {}

                public function notify(PreparationStarted $event): void
                {
                    $this->state->starts[$event->test()->id()] = hrtime(true);
                }
            },
            new class($state) implements FailedSubscriber
            {
                public function __construct(private EstadoPruebas $state) {}

                public function notify(Failed $event): void
                {
                    $this->state->outcomes[$event->test()->id()] = 'failed';
                }
            },
            new class($state) implements ErroredSubscriber
            {
                public function __construct(private EstadoPruebas $state) {}

                public function notify(Errored $event): void
                {
                    $this->state->outcomes[$event->test()->id()] = 'error';
                }
            },
            new class($state) implements SkippedSubscriber
            {
                public function __construct(private EstadoPruebas $state) {}

                public function notify(Skipped $event): void
                {
                    $this->state->outcomes[$event->test()->id()] = 'skipped';
                }
            },
            new class($state) implements FinishedSubscriber
            {
                public function __construct(private EstadoPruebas $state) {}

                public function notify(Finished $event): void
                {
                    $id = $event->test()->id();
                    $this->state->writer->emit('test_case', ['suite' => str_contains($id, '\\Unit\\') ? 'Unit' : 'Integration', 'test' => mb_substr($id, 0, 350), 'outcome' => $this->state->outcomes[$id] ?? 'passed', 'duration_ms' => round((hrtime(true) - ($this->state->starts[$id] ?? hrtime(true))) / 1e6, 3), 'assertions' => $event->numberOfAssertionsPerformed()]);
                    unset($this->state->starts[$id], $this->state->outcomes[$id]);
                }
            },
        );
    }
}

final class EstadoPruebas
{
    /** @var array<string, int> */
    public array $starts = [];

    /** @var array<string, string> */
    public array $outcomes = [];

    public function __construct(public RegistroTelemetria $writer) {}
}
