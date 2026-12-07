<?php

namespace App\Services\Roadmap;

use App\Models\CultivoCampana;
use App\Models\Predio;
use App\Models\UnidadProductiva;

class ContextosProductivos
{
    public function vincular(Predio $predio, ?int $unidadId = null): void
    {
        $unidad = $unidadId
            ? UnidadProductiva::where('user_id', $predio->user_id)->findOrFail($unidadId)
            : $predio->cultivoCampana?->unidadProductiva;
        $unidad ??= UnidadProductiva::create([
            'user_id' => $predio->user_id, 'nombre' => $predio->nombre_unidad,
            'departamento' => $predio->departamento, 'provincia' => $predio->provincia, 'distrito' => $predio->distrito,
        ]);
        $cultivo = CultivoCampana::firstOrCreate([
            'unidad_productiva_id' => $unidad->id, 'cultivo' => $predio->cultivo,
            'variedad' => $predio->variedad, 'campana' => $predio->getAttribute('campana'),
        ]);
        $predio->update(['cultivo_campana_id' => $cultivo->id]);
        $predio->unsetRelation('cultivoCampana');
    }
}
