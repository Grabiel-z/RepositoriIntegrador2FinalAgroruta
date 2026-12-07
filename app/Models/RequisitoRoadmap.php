<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $predio_id
 * @property int|null $version_requisito_id
 * @property string $codigo_tramite
 * @property string $nombre
 * @property string $categoria
 * @property string $estado
 * @property bool $visible_en_roadmap
 * @property string|null $dependencia_codigo
 * @property Carbon|null $fecha_limite
 * @property float $costo_calculado
 * @property string|null $documento_adjunto
 * @property array<string, mixed>|null $origen_regla
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'predio_id',
    'version_requisito_id',
    'codigo_tramite',
    'nombre',
    'categoria',
    'estado',
    'visible_en_roadmap',
    'dependencia_codigo',
    'dependencias',
    'fecha_limite',
    'costo_calculado',
    'documento_adjunto',
    'origen_regla',
])]
class RequisitoRoadmap extends Model
{
    protected $attributes = ['estado' => 'en_proceso'];

    /**
     * @var string
     */
    protected $table = 'requisitos_roadmap';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_limite' => 'date',
            'costo_calculado' => 'decimal:2',
            'origen_regla' => 'array',
            'dependencias' => 'array',
            'visible_en_roadmap' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Predio, $this>
     */
    public function predio(): BelongsTo
    {
        return $this->belongsTo(Predio::class);
    }

    /** @return BelongsTo<VersionRequisito, $this> */
    public function versionRequisito(): BelongsTo
    {
        return $this->belongsTo(VersionRequisito::class);
    }

    /** @return HasMany<DocumentoRequisito, $this> */
    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoRequisito::class);
    }

    /**
     * Calcula la tasa oficial del TUPA SNS-024 (Procedimiento N° 24 SENASA).
     * Tarifa base fija: S/ 115.50 + Variable: S/ 25.00 por hectárea.
     * Código de tributo oficial Banco de la Nación: 0422.
     *
     * @return array{hectareas: float, tarifa_base: float, costo_hectarea: float, costo_variable: float, monto_total: float, codigo_tributo: string}
     */
    public static function calcularTupaSns024(float $hectareas): array
    {
        $tarifaBase = 115.50;
        $costoHectarea = 25.00;
        $costoVariable = round($hectareas * $costoHectarea, 2);
        $montoTotal = round($tarifaBase + $costoVariable, 2);

        return [
            'hectareas' => $hectareas,
            'tarifa_base' => $tarifaBase,
            'costo_hectarea' => $costoHectarea,
            'costo_variable' => $costoVariable,
            'monto_total' => $montoTotal,
            'codigo_tributo' => '0422',
        ];
    }
}
