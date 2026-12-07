<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['adjunto_soporte_id', 'solicitud_soporte_id', 'documento_requisito_id', 'documento_certificacion_id', 'tipo_documento', 'documento_id_original', 'nombre_snapshot', 'compartido_por', 'compartido_en', 'revocado_en', 'motivo_revocacion'])]
class DocumentoCompartidoSoporte extends Model
{
    protected $table = 'documentos_compartidos_soporte';

    protected function casts(): array
    {
        return ['compartido_en' => 'datetime', 'revocado_en' => 'datetime'];
    }

    /** @return BelongsTo<DocumentoRequisito, $this> */
    public function documentoRequisito(): BelongsTo
    {
        return $this->belongsTo(DocumentoRequisito::class);
    }

    /** @return BelongsTo<DocumentoCertificacion, $this> */
    public function documentoCertificacion(): BelongsTo
    {
        return $this->belongsTo(DocumentoCertificacion::class);
    }

    /** @return BelongsTo<AdjuntoSoporte, $this> */
    public function adjuntoSoporte(): BelongsTo
    {
        return $this->belongsTo(AdjuntoSoporte::class);
    }

    public function archivo(): DocumentoRequisito|DocumentoCertificacion|AdjuntoSoporte|null
    {
        return match ($this->tipo_documento) {
            'requisito' => $this->documentoRequisito,
            'certificacion' => $this->documentoCertificacion,
            'adjunto' => $this->adjuntoSoporte,
            default => null,
        };
    }
}
