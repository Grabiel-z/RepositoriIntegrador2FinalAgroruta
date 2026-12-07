<?php

namespace App\Http\Controllers;

use App\Models\RequisitoRoadmap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RequisitoController extends Controller
{
    /**
     * Display the specified requirement details and interactive TUPA calculator.
     */
    public function show(int $id): Response
    {
        $requisito = RequisitoRoadmap::with(['predio', 'versionRequisito'])->findOrFail($id);

        if ($requisito->predio && $requisito->predio->user_id !== auth()->id()) {
            abort(403, 'Acceso denegado: No tienes autorización para consultar expedientes ni requisitos de otros predios.');
        }

        // Los roadmaps creados antes de estas guías mantienen su expediente,
        // pero reciben textos de organización desde la misma versión de regla.
        $origenRegla = $requisito->origen_regla ?? [];
        if (empty($origenRegla['documentos_organizacion']) && $requisito->versionRequisito?->documentos_organizacion) {
            // Los archivos guardados conservan su vínculo propio. Esta lista
            // solo es la guía vigente de qué conviene organizar en el paso.
            $origenRegla['documentos_organizacion'] = $requisito->versionRequisito->documentos_organizacion;
        }
        if ($requisito->versionRequisito?->instruccion_productor) {
            // La guía puede mejorar sin alterar el expediente ni los archivos
            // que el productor ya guardó. Se preserva el texto de la captura
            // original y se completan campos nuevos como la guía centralizada.
            $origenRegla['instruccion_productor'] = array_replace(
                $requisito->versionRequisito->instruccion_productor,
                $origenRegla['instruccion_productor'] ?? [],
            );
        }
        $requisito->origen_regla = $origenRegla;
        $version = $requisito->versionRequisito;
        if ($version && ($version->estado_catalogo === 'deshabilitado' || $version->fuenteRegulatoria->estado_revision !== 'vigente' || $version->fuenteRegulatoria->vigente_hasta?->copy()->endOfDay()->isPast())) {
            $origenRegla['advertencias'][] = 'La versión o fuente utilizada en esta ruta requiere revisión. Se conserva tu expediente; consulta la orientación actual antes de continuar.';
            $requisito->origen_regla = $origenRegla;
        }

        // No se presenta como plazo una fecha que fue calculada por el
        // prototipo y no proviene de una fuente ni de un hito del trámite.
        $requisito->fecha_limite = null;

        $dependenciaNombre = $requisito->dependencia_codigo === null
            ? null
            : $requisito->predio?->requisitos()
                ->where('codigo_tramite', $requisito->dependencia_codigo)
                ->value('nombre');

        $documentos = $requisito->documentos()
            ->latest()
            ->get()
            ->map(fn ($documento): array => [
                'id' => $documento->id,
                'titulo' => $documento->titulo,
                'tipo_documento_codigo' => $documento->tipo_documento_codigo,
                'nombre_original' => $documento->nombre_original,
                'mime_type' => $documento->mime_type,
                'tamano_bytes' => $documento->tamano_bytes,
                'fecha_documento' => $documento->fecha_documento?->toDateString(),
                'fecha_vencimiento' => $documento->fecha_vencimiento?->toDateString(),
                'created_at' => $documento->created_at?->toDateString(),
            ])
            ->values();

        $requisito->unsetRelation('versionRequisito');

        return Inertia::render('requisitos/show', [
            'requisito' => $requisito,
            'predio' => $requisito->predio,
            'documentos' => $documentos,
            'dependencia_nombre' => $dependenciaNombre,
        ]);
    }

    /**
     * Endpoint API/Web para calcular la tasa oficial TUPA SNS-024 (Procedimiento N° 24 SENASA).
     */
    public function calcularTupa(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'hectareas' => ['required', 'numeric', 'min:0.01', 'max:9999.99'],
        ]);

        $resultado = RequisitoRoadmap::calcularTupaSns024((float) $validated['hectareas']);

        return response()->json($resultado);
    }
}
