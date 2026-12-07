<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['unidad_productiva_id', 'cultivo', 'variedad', 'campana'])]
class CultivoCampana extends Model
{
    protected $table = 'cultivos_campanas';

    /** @return BelongsTo<UnidadProductiva, $this> */
    public function unidadProductiva(): BelongsTo
    {
        return $this->belongsTo(UnidadProductiva::class);
    }

    /** @return HasMany<Predio, $this> */
    public function rutas(): HasMany
    {
        return $this->hasMany(Predio::class);
    }
}
