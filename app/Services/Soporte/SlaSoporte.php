<?php

namespace App\Services\Soporte;

use App\Models\EventoSoporte;
use App\Models\SolicitudSoporte;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class SlaSoporte
{
    /** @return array{sla_politica:string,sla_respuesta_minutos:int,sla_resolucion_minutos:int} */
    public function politica(): array
    {
        return [
            'sla_politica' => config()->string('soporte.sla.politica'),
            'sla_respuesta_minutos' => max(1, config()->integer('soporte.sla.respuesta_minutos')),
            'sla_resolucion_minutos' => max(1, config()->integer('soporte.sla.resolucion_minutos')),
        ];
    }

    /** @return array{politica:?string,respuesta:array{estado:string,objetivo_minutos:?int,limite:?string,atendido_en:?string},resolucion:array{estado:string,objetivo_minutos:?int,limite:?string,atendido_en:?string}} */
    public function evaluar(SolicitudSoporte $caso): array
    {
        $caso->loadMissing('eventos');
        $respuesta = $caso->primera_respuesta_en;
        $resolucion = $caso->eventos->first(fn (EventoSoporte $evento): bool => ($evento->datos['estado'] ?? null) === 'resuelto')?->created_at;
        $cancelado = $caso->estado === 'cerrado' && $caso->eventos->contains(fn (EventoSoporte $evento): bool => ($evento->datos['accion'] ?? null) === 'cancelar');

        return [
            'politica' => $caso->sla_politica,
            'respuesta' => $this->medir($caso, $caso->sla_respuesta_minutos, $respuesta, $cancelado),
            'resolucion' => $this->medir($caso, $caso->sla_resolucion_minutos, $resolucion, $cancelado),
        ];
    }

    /** @return array{estado:string,objetivo_minutos:?int,limite:?string,atendido_en:?string} */
    private function medir(SolicitudSoporte $caso, ?int $minutos, ?CarbonInterface $fin, bool $cancelado): array
    {
        $limite = $caso->created_at?->copy()->addMinutes($minutos ?? 0);
        $estado = match (true) {
            $caso->sla_politica === null || $minutos === null || $limite === null => 'sin_medicion',
            $fin !== null => $fin->lessThanOrEqualTo($limite) ? 'en_plazo' : 'vencido',
            $cancelado => 'cancelado',
            now()->greaterThan($limite) => 'vencido',
            default => 'pendiente',
        };

        return ['estado' => $estado, 'objetivo_minutos' => $minutos, 'limite' => $caso->sla_politica ? $limite?->toIso8601String() : null, 'atendido_en' => $fin?->toIso8601String()];
    }

    /** @param Builder<SolicitudSoporte> $consulta
     * @return array<string, mixed> */
    public function resumen(Builder $consulta): array
    {
        $contadores = ['en_plazo' => 0, 'vencido' => 0, 'pendiente' => 0, 'cancelado' => 0, 'sin_medicion' => 0];
        $respuesta = $contadores;
        $resolucion = $contadores;
        $casos = $consulta->where('created_at', '>=', now()->subDays(30))->with('eventos')->get();
        foreach ($casos as $caso) {
            $medicion = $this->evaluar($caso);
            $respuesta[$medicion['respuesta']['estado']]++;
            $resolucion[$medicion['resolucion']['estado']]++;
        }

        return ['dias' => 30, 'total' => $casos->count(), 'respuesta' => $respuesta, 'resolucion' => $resolucion];
    }
}
