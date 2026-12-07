<?php

namespace App\Http\Controllers;

use App\Models\DocumentoRequisito;
use App\Models\RequisitoRoadmap;
use App\Services\Almacenamiento\LimpiezaArchivosPendientes;
use App\Services\Seguimiento\ArchivosExpediente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoRequisitoController extends Controller
{
    public function store(Request $request, RequisitoRoadmap $requisito): RedirectResponse
    {
        $this->authorizeRequirement($request, $requisito);

        $validated = $request->validate(ArchivosExpediente::reglas());
        app(ArchivosExpediente::class)->guardar($request->user(), $requisito, $request->file('archivo'), $validated);

        return back()->with('success', 'Documento guardado en este paso. Recuerda confirmar los requisitos con la entidad correspondiente.');
    }

    public function download(Request $request, DocumentoRequisito $documento): StreamedResponse
    {
        $documento->loadMissing('requisitoRoadmap.predio');
        $this->authorizeDocument($request, $documento);

        abort_unless(Storage::disk('local')->exists($documento->ruta_archivo), 404);

        return ArchivosExpediente::descargar($documento->ruta_archivo, $documento->nombre_original);
    }

    public function destroy(Request $request, DocumentoRequisito $documento, LimpiezaArchivosPendientes $limpieza): RedirectResponse
    {
        $documento->loadMissing('requisitoRoadmap.predio');
        $this->authorizeDocument($request, $documento);

        $ids = DB::transaction(function () use ($documento, $limpieza): array {
            $pendientes = $limpieza->registrar([$documento->ruta_archivo]);
            $documento->delete();

            return $pendientes;
        });
        $limpieza->procesar($ids);

        return back()->with('success', 'Documento eliminado de tu organización.');
    }

    private function authorizeRequirement(Request $request, RequisitoRoadmap $requisito): void
    {
        $requisito->loadMissing('predio');

        abort_unless($requisito->predio?->user_id === $request->user()->id, 403);
    }

    private function authorizeDocument(Request $request, DocumentoRequisito $documento): void
    {
        abort_unless($documento->user_id === $request->user()->id
            && $documento->requisitoRoadmap->predio?->user_id === $request->user()->id, 403);
    }
}
