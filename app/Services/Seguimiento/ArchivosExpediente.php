<?php

namespace App\Services\Seguimiento;

use App\Models\AdjuntoSoporte;
use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\PasoCertificacion;
use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use App\Services\Monitoreo\Observabilidad;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ArchivosExpediente
{
    /** @var array<string, list<string>> */
    public const MIMES_POR_EXTENSION = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls' => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/CDFV2'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'csv' => ['text/csv', 'text/plain', 'application/csv'],
        'txt' => ['text/plain'],
        'json' => ['application/json', 'text/plain'],
        'geojson' => ['application/geo+json', 'application/json', 'text/plain'],
        'kml' => ['application/vnd.google-earth.kml+xml', 'application/xml', 'text/xml'],
        'kmz' => ['application/vnd.google-earth.kmz', 'application/zip'],
    ];

    /** @return array<string, array<int, mixed>> */
    public static function reglas(): array
    {
        return [
            'archivo' => [
                'required',
                File::types(array_keys(self::MIMES_POR_EXTENSION))->max('15mb'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $tamano = $value->getSize();
                    if ($tamano === false || $tamano < 1) {
                        $fail('El archivo está vacío y no puede subirse.');

                        return;
                    }

                    $nombreSeguro = self::normalizarNombre($value->getClientOriginalName());
                    $extension = strtolower(pathinfo($nombreSeguro, PATHINFO_EXTENSION));
                    $mimesPermitidos = self::MIMES_POR_EXTENSION[$extension] ?? null;

                    if ($mimesPermitidos === null) {
                        $fail('La extensión del archivo no está permitida.');

                        return;
                    }

                    $mimeReal = strtolower((string) ($value->getMimeType() ?? ''));
                    $permitidosNormalizados = array_map('strtolower', $mimesPermitidos);

                    if ($mimeReal === '' || ! in_array($mimeReal, $permitidosNormalizados, true)) {
                        $fail('El contenido del archivo no coincide con su extensión declarada.');
                    }
                },
            ],
            'titulo' => ['nullable', 'string', 'max:100'],
            'tipo_documento_codigo' => ['nullable', 'alpha_dash', 'max:80'],
            'sin_vencimiento' => ['sometimes', 'boolean'],
            'fecha_documento' => ['nullable', 'date'],
            'fecha_vencimiento' => ['nullable', 'date', ...(request()->filled('fecha_documento') ? ['after_or_equal:fecha_documento'] : []), 'prohibited_if:sin_vencimiento,1'],
        ];
    }

    public static function normalizarNombre(string $nombreOriginal): string
    {
        $sinRutas = basename(str_replace('\\', '/', $nombreOriginal));
        $limpio = preg_replace('/[\x00-\x1F\x7F]+/u', '', $sinRutas) ?? '';
        $limpio = preg_replace('/\s+/u', ' ', trim($limpio)) ?? '';
        $limpio = ltrim($limpio, '. ');

        if ($limpio === '') {
            return 'documento';
        }

        if (mb_strlen($limpio) <= 180) {
            return $limpio;
        }

        $extension = pathinfo($limpio, PATHINFO_EXTENSION);
        $base = pathinfo($limpio, PATHINFO_FILENAME);

        if ($extension !== '' && mb_strlen($extension) <= 16) {
            $maxBase = max(1, 180 - mb_strlen($extension) - 1);

            return rtrim(mb_substr($base, 0, $maxBase), '. ').'.'.$extension;
        }

        return mb_substr($limpio, 0, 180);
    }

    public static function descargar(string $ruta, string $nombreOriginal): StreamedResponse
    {
        $bytes = Storage::disk('local')->exists($ruta) ? (int) Storage::disk('local')->size($ruta) : 0;
        app(Observabilidad::class)->archivo('download', $bytes);

        return Storage::disk('local')->download(
            $ruta,
            self::normalizarNombre($nombreOriginal),
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        );
    }

    /** @param array<string, mixed> $datos */
    public function guardar(User $actor, RequisitoRoadmap|PasoCertificacion $destino, UploadedFile $archivo, array $datos): DocumentoRequisito|DocumentoCertificacion
    {
        $ruta = null;
        try {
            return DB::transaction(function () use ($actor, $destino, $archivo, $datos, &$ruta): DocumentoRequisito|DocumentoCertificacion {
                $cuenta = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                abort_unless($cuenta->isActive(), 403);
                $esPaso = $destino instanceof PasoCertificacion;
                if ($esPaso) {
                    Certificacion::whereKey($destino->certificacion_id)->lockForUpdate()->firstOrFail();
                }
                $propietario = $esPaso ? $destino->certificacion->organizacionProductora->user_id : $destino->predio?->user_id;
                abort_unless($propietario === $actor->id && $actor->isActive(), 403);
                $predioId = $esPaso ? $destino->certificacion->predio_id : $destino->predio_id;
                $requisitos = DocumentoRequisito::where('user_id', $actor->id);
                $pasos = DocumentoCertificacion::where('user_id', $actor->id);
                $adjuntos = AdjuntoSoporte::where('user_id', $actor->id);
                $this->limite($requisitos->count() + $pasos->count() + $adjuntos->count() + 1, 'max_archivos_por_usuario');
                $this->limite((int) $requisitos->sum('tamano_bytes') + (int) $pasos->sum('tamano_bytes') + (int) $adjuntos->sum('tamano_bytes') + $archivo->getSize(), 'max_bytes_por_usuario');
                $this->limite($destino->documentos()->count() + 1, 'max_archivos_por_paso');
                if ($predioId) {
                    $perfil = Predio::findOrFail($predioId);
                    $unidadId = $perfil->cultivoCampana?->unidad_productiva_id;
                    $perfiles = $unidadId ? Predio::where('user_id', $actor->id)->whereHas('cultivoCampana', fn ($q) => $q->where('unidad_productiva_id', $unidadId))->pluck('id')->all() : [$predioId];
                    $r = DocumentoRequisito::whereHas('requisitoRoadmap', fn ($q) => $q->whereIn('predio_id', $perfiles));
                    $p = DocumentoCertificacion::whereHas('pasoCertificacion.certificacion', fn ($q) => $q->whereIn('predio_id', $perfiles));
                    $this->limite($r->count() + $p->count() + 1, 'max_archivos_por_predio');
                    $this->limite((int) $r->sum('tamano_bytes') + (int) $p->sum('tamano_bytes') + $archivo->getSize(), 'max_bytes_por_predio');
                }
                $ruta = $archivo->store("expedientes/{$actor->id}/".($esPaso ? 'certificaciones' : 'requisitos')."/{$destino->id}", 'local');
                if (! is_string($ruta)) {
                    throw ValidationException::withMessages(['archivo' => 'No se pudo guardar el archivo. Puedes reintentarlo.']);
                }
                $campos = [
                    'user_id' => $actor->id, 'titulo' => $datos['titulo'] ?? null, 'tipo_documento_codigo' => $datos['tipo_documento_codigo'] ?? null,
                    'nombre_original' => self::normalizarNombre($archivo->getClientOriginalName()), 'ruta_archivo' => $ruta, 'mime_type' => $archivo->getMimeType() ?? 'application/octet-stream',
                    'tamano_bytes' => $archivo->getSize(), 'sin_vencimiento' => $datos['sin_vencimiento'] ?? false, 'fecha_documento' => $datos['fecha_documento'] ?? null, 'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? null,
                ];
                $documento = $esPaso ? DocumentoCertificacion::create(['paso_certificacion_id' => $destino->id, ...$campos]) : DocumentoRequisito::create(['requisito_roadmap_id' => $destino->id, ...$campos]);
                if ($esPaso) {
                    $destino->forceFill(['estado' => 'en_proceso'])->save();
                    if (in_array($destino->certificacion->estado, ['en_preparacion', 'listo_para_auditoria'], true)) {
                        $destino->certificacion->update(['estado' => 'en_preparacion']);
                    }
                }

                app(Observabilidad::class)->archivo('upload', (int) $documento->tamano_bytes);

                return $documento;
            });
        } catch (Throwable $error) {
            if (is_string($ruta)) {
                Storage::disk('local')->delete($ruta);
            }
            throw $error;
        }
    }

    private function limite(int $valor, string $clave): void
    {
        $maximo = (int) config('expediente.'.$clave);
        if ($maximo > 0 && $valor > $maximo) {
            throw ValidationException::withMessages(['archivo' => 'Se alcanzó el límite de archivos o espacio disponible.']);
        }
    }
}
