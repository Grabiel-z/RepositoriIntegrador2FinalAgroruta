<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property array<int, array{codigo: string, nombre: string}>|null $documentos_esperados */
#[Fillable(['certificacion_id', 'codigo', 'nombre', 'descripcion', 'orden', 'estado', 'documentos_esperados', 'fuentes', 'exclusiones', 'dependencias'])]
class PasoCertificacion extends Model
{
    protected $attributes = ['estado' => 'por_organizar'];

    protected $table = 'pasos_certificacion';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['documentos_esperados' => 'array', 'fuentes' => 'array', 'exclusiones' => 'array', 'dependencias' => 'array'];
    }

    /** @return BelongsTo<Certificacion, $this> */
    public function certificacion(): BelongsTo
    {
        return $this->belongsTo(Certificacion::class);
    }

    /** @return HasMany<DocumentoCertificacion, $this> */
    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoCertificacion::class);
    }
}
