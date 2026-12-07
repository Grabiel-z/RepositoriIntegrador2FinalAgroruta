<?php

namespace App\Services\Monitoreo;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/** Registro separado de los datos de negocio; sus fallos nunca cambian una respuesta. */
class RegistroTelemetria
{
    public function __construct(public readonly bool $enabled, public readonly string $path, public readonly string $environment, public readonly ?string $runId = null) {}

    /** @param array<string, mixed> $fields */
    public function emit(string $type, array $fields): void
    {
        if (! $this->enabled) {
            return;
        }
        try {
            $directory = $this->path.'/events';
            $parent = dirname($directory);
            while (! file_exists($parent) && dirname($parent) !== $parent) {
                $parent = dirname($parent);
            }
            if (! is_dir($parent) || ! is_writable($parent)) {
                return;
            }
            if (! is_dir($directory) && ! @mkdir($directory, 0777, true) && ! is_dir($directory)) {
                return;
            }
            $host = preg_replace('/[^a-zA-Z0-9_-]/', '_', gethostname() ?: 'php');
            $file = $directory.'/events-'.gmdate('Y-m-d').'-'.$host.'-'.getmypid().'.ndjson';
            $record = ['timestamp' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.u\Z'), 'type' => $type, 'environment' => $this->environment, 'run_id' => $this->runId, ...$fields];
            @file_put_contents($file, json_encode($record, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n", FILE_APPEND | LOCK_EX);
        } catch (Throwable) {
            // La observabilidad no debe interrumpir el trabajo ni modificar su resultado.
        }
    }
}
