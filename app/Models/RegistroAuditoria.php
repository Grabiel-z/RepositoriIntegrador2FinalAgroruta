<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['actor_id', 'accion', 'recurso_tipo', 'recurso_id', 'datos'])]
class RegistroAuditoria extends Model
{
    protected $table = 'registros_auditoria';

    protected function casts(): array
    {
        return ['datos' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @param array<string,mixed> $datos */
    public static function registrar(?User $actor, string $accion, ?Model $recurso = null, array $datos = []): void
    {
        self::create(['actor_id' => $actor?->id, 'accion' => $accion, 'recurso_tipo' => $recurso?->getMorphClass(), 'recurso_id' => $recurso?->getKey(), 'datos' => $datos]);
    }
}
