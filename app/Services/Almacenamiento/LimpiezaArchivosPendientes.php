<?php

namespace App\Services\Almacenamiento;

use App\Jobs\ProcesarLimpiezaArchivos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class LimpiezaArchivosPendientes
{
    /**
     * Registra archivos y directorios a eliminar dentro de la transacción activa.
     * Si la transacción se revierte, los registros también se revierten y nada se borra.
     *
     * @param  list<string>  $archivos
     * @param  list<string>  $directorios
     * @return list<int>
     */
    public function registrar(array $archivos = [], array $directorios = [], string $disco = 'local'): array
    {
        $ahora = now();
        $ids = [];

        foreach (array_values(array_unique(array_filter($archivos, fn (string $ruta): bool => trim($ruta) !== ''))) as $ruta) {
            $ids[] = (int) DB::table('archivos_pendientes_eliminacion')->insertGetId([
                'disco' => $disco,
                'tipo' => 'archivo',
                'ruta' => $ruta,
                'intentos' => 0,
                'siguiente_intento_en' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }

        foreach (array_values(array_unique(array_filter($directorios, fn (string $ruta): bool => trim($ruta) !== ''))) as $ruta) {
            $ids[] = (int) DB::table('archivos_pendientes_eliminacion')->insertGetId([
                'disco' => $disco,
                'tipo' => 'directorio',
                'ruta' => $ruta,
                'intentos' => 0,
                'siguiente_intento_en' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }

        return $ids;
    }

    /**
     * Despacha el trabajo de limpieza una vez confirmada la transacción.
     * Si el proceso se interrumpe antes o durante la ejecución, el comando programado
     * `almacenamiento:limpiar-pendientes` recupera y reintenta las filas persistidas.
     *
     * @param  list<int>  $ids
     */
    public function programarDespuesDeConfirmar(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        DB::afterCommit(function () use ($ids): void {
            ProcesarLimpiezaArchivos::dispatch($ids);
        });
    }

    /**
     * Ejecuta las eliminaciones pendientes verificando el resultado físico.
     *
     * @param  list<int>|null  $ids
     * @return array{eliminados: int, fallidos: int}
     */
    public function procesar(?array $ids = null, int $limite = 100, bool $forzarPendientes = false): array
    {
        $ahora = now();
        $query = DB::table('archivos_pendientes_eliminacion')->orderBy('id')->limit($limite);

        if ($ids !== null) {
            if ($ids === []) {
                return ['eliminados' => 0, 'fallidos' => 0];
            }
            $query->whereIn('id', $ids);
        }

        if (! $forzarPendientes) {
            $query->where(function ($sub) use ($ahora): void {
                $sub->whereNull('siguiente_intento_en')->orWhere('siguiente_intento_en', '<=', $ahora);
            });
        }

        $pendientes = $query->get();
        $eliminados = 0;
        $fallidos = 0;

        foreach ($pendientes as $item) {
            try {
                $this->eliminarElemento((string) $item->disco, (string) $item->tipo, (string) $item->ruta);
                DB::table('archivos_pendientes_eliminacion')->where('id', $item->id)->delete();
                $eliminados++;
            } catch (Throwable $error) {
                $intentos = ((int) $item->intentos) + 1;
                $esperaMinutos = min(60, 2 ** min($intentos - 1, 6));

                DB::table('archivos_pendientes_eliminacion')->where('id', $item->id)->update([
                    'intentos' => $intentos,
                    'ultimo_error' => Str::limit($error::class.': '.$error->getMessage(), 500),
                    'siguiente_intento_en' => now()->addMinutes($esperaMinutos),
                    'updated_at' => now(),
                ]);

                Log::warning('Error al eliminar recurso pendiente del almacenamiento; se reintentará.', [
                    'pendiente_id' => $item->id,
                    'disco' => $item->disco,
                    'tipo' => $item->tipo,
                    'intentos' => $intentos,
                    'error' => $error::class,
                ]);

                $fallidos++;
            }
        }

        return ['eliminados' => $eliminados, 'fallidos' => $fallidos];
    }

    private function eliminarElemento(string $disco, string $tipo, string $ruta): void
    {
        $normalizada = ltrim(str_replace('\\', '/', trim($ruta)), '/');
        if ($normalizada === '' || str_contains($normalizada, '..')) {
            throw new RuntimeException('Ruta de limpieza inválida.');
        }

        if (! $this->recursoExiste($disco, $tipo, $normalizada)) {
            return;
        }

        $eliminado = $tipo === 'directorio'
            ? Storage::disk($disco)->deleteDirectory($normalizada)
            : Storage::disk($disco)->delete($normalizada);

        if (! $eliminado || $this->recursoExiste($disco, $tipo, $normalizada)) {
            throw new RuntimeException($tipo === 'directorio'
                ? 'No se pudo eliminar el directorio pendiente.'
                : 'No se pudo eliminar el archivo pendiente.');
        }
    }

    /** @phpstan-impure */
    private function recursoExiste(string $disco, string $tipo, string $ruta): bool
    {
        return $tipo === 'directorio'
            ? Storage::disk($disco)->directoryExists($ruta)
            : Storage::disk($disco)->exists($ruta);
    }
}
