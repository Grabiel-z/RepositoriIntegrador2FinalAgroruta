<?php

namespace App\Observers;

use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Services\Seguimiento\AvisosVigencia;

class VigenciaDocumentoObserver
{
    public function saved(DocumentoRequisito|DocumentoCertificacion|Certificacion $documento): void
    {
        $this->invalidar($documento);
    }

    public function deleted(DocumentoRequisito|DocumentoCertificacion|Certificacion $documento): void
    {
        $this->invalidar($documento);
    }

    private function invalidar(DocumentoRequisito|DocumentoCertificacion|Certificacion $documento): void
    {
        if ($documento instanceof Certificacion) {
            app(AvisosVigencia::class)->invalidarDocumento('certificacion-'.$documento->id);

            return;
        }
        app(AvisosVigencia::class)->invalidarDocumento('documento-'.($documento instanceof DocumentoRequisito ? 'requisito-' : 'certificacion-').$documento->id);
    }
}
