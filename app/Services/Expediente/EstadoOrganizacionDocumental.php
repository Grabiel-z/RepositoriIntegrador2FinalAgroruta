<?php

namespace App\Services\Expediente;

use App\Models\DocumentoRequisito;
use App\Models\RequisitoRoadmap;
use Illuminate\Support\Collection;

/**
 * Resume el avance de organización de archivos de un paso.
 *
 * Este estado solo describe el expediente privado del productor. No acredita
 * que SENASA, VUCE o un comprador hayan aceptado la documentación.
 */
class EstadoOrganizacionDocumental
{
    /**
     * @param  Collection<int, DocumentoRequisito>|null  $documentos
     * @return array{estado: string, etiqueta: string, total_documentos: int, documentos_relacionados: int, total_lista: int, mensaje: string}
     */
    public function paraRequisito(RequisitoRoadmap $requisito, ?Collection $documentos = null): array
    {
        /** @var Collection<int, DocumentoRequisito> $archivos */
        $archivos = $documentos ?? $requisito->documentos;
        $checklist = $this->checklistDel($requisito);
        $codigosLista = collect($checklist)
            ->pluck('codigo')
            ->filter(fn (mixed $codigo): bool => is_string($codigo) && $codigo !== '')
            ->unique()
            ->values();

        $codigosGuardados = $archivos
            ->pluck('tipo_documento_codigo')
            ->filter(fn (mixed $codigo): bool => is_string($codigo) && $codigo !== '')
            ->unique();
        $relacionados = $codigosLista->intersect($codigosGuardados)->count();
        $total = $archivos->count();

        if ($total === 0) {
            return $this->resultado('sin_archivos', 'Sin archivos', $total, $relacionados, $codigosLista->count(), 'Aún no guardaste archivos para este paso.');
        }

        if ($codigosLista->isNotEmpty() && $relacionados < $codigosLista->count()) {
            return $this->resultado('en_proceso', 'En proceso', $total, $relacionados, $codigosLista->count(), sprintf('%d de %d tipos de documento de la lista están organizados.', $relacionados, $codigosLista->count()));
        }

        return $this->resultado('documentos_guardados', 'Documentos guardados', $total, $relacionados, $codigosLista->count(), 'Los archivos de tu lista están organizados. Su aceptación debe confirmarse con la entidad correspondiente.');
    }

    /** @return array<int, array<string, mixed>> */
    private function checklistDel(RequisitoRoadmap $requisito): array
    {
        $desdeVersion = $requisito->versionRequisito?->documentos_organizacion;

        if (is_array($desdeVersion)) {
            return $desdeVersion;
        }

        $desdeCaptura = data_get($requisito->origen_regla, 'documentos_organizacion', []);

        return is_array($desdeCaptura) ? $desdeCaptura : [];
    }

    /**
     * @return array{estado: string, etiqueta: string, total_documentos: int, documentos_relacionados: int, total_lista: int, mensaje: string}
     */
    private function resultado(string $estado, string $etiqueta, int $total, int $relacionados, int $totalLista, string $mensaje): array
    {
        return [
            'estado' => $estado,
            'etiqueta' => $etiqueta,
            'total_documentos' => $total,
            'documentos_relacionados' => $relacionados,
            'total_lista' => $totalLista,
            'mensaje' => $mensaje,
        ];
    }
}
