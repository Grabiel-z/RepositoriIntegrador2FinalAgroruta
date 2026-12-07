<?php

namespace App\Services\Monitoreo;

use Dompdf\Dompdf;
use Illuminate\Support\Facades\File;
use SimpleXMLElement;

class InformesMonitoreo
{
    public function __construct(private RegistroTelemetria $registro) {}

    /** @param array<string, mixed> $mediciones */
    public function guardar(string $id, string $junit, string $markdown, int $exitCode, array $mediciones): void
    {
        if (! $this->registro->enabled) {
            return;
        }
        $xml = simplexml_load_file($junit, SimpleXMLElement::class, LIBXML_NONET);
        if (! $xml instanceof SimpleXMLElement) {
            return;
        }
        $casos = [];
        foreach ($xml->xpath('//testcase') ?: [] as $test) {
            $casos[] = ['suite' => str_contains((string) $test['class'], '\\Unit\\') ? 'Unit' : 'Integration', 'nombre' => mb_substr((string) $test['name'], 0, 350), 'estado' => isset($test->failure) || isset($test->error) ? 'failed' : (isset($test->skipped) ? 'skipped' : 'passed'), 'segundos' => (float) $test['time'], 'verificaciones' => (int) $test['assertions']];
        }
        $requests = [];
        $queries = 0;
        $dbMs = 0.0;
        $statuses = [];
        foreach (glob($this->registro->path.'/events/events-*.ndjson') ?: [] as $file) {
            if (filemtime($file) < strtotime((string) $mediciones['inicio']) - 60) {
                continue;
            }
            $stream = fopen($file, 'r');
            if ($stream === false) {
                continue;
            }
            while (($line = fgets($stream)) !== false) {
                $event = json_decode($line, true);
                if (! is_array($event) || ($event['run_id'] ?? null) !== $id || ($event['type'] ?? '') !== 'http') {
                    continue;
                }
                $requests[] = (float) $event['duration_ms'];
                $queries += (int) $event['db_queries'];
                $dbMs += (float) $event['db_ms'];
                $status = (string) $event['status'];
                $statuses[$status] = ($statuses[$status] ?? 0) + 1;
            }
            fclose($stream);
        }
        sort($requests);
        $total = count($casos);
        $fallidas = count(array_filter($casos, fn ($c) => $c['estado'] === 'failed'));
        $omitidas = count(array_filter($casos, fn ($c) => $c['estado'] === 'skipped'));
        $report = ['id' => $id, 'tipo' => 'phpunit', 'estado' => $exitCode === 0 ? 'passed' : 'failed', 'codigo_salida' => $exitCode, ...$mediciones, 'total' => $total, 'correctas' => $total - $fallidas - $omitidas, 'fallidas' => $fallidas, 'omitidas' => $omitidas, 'verificaciones' => array_sum(array_column($casos, 'verificaciones')), 'peticiones' => ['total' => count($requests), 'estados_http' => $statuses, 'p95_ms' => $requests === [] ? null : $requests[(int) ceil(count($requests) * .95) - 1], 'consultas_sql' => $queries, 'tiempo_sql_ms' => round($dbMs, 3)], 'casos' => $casos];
        $directory = $this->registro->path.'/runs';
        File::ensureDirectoryExists($directory, 0777);
        File::put($directory.'/'.$id.'.json', json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        File::copy($junit, $directory.'/'.$id.'.xml');
        File::copy($markdown, $directory.'/'.$id.'.md');
        $this->registro->emit('test_run', ['run_id' => $id, 'state' => $report['estado'], 'duration_ms' => round((float) $mediciones['duracion_segundos'] * 1000, 3), 'tests' => $total, 'failed' => $fallidas, 'skipped' => $omitidas, 'cpu_seconds' => $mediciones['cpu_segundos'], 'peak_bytes' => $mediciones['memoria_pico_bytes']]);
    }

    /** @return list<array<string, mixed>> */
    public function listar(): array
    {
        $files = glob($this->registro->path.'/runs/*.json') ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        return array_values(array_filter(array_map(function ($path): ?array {
            $report = json_decode((string) file_get_contents($path), true);
            if (! is_array($report)) {
                return null;
            }
            unset($report['casos']);

            return $report;
        }, array_slice($files, 0, 50))));
    }

    /** @param array<string, mixed> $report */
    public function csv(array $report): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            abort(500);
        }
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['Ejecución', 'Tipo', 'Estado', 'Inicio UTC', 'Duración s', 'CPU s del proceso de prueba', 'Memoria pico bytes del proceso de prueba', 'Pruebas', 'Fallidas', 'Peticiones HTTP', 'HTTP p95 ms'], escape: '');
        fputcsv($stream, [$report['id'], $report['tipo'], $report['estado'], $report['inicio'], $report['duracion_segundos'], $report['cpu_segundos'] ?? '', $report['memoria_pico_bytes'] ?? '', $report['total'], $report['fallidas'], $report['peticiones']['total'] ?? 0, $report['peticiones']['p95_ms'] ?? ''], escape: '');
        fputcsv($stream, [], escape: '');
        fputcsv($stream, ['Grupo', 'Prueba', 'Estado', 'Segundos', 'Verificaciones'], escape: '');
        foreach ($report['casos'] as $case) {
            $name = (string) $case['nombre'];
            if (preg_match('/^[=+@\-\t\r]/', $name)) {
                $name = "'".$name;
            }
            fputcsv($stream, [$case['suite'], $name, $case['estado'], $case['segundos'], $case['verificaciones']], escape: '');
        }
        rewind($stream);
        $body = (string) stream_get_contents($stream);
        fclose($stream);

        return $body;
    }

    /** @param array<string, mixed> $report */
    public function pdf(array $report): string
    {
        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false]);
        $pdf->loadHtml(view('monitoreo.reporte', ['informe' => $report])->render());
        $pdf->setPaper('A4');
        $pdf->render();

        return $pdf->output();
    }
}
