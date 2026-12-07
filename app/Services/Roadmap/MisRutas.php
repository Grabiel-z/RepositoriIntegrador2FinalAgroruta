<?php

namespace App\Services\Roadmap;

use App\Models\Certificacion;
use App\Models\Predio;
use App\Models\User;
use Illuminate\Support\Collection;

class MisRutas
{
    /** @return Collection<int, array<string, mixed>> */
    public function para(User $user): Collection
    {
        $exportaciones = $user->predios()->with(['requisitos' => fn ($q) => $q->where('visible_en_roadmap', true)])
            ->orderByDesc('id')->get()->map(function (Predio $p): array {
                $total = $p->requisitos->count();
                $listos = $p->requisitos->where('estado', 'completado')->count();
                $siguiente = $p->requisitos->sortBy(fn ($req) => (int) data_get($req->origen_regla, 'ruta.orden_etapa', 99) * 100 + (int) data_get($req->origen_regla, 'ruta.orden_paso', 99))
                    ->first(fn ($req) => in_array($req->estado, ['en_proceso', 'en_revision'], true));

                return [
                    'id' => $p->id, 'tipo' => 'exportacion', 'nombre' => 'Exportación · '.$this->destino($p),
                    'predio_id' => $p->id, 'predio' => $p->nombre_unidad, 'cultivo' => $p->cultivo,
                    'variedad' => $p->variedad, 'campana' => $p->getAttribute('campana'),
                    'archivada' => $p->getAttribute('archivado_en') !== null,
                    'total' => $total, 'completados' => $listos, 'progreso' => $total ? (int) round($listos / $total * 100) : 0,
                    'url' => route('roadmap.index', ['predio_id' => $p->id], false),
                    'siguiente' => $siguiente ? ['nombre' => $siguiente->nombre, 'url' => route('requisitos.show', $siguiente->id, false)] : null,
                ];
            });
        $certificaciones = Certificacion::whereHas('organizacionProductora', fn ($q) => $q->where('user_id', $user->id))
            ->with(['predio', 'pasos', 'organizacionProductora'])->orderByDesc('id')->get()->map(function (Certificacion $c): array {
                $total = $c->pasos->count();
                $listos = $c->pasos->where('estado', 'organizado')->count();

                return [
                    'id' => $c->id, 'tipo' => 'certificacion', 'nombre' => $c->nombre,
                    'predio_id' => $c->predio_id, 'predio' => data_get($c->alcance, 'predio') ?? $c->predio->nombre_unidad ?? $c->organizacionProductora->nombre,
                    'cultivo' => data_get($c->alcance, 'cultivo') ?? $c->predio?->cultivo,
                    'variedad' => data_get($c->alcance, 'variedad') ?? $c->predio?->variedad,
                    'campana' => data_get($c->alcance, 'campana') ?? $c->predio?->getAttribute('campana'),
                    'archivada' => $c->getAttribute('archivado_en') !== null,
                    'total' => $total, 'completados' => $listos, 'progreso' => $total ? (int) round($listos / $total * 100) : 0,
                    'url' => route('certificaciones.show', $c, false), 'siguiente' => null,
                ];
            });

        /** @var Collection<int, array<string, mixed>> $resultado */
        $resultado = $exportaciones->concat($certificaciones)->values();

        return $resultado;
    }

    public function destino(Predio $predio): string
    {
        return match ($predio->pais_destino_codigo) {
            'US' => 'Estados Unidos', 'GB' => 'Reino Unido', 'EU' => 'Unión Europea',
            'CA' => 'Canadá', 'CL' => 'Chile', 'CN' => 'China', 'JP' => 'Japón',
            'KR' => 'Corea del Sur', 'PE' => 'Mercado nacional',
            default => trim(explode('(', $predio->mercado_destino)[0]),
        };
    }
}
