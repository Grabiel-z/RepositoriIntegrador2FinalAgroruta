<?php

namespace App\Http\Controllers;

use App\Models\DocumentoCertificacion;
use App\Models\PasoCertificacion;
use App\Services\Almacenamiento\LimpiezaArchivosPendientes;
use App\Services\Seguimiento\ArchivosExpediente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoCertificacionController extends Controller
{
    public function store(Request $request, PasoCertificacion $paso): RedirectResponse
    {
        $this->authorizePaso($request, $paso);
        $validated = $request->validate(ArchivosExpediente::reglas());
        app(ArchivosExpediente::class)->guardar($request->user(), $paso, $request->file('archivo'), $validated);

        return back()->with('success', 'Documento guardado de forma privada en este paso.');
    }

    public function download(Request $request, DocumentoCertificacion $documento): StreamedResponse
    {
        $documento->loadMissing('pasoCertificacion.certificacion.organizacionProductora');
        $this->authorizeDocumento($request, $documento);
        abort_unless(Storage::disk('local')->exists($documento->ruta_archivo), 404);

        return ArchivosExpediente::descargar($documento->ruta_archivo, $documento->nombre_original);
    }

    public function destroy(Request $request, DocumentoCertificacion $documento, LimpiezaArchivosPendientes $limpieza): RedirectResponse
    {
        $documento->loadMissing('pasoCertificacion.certificacion.organizacionProductora');
        $this->authorizeDocumento($request, $documento);

        $ids = DB::transaction(function () use ($documento, $limpieza): array {
            $paso = $documento->pasoCertificacion;
            $pendientes = $limpieza->registrar([$documento->ruta_archivo]);
            $documento->delete();
            $paso->update(['estado' => $paso->documentos()->exists() ? 'en_proceso' : 'por_organizar']);
            if (in_array($paso->certificacion->estado, ['en_preparacion', 'listo_para_auditoria'], true)) {
                $paso->certificacion->update(['estado' => 'en_preparacion']);
            }

            return $pendientes;
        });
        $limpieza->procesar($ids);

        return back()->with('success', 'Documento eliminado de esta ruta de certificación.');
    }

    private function authorizePaso(Request $request, PasoCertificacion $paso): void
    {
        $paso->loadMissing('certificacion.organizacionProductora');
        abort_unless($paso->certificacion->organizacionProductora?->user_id === $request->user()->id, 403);
    }

    private function authorizeDocumento(Request $request, DocumentoCertificacion $documento): void
    {
        abort_unless($documento->user_id === $request->user()->id
            && $documento->pasoCertificacion->certificacion->organizacionProductora?->user_id === $request->user()->id, 403);
    }
}
