<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $fecha_documento
 * @property Carbon|null $fecha_vencimiento
 */
#[Fillable([
    'paso_certificacion_id', 'user_id', 'titulo', 'tipo_documento_codigo',
    'nombre_original', 'ruta_archivo', 'mime_type', 'tamano_bytes',
    'fecha_documento', 'fecha_vencimiento', 'sin_vencimiento',
])]
class DocumentoCertificacion extends Model
{
    protected $table = 'documentos_certificacion';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sin_vencimiento' => 'boolean', 'fecha_documento' => 'date', 'fecha_vencimiento' => 'date'];
    }

    /** @return BelongsTo<PasoCertificacion, $this> */
    public function pasoCertificacion(): BelongsTo
    {
        return $this->belongsTo(PasoCertificacion::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
