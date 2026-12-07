<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonInterface|null $verificada_en
 * @property CarbonInterface|null $vigente_desde
 * @property CarbonInterface|null $vigente_hasta
 */
#[Fillable([
    'codigo',
    'autoridad',
    'titulo',
    'url',
    'estado_revision',
    'verificada_en',
    'vigente_desde',
    'vigente_hasta',
    'alcance',
])]
class FuenteRegulatoria extends Model
{
    protected $table = 'fuentes_regulatorias';

    protected function casts(): array
    {
        return [
            'verificada_en' => 'date',
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
            'alcance' => 'array',
        ];
    }

    /** @return HasMany<VersionRequisito, $this> */
    public function versionesRequisito(): HasMany
    {
        return $this->hasMany(VersionRequisito::class);
    }
}
