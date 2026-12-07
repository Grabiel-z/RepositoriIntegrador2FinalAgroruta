<?php

namespace App\Console\Commands;

use App\Services\Monitoreo\InformesMonitoreo;
use App\Services\Monitoreo\RegistroTelemetria;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use NunoMaduro\Collision\Adapters\Laravel\Commands\TestCommand;
use SimpleXMLElement;

/**
 * Mantiene `artisan test` y añade un resumen legible del resultado real de PHPUnit.
 */
class InformePruebasCommand extends TestCommand // @phpstan-ignore class.extendsFinalByPhpDoc
{
    private ?string $runId = null;

    private float $inicio = 0;

    private string $inicioIso = '';

    private float $cpuInicio = 0;

    private ?string $junitTemporal = null;

    private ?string $junitEfectivo = null;

    public function handle()
    {
        if (config('monitoring.enabled')) {
            $this->runId = (string) Str::uuid();
            putenv('AGRORUTA_TEST_RUN_ID='.$this->runId);
            $_SERVER['AGRORUTA_TEST_RUN_ID'] = $this->runId;
            $_ENV['AGRORUTA_TEST_RUN_ID'] = $this->runId;
            app()->forgetInstance(RegistroTelemetria::class);
            $this->inicio = microtime(true);
            $this->inicioIso = gmdate('c');
            $usage = getrusage(1);
            $this->cpuInicio = $this->cpu($usage ?: []);
            app(RegistroTelemetria::class)->emit('test_run', ['run_id' => $this->runId, 'state' => 'running']);
            $this->line('Monitoreo: ejecución '.$this->runId.' · '.config('monitoring.grafana_url'));
        }
        $this->junitTemporal = tempnam(sys_get_temp_dir(), 'agroruta-pruebas-') ?: null;
        $this->junitEfectivo = $this->junitTemporal;

        try {
            $codigo = (int) parent::handle();
            $this->mostrarInforme($codigo);

            return $codigo;
        } catch (\Throwable $error) {
            if ($this->runId !== null) {
                app(RegistroTelemetria::class)->emit('test_run', ['run_id' => $this->runId, 'state' => 'aborted']);
            }
            throw $error;
        } finally {
            if ($this->runId !== null) {
                putenv('AGRORUTA_TEST_RUN_ID');
                unset($_SERVER['AGRORUTA_TEST_RUN_ID'], $_ENV['AGRORUTA_TEST_RUN_ID']);
                app()->forgetInstance(RegistroTelemetria::class);
            }
            if ($this->junitTemporal !== null && is_file($this->junitTemporal)) {
                unlink($this->junitTemporal);
            }
        }
    }

    /** @param array<int, string> $options
     * @return array<int, string> */
    protected function phpunitArguments($options)
    {
        return $this->agregarRegistroJUnit(parent::phpunitArguments($options));
    }

    /** @param array<int, string> $options
     * @return array<int, string> */
    protected function paratestArguments($options)
    {
        return $this->agregarRegistroJUnit(parent::paratestArguments($options));
    }

    /** @param array<int, string> $argumentos
     * @return array<int, string> */
    private function agregarRegistroJUnit(array $argumentos): array
    {
        $yaTieneRegistro = false;
        foreach ($argumentos as $indice => $argumento) {
            if (str_starts_with($argumento, '--log-junit')) {
                $yaTieneRegistro = true;
                $this->junitEfectivo = $argumento === '--log-junit' ? ($argumentos[$indice + 1] ?? null) : substr($argumento, strlen('--log-junit='));
                break;
            }
        }
        if ($this->junitTemporal !== null && ! $yaTieneRegistro) {
            $argumentos[] = '--log-junit='.$this->junitTemporal;
        }

        return $argumentos;
    }

