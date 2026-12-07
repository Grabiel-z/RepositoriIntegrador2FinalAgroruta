<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $user_id
 * @property string $nombre_original
 * @property string $ruta_archivo
 * @property int $tamano_bytes
 */
#[Fillable(['user_id', 'solicitud_soporte_id', 'operacion', 'nombre_original', 'ruta_archivo', 'mime_type', 'tamano_bytes'])]
class AdjuntoSoporte extends Model
{
    protected $table = 'adjuntos_soporte';
}
