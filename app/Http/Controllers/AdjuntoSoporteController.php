<?php

namespace App\Http\Controllers;

use App\Models\AdjuntoSoporte;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Services\Seguimiento\ArchivosExpediente;
use App\Services\Soporte\AdjuntosSoporte;
use App\Services\Soporte\AtencionSoporte;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdjuntoSoporteController extends Controller
{
    public function store(Request $request, SolicitudSoporte $solicitud, AtencionSoporte $atencion, AdjuntosSoporte $adjuntos): RedirectResponse
    {
        abort_unless(Gate::allows('share', $solicitud), 404);
        $datos = $request->validate([
            'revision' => ['required', 'integer'], 'operacion' => ['required', 'uuid'],
            'archivos' => ['required', 'array', 'min:1', 'max:3'],
            'archivos.*' => ArchivosExpediente::reglas()['archivo'], 'consentimiento' => ['required', 'accepted'],
        ]);
        $guardados = [];
        try {
            DB::transaction(function () use ($request, $solicitud, $datos, $atencion, $adjuntos, &$guardados): void {
                User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $caso = SolicitudSoporte::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
                abort_unless(Gate::allows('share', $caso), 404);
                if (AdjuntoSoporte::where('solicitud_soporte_id', $caso->id)->where('operacion', 'like', $datos['operacion'].'-%')->exists()) {
                    return;
                }
                $caso = $atencion->bloquear($request->user(), $caso, (int) $datos['revision']);
                $nombres = [];
                foreach ($datos['archivos'] as $indice => $archivo) {
                    $adjunto = $adjuntos->guardar($request->user(), $caso, $archivo, $datos['operacion'].'-'.$indice);
                    $guardados[] = $adjunto->ruta_archivo;
                    $nombres[] = $adjunto->nombre_original;
                }
                $cantidad = count($nombres);
                $etiqueta = $cantidad === 1 ? 'Se adjuntó 1 documento' : "Se adjuntaron {$cantidad} documentos";
                $caso->mensajes()->create([
                    'autor_id' => $request->user()->id,
                    'cuerpo' => $etiqueta.': '.implode(', ', $nombres),
                    'identificador_envio' => $datos['operacion'],
                ]);
                // Si el caso estaba esperando información del agricultor, aportar documentos
                // reanuda la atención sin resolver ni cerrar la consulta.
                if ($caso->estado === 'esperando_agricultor') {
                    $caso->estado = 'en_atencion';
                }
                $atencion->evento($request->user(), $caso, 'Documentos adjuntados', ['estado' => $caso->estado]);
                $atencion->tocar($caso);

                $asesorId = $caso->asesor_id;
                $casoId = $caso->id;
                $codigo = $caso->codigo;
                if ($asesorId !== null) {
                    DB::afterCommit(function () use ($atencion, $asesorId, $casoId, $codigo, $cantidad): void {
                        $texto = $cantidad === 1
                            ? 'El agricultor adjuntó un documento nuevo.'
                            : "El agricultor adjuntó {$cantidad} documentos nuevos.";
                        $atencion->avisarDestinatario(User::find($asesorId), $casoId, $codigo, $texto);
                    });
                }
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($guardados);
            throw $error;
        }

        return back()->with('success', 'Documentos guardados y compartidos en esta consulta.');
    }

    public function download(Request $request, AdjuntoSoporte $adjunto): StreamedResponse
    {
        abort_unless($adjunto->user_id === $request->user()->id, 404);
        abort_unless(Storage::disk('local')->exists($adjunto->ruta_archivo), 404);

        return ArchivosExpediente::descargar($adjunto->ruta_archivo, $adjunto->nombre_original);
    }
}
