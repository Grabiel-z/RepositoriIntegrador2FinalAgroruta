<?php

namespace App\Observers;

use App\Models\PasoCertificacion;
use App\Models\RequisitoRoadmap;
use App\Services\Seguimiento\TransicionesAvance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AvanceObserver
{
    public function saving(RequisitoRoadmap|PasoCertificacion $modelo): void
    {
        if ($modelo->exists && $modelo->isDirty('estado') && in_array($modelo->estado, ['completado', 'en_revision', 'organizado'], true)) {
            if (app(TransicionesAvance::class)->pendientes($modelo) !== []) {
                throw ValidationException::withMessages(['estado' => 'Completa primero las dependencias indicadas en la ruta.']);
            }
        }
    }

    public function saved(RequisitoRoadmap|PasoCertificacion $modelo): void
    {
        if (! $modelo->wasRecentlyCreated && ! $modelo->wasChanged('estado')) {
            return;
        }
        DB::table('eventos_avance')->insert([
            $modelo instanceof RequisitoRoadmap ? 'requisito_roadmap_id' : 'paso_certificacion_id' => $modelo->id,
            'actor_id' => auth()->id(),
            'anterior' => $modelo->wasRecentlyCreated ? null : $modelo->getRawOriginal('estado'),
            'estado' => $modelo->estado,
            'ocurrido_en' => now(),
        ]);
        if ($modelo instanceof RequisitoRoadmap) {
            app(TransicionesAvance::class)->recalcular($modelo->predio_id);
        }
    }
}
