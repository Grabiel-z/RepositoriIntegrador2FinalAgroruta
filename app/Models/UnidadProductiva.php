<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'nombre', 'departamento', 'provincia', 'distrito'])]
class UnidadProductiva extends Model
{
    protected $table = 'unidades_productivas';

    /** @return HasMany<CultivoCampana, $this> */
    public function cultivos(): HasMany
    {
        return $this->hasMany(CultivoCampana::class);
    }
}
