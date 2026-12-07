<?php

namespace App\Services\Soporte;

use App\Models\AdjuntoSoporte;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Services\Monitoreo\Observabilidad;
use App\Services\Seguimiento\ArchivosExpediente;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdjuntosSoporte
{
    public function guardar(User $actor, SolicitudSoporte $caso, UploadedFile $archivo, string $operacion): AdjuntoSoporte
    {
        $anterior = AdjuntoSoporte::where('solicitud_soporte_id', $caso->id)->where('operacion', $operacion)->first();
        if ($anterior) {
            return $anterior;
        }
        if ($caso->documentos()->whereNull('revocado_en')->count() >= 3) {
            throw ValidationException::withMessages(['archivos' => 'Puedes compartir hasta tres documentos por caso.']);
        }
        $requisitos = DocumentoRequisito::where('user_id', $actor->id);
        $certificados = DocumentoCertificacion::where('user_id', $actor->id);
        $adjuntos = AdjuntoSoporte::where('user_id', $actor->id);
        $cantidad = $requisitos->count() + $certificados->count() + $adjuntos->count() + 1;
        $bytes = (int) $requisitos->sum('tamano_bytes') + (int) $certificados->sum('tamano_bytes') + (int) $adjuntos->sum('tamano_bytes') + $archivo->getSize();
        foreach (['max_archivos_por_usuario' => $cantidad, 'max_bytes_por_usuario' => $bytes] as $clave => $valor) {
            $maximo = (int) config('expediente.'.$clave);
            if ($maximo > 0 && $valor > $maximo) {
                throw ValidationException::withMessages(['archivos' => 'Se alcanzó el espacio o número de archivos disponible para tu cuenta.']);
            }
        }
        $ruta = $archivo->store("expedientes/{$actor->id}/soporte/{$caso->id}", 'local');
        if (! is_string($ruta)) {
            throw ValidationException::withMessages(['archivos' => 'No se pudo guardar el archivo. Reintenta.']);
        }
        try {
            $adjunto = AdjuntoSoporte::create([
                'user_id' => $actor->id, 'solicitud_soporte_id' => $caso->id, 'operacion' => $operacion,
                'nombre_original' => ArchivosExpediente::normalizarNombre($archivo->getClientOriginalName()), 'ruta_archivo' => $ruta,
                'mime_type' => $archivo->getMimeType() ?? 'application/octet-stream', 'tamano_bytes' => $archivo->getSize(),
            ]);
            $caso->documentos()->create([
                'tipo_documento' => 'adjunto', 'documento_id_original' => $adjunto->id,
                'adjunto_soporte_id' => $adjunto->id, 'nombre_snapshot' => $adjunto->nombre_original,
                'compartido_por' => $actor->id, 'compartido_en' => now(),
            ]);

            app(Observabilidad::class)->archivo('upload', (int) $adjunto->tamano_bytes);

            return $adjunto;
        } catch (Throwable $error) {
            Storage::disk('local')->delete($ruta);
            throw $error;
        }
    }
}
