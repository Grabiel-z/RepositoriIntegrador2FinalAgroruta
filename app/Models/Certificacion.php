<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $fecha_emision
 * @property Carbon|null $fecha_vencimiento
 */
#[Fillable([
    'archivado_en', 'organizacion_productora_id', 'predio_id', 'codigo', 'nombre', 'estado',
    'entidad_certificadora', 'numero_certificado', 'fecha_emision',
    'fecha_vencimiento', 'exigida_por_comprador', 'alcance',
])]
class Certificacion extends Model
{
    /** The Spanish table name does not match Laravel's English pluralization. */
    protected $table = 'certificaciones';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'archivado_en' => 'datetime',
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'exigida_por_comprador' => 'boolean',
            'alcance' => 'array',
        ];
    }

    /** @return BelongsTo<OrganizacionProductora, $this> */
    public function organizacionProductora(): BelongsTo
    {
        return $this->belongsTo(OrganizacionProductora::class);
    }

    /** @return BelongsTo<Predio, $this> */
    public function predio(): BelongsTo
    {
        return $this->belongsTo(Predio::class);
    }

    /** @return HasMany<PasoCertificacion, $this> */
    public function pasos(): HasMany
    {
        return $this->hasMany(PasoCertificacion::class)->orderBy('orden');
    }
}
