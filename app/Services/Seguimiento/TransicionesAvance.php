<?php

namespace App\Services\Seguimiento;

use App\Models\Certificacion;
use App\Models\PasoCertificacion;
use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransicionesAvance
{
    /** @return list<string> */
    public function dependencias(RequisitoRoadmap|PasoCertificacion $modelo): array
    {
        $dependencias = $modelo->getAttribute('dependencias');
        if ($dependencias === null && $modelo instanceof RequisitoRoadmap) {
            $dependencias = $modelo->dependencia_codigo ? [$modelo->dependencia_codigo] : [];
        }

        return is_array($dependencias)
            ? array_values(array_filter($dependencias, fn ($codigo): bool => is_string($codigo) && $codigo !== ''))
            : [];
    }

    /**
     * @param  list<string>|null  $completados
     * @return list<string>
     */
    public function pendientes(RequisitoRoadmap|PasoCertificacion $modelo, ?array $completados = null): array
    {
        $dependencias = $this->dependencias($modelo);
        if ($dependencias === []) {
            return [];
        }
        $completados ??= $modelo instanceof RequisitoRoadmap
            ? RequisitoRoadmap::where('predio_id', $modelo->predio_id)->where('estado', 'completado')->pluck('codigo_tramite')->all()
            : PasoCertificacion::where('certificacion_id', $modelo->certificacion_id)->where('estado', 'organizado')->pluck('codigo')->all();

        return array_values(array_diff($dependencias, $completados));
    }

    public function recalcular(int $predioId): void
    {
        // El catálogo publicado ya rechaza ciclos; el límite protege expedientes antiguos inconsistentes.
        $requisitos = RequisitoRoadmap::where('predio_id', $predioId)->get();
        $completados = [];
        foreach ($requisitos as $item) {
            if ($item->estado === 'completado') {
                $completados[] = $item->codigo_tramite;
            }
        }
        foreach ($requisitos as $requisito) {
            $bloqueado = $this->pendientes($requisito, $completados) !== [];
            $nuevo = $bloqueado ? 'bloqueado' : ($requisito->estado === 'bloqueado' ? 'en_proceso' : $requisito->estado);
            if ($nuevo !== $requisito->estado) {
                $anterior = $requisito->estado;
                $requisito->forceFill(['estado' => $nuevo])->saveQuietly();
                DB::table('eventos_avance')->insert(['requisito_roadmap_id' => $requisito->id, 'actor_id' => auth()->id(), 'anterior' => $anterior, 'estado' => $nuevo, 'ocurrido_en' => now()]);
                // Propaga bloqueos transitivos sin recursión de observadores.
                $this->recalcular($predioId);
                break;
            }
        }
    }

    public function cambiar(RequisitoRoadmap|PasoCertificacion $modelo, string $estado, string $esperado): void
    {
        DB::transaction(function () use ($modelo, $estado, $esperado): void {
            $propietario = $modelo instanceof RequisitoRoadmap ? $modelo->predio->user_id : $modelo->certificacion->organizacionProductora->user_id;
            User::whereKey($propietario)->lockForUpdate()->firstOrFail();
            if ($modelo instanceof RequisitoRoadmap) {
                Predio::whereKey($modelo->predio_id)->lockForUpdate()->firstOrFail();
            } else {
                Certificacion::whereKey($modelo->certificacion_id)->lockForUpdate()->firstOrFail();
            }
            $actual = $modelo->newQuery()->lockForUpdate()->findOrFail($modelo->id);
            if ($actual->estado === $estado) {
                return;
            }
            if ($actual->estado !== $esperado) {
                throw ValidationException::withMessages(['estado' => 'El estado cambió en otra sesión. Actualiza la pantalla.']);
            }
            $actual->forceFill(['estado' => $estado])->save();
            if ($actual instanceof PasoCertificacion && in_array($actual->certificacion->estado, ['en_preparacion', 'listo_para_auditoria'], true)) {
                $listo = $actual->certificacion->pasos()->with('documentos')->get()->every(fn (PasoCertificacion $paso): bool => $paso->estado === 'organizado' && app(EvidenciasCertificacion::class)->estado($paso)['completo']);
                $actual->certificacion->update(['estado' => $listo ? 'listo_para_auditoria' : 'en_preparacion']);
            }
        }, 3);
    }
}