    private function mostrarInforme(int $codigo): void
    {
        if ($this->junitEfectivo === null || ! is_file($this->junitEfectivo) || filesize($this->junitEfectivo) === 0) {
            $this->warn('No se pudo crear el informe; revisa el resultado de las pruebas mostrado arriba.');

            return;
        }

        $xml = simplexml_load_file($this->junitEfectivo);
        if (! $xml instanceof SimpleXMLElement || ! isset($xml->testsuite[0])) {
            $this->warn('No se pudo leer el informe JUnit; revisa el resultado mostrado arriba.');

            return;
        }

        $principal = $xml->testsuite[0];
        $grupos = [];
        $filas = [];
        $fallos = [];

        foreach ($principal->testsuite as $grupo) {
            $nombreGrupo = (string) $grupo['name'];
            $etiqueta = match ($nombreGrupo) {
                'Unit' => 'Unitarias',
                'Integration' => 'Integración',
                default => $nombreGrupo,
            };
            $grupos[] = [
                'nombre' => $etiqueta,
                ...$this->contadores($grupo),
            ];

            foreach ($grupo->testsuite as $archivo) {
                $filas[] = [
                    'grupo' => $etiqueta,
                    'archivo' => basename((string) $archivo['file']),
                    ...$this->contadores($archivo),
                ];

                foreach ($archivo->testcase as $caso) {
                    if (isset($caso->failure) || isset($caso->error)) {
                        $fallos[] = $etiqueta.' / '.basename((string) $archivo['file']).' / '.(string) $caso['name'];
                    }
                }
            }
        }

        $total = $this->contadores($principal);
        $estado = $codigo === 0 ? 'APROBADO' : 'FALLÓ';
        $directorio = storage_path('app/private/reportes');
        File::ensureDirectoryExists($directorio);
        $rutaMarkdown = $directorio.'/pruebas-ultimo.md';
        $rutaXml = $directorio.'/pruebas-ultimo.xml';

        $lineas = [
            '# Informe de pruebas de AgroRuta',
            '',
            'Generado: '.date('Y-m-d H:i:s'),
            '',
            '**Resultado: '.$estado.'**',
            '',
            '| Grupo | Correctas | Fallidas | Omitidas | Verificaciones |',
            '| --- | ---: | ---: | ---: | ---: |',
        ];

        foreach ($grupos as $grupo) {
            $lineas[] = $this->filaMarkdown($grupo['nombre'], $grupo);
        }

        $lineas[] = $this->filaMarkdown('Total', $total);
        $lineas[] = '';
        $lineas[] = '## Detalle por archivo';
        $lineas[] = '';
        $lineas[] = '| Grupo | Archivo | Correctas | Fallidas | Omitidas | Verificaciones |';
        $lineas[] = '| --- | --- | ---: | ---: | ---: | ---: |';

        foreach ($filas as $fila) {
            $lineas[] = '| '.$fila['grupo'].' | '.$fila['archivo'].' | '.$fila['correctas'].' | '.$fila['fallidas'].' | '.$fila['omitidas'].' | '.$fila['verificaciones'].' |';
        }

        if ($fallos !== []) {
            $lineas[] = '';
            $lineas[] = '## Pruebas con fallo';
            $lineas[] = '';
            foreach ($fallos as $fallo) {
                $lineas[] = '- '.$fallo;
            }
        }

        File::put($rutaMarkdown, implode("\n", $lineas)."\n");
        File::copy($this->junitEfectivo, $rutaXml);

        $this->newLine();
        $this->info('INFORME DE PRUEBAS · '.$estado);
        foreach ($grupos as $grupo) {
            $this->line(sprintf(
                '  %-12s %3d correctas | %d fallidas | %d omitidas | %d verificaciones',
                $grupo['nombre'].':',
                $grupo['correctas'],
                $grupo['fallidas'],
                $grupo['omitidas'],
                $grupo['verificaciones'],
            ));
        }
        $this->line(sprintf(
            '  %-12s %3d correctas | %d fallidas | %d omitidas | %d verificaciones',
            'Total:',
            $total['correctas'],
            $total['fallidas'],
            $total['omitidas'],
            $total['verificaciones'],
        ));
        $this->line('  Detalle: '.$rutaMarkdown);
        if ($this->runId !== null) {
            try {
                $usage = getrusage(1) ?: [];
                app(InformesMonitoreo::class)->guardar($this->runId, $this->junitEfectivo, $rutaMarkdown, $codigo, [
                    'inicio' => $this->inicioIso, 'fin' => gmdate('c'), 'duracion_segundos' => round(microtime(true) - $this->inicio, 3),
                    'cpu_segundos' => round(max(0, $this->cpu($usage) - $this->cpuInicio), 4), 'memoria_pico_bytes' => (int) ($usage['ru_maxrss'] ?? 0) * 1024,
                ]);
                $this->line('  Historial: '.config('app.url').'/administracion/monitoreo');
            } catch (\Throwable) {
                $this->warn('La prueba conservó su resultado; no se pudo archivar el monitoreo.');
            }
        }
    }

    /** @return array{correctas: int, fallidas: int, omitidas: int, verificaciones: int} */
    private function contadores(SimpleXMLElement $suite): array
    {
        $pruebas = (int) $suite['tests'];
        $fallidas = (int) $suite['failures'] + (int) $suite['errors'];
        $omitidas = (int) $suite['skipped'];

        return [
            'correctas' => max(0, $pruebas - $fallidas - $omitidas),
            'fallidas' => $fallidas,
            'omitidas' => $omitidas,
            'verificaciones' => (int) $suite['assertions'],
        ];
    }

    /** @param array<string, int> $usage */
    private function cpu(array $usage): float
    {
        return (float) ($usage['ru_utime.tv_sec'] ?? 0) + (float) ($usage['ru_stime.tv_sec'] ?? 0) + ((float) ($usage['ru_utime.tv_usec'] ?? 0) + (float) ($usage['ru_stime.tv_usec'] ?? 0)) / 1e6;
    }

    /** @param array{correctas: int, fallidas: int, omitidas: int, verificaciones: int} $datos */
    private function filaMarkdown(string $nombre, array $datos): string
    {
        return '| '.$nombre.' | '.$datos['correctas'].' | '.$datos['fallidas'].' | '.$datos['omitidas'].' | '.$datos['verificaciones'].' |';
    }
}
