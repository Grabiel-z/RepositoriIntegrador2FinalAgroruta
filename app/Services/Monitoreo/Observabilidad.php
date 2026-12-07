<?php

namespace App\Services\Monitoreo;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Str;

class Observabilidad
{
    /** @var array<string, int> */
    private array $jobs = [];

    public function __construct(private RegistroTelemetria $registro) {}

    public function query(QueryExecuted $event): void
    {
        if (! $this->registro->enabled || ! app()->bound('request')) {
            return;
        }
        $request = request();
        $data = $request->attributes->get('_monitoring');
        if (is_array($data)) {
            $data['queries']++;
            $data['db_ms'] += $event->time;
            $request->attributes->set('_monitoring', $data);
        }
    }

    public function request(RequestHandled $event): void
    {
        $data = $event->request->attributes->get('_monitoring');
        if (! is_array($data)) {
            return;
        }
        $event->request->attributes->remove('_monitoring');
        $run = $this->registro->runId;
        $header = $event->request->header('X-AgroRuta-Run-Id');
        if ($run === null && app()->environment(['local', 'staging']) && is_string($header) && Str::isUuid($header)) {
            $run = $header;
        }
        $route = $event->request->route();
        $durationMs = round((hrtime(true) - $data['start']) / 1e6, 3);
        $slowThresholdMs = max(1, (int) config('observability.slow_request_ms', 1500));

        $this->registro->emit('http', [
            'run_id' => $run,
            'request_id' => (string) Str::uuid(),
            'instance' => config()->string('observability.instance_id', 'SINGLE'),
            'route' => $route?->getName() ?? $route?->uri() ?? 'unmatched',
            'method' => in_array($event->request->method(), ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'], true) ? $event->request->method() : 'OTHER',
            'status' => $event->response->getStatusCode(),
            'duration_ms' => $durationMs,
            'slow' => $durationMs >= $slowThresholdMs,
            'db_queries' => $data['queries'],
            'db_ms' => round($data['db_ms'], 3),
            'php_peak_bytes' => memory_get_peak_usage(true),
        ]);
    }

    public function jobQueued(JobQueued $event): void
    {
        if (! $this->registro->enabled) {
            return;
        }
        $name = class_basename($event->job);
        $this->registro->emit('job_queued', ['job' => $name]);
        if (str_contains($name, 'Notification') || str_contains($name, 'Mail')) {
            $this->registro->emit('mail', ['outcome' => 'queued']);
        }
    }

    public function jobStarted(JobProcessing $event): void
    {
        if ($this->registro->enabled) {
            $this->jobs[spl_object_hash($event->job)] = (int) hrtime(true);
        }
    }

    public function jobFinished(JobProcessed|JobFailed $event): void
    {
        $key = spl_object_hash($event->job);
        $start = $this->jobs[$key] ?? null;
        unset($this->jobs[$key]);
        if ($start !== null) {
            $name = class_basename($event->job->resolveName());
            $outcome = $event instanceof JobFailed ? 'failed' : 'passed';
            $this->registro->emit('job', ['job' => $name, 'outcome' => $outcome, 'duration_ms' => round((hrtime(true) - $start) / 1e6, 3)]);
            if ($event instanceof JobFailed && (str_contains($name, 'Notification') || str_contains($name, 'Mail'))) {
                $this->registro->emit('mail', ['outcome' => 'failed']);
            }
        }
    }

    public function mailSent(MessageSent $event): void
    {
        if (! $this->registro->enabled) {
            return;
        }
        $this->registro->emit('mail', ['outcome' => 'sent']);
    }

    public function archivo(string $action, int $bytes): void
    {
        if (! $this->registro->enabled) {
            return;
        }
        $this->registro->emit('file', [
            'action' => $action === 'download' ? 'download' : 'upload',
            'bytes' => max(0, $bytes),
        ]);
    }
}
