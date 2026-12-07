<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['codigo', 'nombre', 'categoria', 'activo'])]
class CatalogoRequisito extends Model
{
    protected $table = 'catalogo_requisitos';

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return HasMany<VersionRequisito, $this> */
    public function versiones(): HasMany
    {
        return $this->hasMany(VersionRequisito::class);
    }
}
