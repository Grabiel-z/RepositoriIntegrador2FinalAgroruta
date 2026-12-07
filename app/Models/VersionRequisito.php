<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property array<string, mixed>|null $instruccion_productor
 * @property FuenteRegulatoria|null $fuenteRegulatoria
 * @property Carbon|null $vigente_desde
 * @property Carbon|null $vigente_hasta
 * @property array<string, array<int, string>>|null $condiciones
 * @property array<int, string>|null $dependencias
 * @property array<int, array<string, mixed>>|null $documentos_organizacion
 */
#[Fillable([
    'catalogo_requisito_id',
    'fuente_regulatoria_id',
    'version',
    'tipo_regla',
    'estado_catalogo',
    'etapa_codigo',
    'etapa_nombre',
    'etapa_descripcion',
    'orden_etapa',
    'orden_paso',
    'condiciones',
    'dependencias',
    'evidencias_esperadas',
    'documentos_organizacion',
    'instruccion_productor',
    'explicacion',
    'estado_inicial',
    'plazo_referencial_dias',
    'configuracion_costo',
    'vigente_desde',
    'vigente_hasta',
])]
class VersionRequisito extends Model
{
    protected $table = 'versiones_requisito';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'condiciones' => 'array',
            'dependencias' => 'array',
            'evidencias_esperadas' => 'array',
            'documentos_organizacion' => 'array',
            'instruccion_productor' => 'array',
            'configuracion_costo' => 'array',
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
        ];
    }

    /** @return BelongsTo<CatalogoRequisito, $this> */
    public function catalogoRequisito(): BelongsTo
    {
        return $this->belongsTo(CatalogoRequisito::class);
    }

    /** @return BelongsTo<FuenteRegulatoria, $this> */
    public function fuenteRegulatoria(): BelongsTo
    {
        return $this->belongsTo(FuenteRegulatoria::class);
    }

    /** @return HasMany<RequisitoRoadmap, $this> */
    public function requisitosRoadmap(): HasMany
    {
        return $this->hasMany(RequisitoRoadmap::class);
    }
}
