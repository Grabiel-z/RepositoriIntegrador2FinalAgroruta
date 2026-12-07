<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Archivo privado que el productor organiza para un paso de su ruta.
 * AgroRuta no interpreta este registro como una aprobación institucional.
 *
 * @property int $id
 * @property int $requisito_roadmap_id
 * @property int $user_id
 * @property string|null $titulo
 * @property string|null $tipo_documento_codigo
 * @property string $nombre_original
 * @property string $ruta_archivo
 * @property string $mime_type
 * @property int $tamano_bytes
 * @property Carbon|null $fecha_documento
 * @property Carbon|null $fecha_vencimiento
 */
#[Fillable([
    'requisito_roadmap_id',
    'user_id',
    'titulo',
    'tipo_documento_codigo',
    'nombre_original',
    'ruta_archivo',
    'mime_type',
    'tamano_bytes',
    'fecha_documento',
    'fecha_vencimiento', 'sin_vencimiento',
])]
class DocumentoRequisito extends Model
{
    protected $table = 'documentos_requisito';

    protected function casts(): array
    {
        return [
            'sin_vencimiento' => 'boolean',
            'fecha_documento' => 'date',
            'fecha_vencimiento' => 'date',
        ];
    }

    /** @return BelongsTo<RequisitoRoadmap, $this> */
    public function requisitoRoadmap(): BelongsTo
    {
        return $this->belongsTo(RequisitoRoadmap::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
