<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property array<string, mixed>|null $datos */
#[Fillable(['solicitud_soporte_id', 'actor_id', 'tipo', 'datos'])]
class EventoSoporte extends Model
{
    protected $table = 'eventos_soporte';

    protected function casts(): array
    {
        return ['datos' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
