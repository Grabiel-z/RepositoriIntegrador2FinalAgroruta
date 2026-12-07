<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $nombre_unidad
 * @property string $cultivo
 * @property string|null $nombre_cientifico
 * @property string $variedad
 * @property string $presentacion
 * @property string $uso_producto
 * @property float $hectareas
 * @property string $departamento
 * @property string $provincia
 * @property string $distrito
 * @property string $mercado_destino
 * @property string|null $pais_destino_codigo
 * @property string|null $perfil_comprador_codigo
 * @property string $perfil_comprador
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'cultivo_campana_id', 'perfil_anterior_id', 'archivado_en', 'operacion',
    'user_id',
    'nombre_unidad',
    'cultivo',
    'nombre_cientifico',
    'variedad',
    'presentacion',
    'uso_producto',
    'hectareas',
    'departamento',
    'provincia',
    'distrito',
    'mercado_destino',
    'pais_origen_codigo',
    'pais_destino_codigo',
    'partida_arancelaria',
    'campana',
    'perfil_comprador',
    'perfil_comprador_codigo',
])]
class Predio extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hectareas' => 'decimal:2',
            'archivado_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<CultivoCampana, $this> */
    public function cultivoCampana(): BelongsTo
    {
        return $this->belongsTo(CultivoCampana::class);
    }

    /** @return HasMany<Certificacion, $this> */
    public function certificaciones(): HasMany
    {
        return $this->hasMany(Certificacion::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<RequisitoRoadmap, $this>
     */
    public function requisitos(): HasMany
    {
        return $this->hasMany(RequisitoRoadmap::class);
    }
}
