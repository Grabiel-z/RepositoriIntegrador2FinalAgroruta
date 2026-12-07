<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'nombre', 'tipo', 'ruc', 'representante_legal', 'cantidad_miembros'])]
class OrganizacionProductora extends Model
{
    protected $table = 'organizaciones_productoras';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Certificacion, $this> */
    public function certificaciones(): HasMany
    {
        return $this->hasMany(Certificacion::class);
    }
}
