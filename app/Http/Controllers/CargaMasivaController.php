<?php

namespace App\Http\Controllers;

use App\Models\Certificacion;
use App\Models\PasoCertificacion;
use App\Models\User;
use App\Services\Seguimiento\ArchivosExpediente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CargaMasivaController extends Controller
{
    public function crear(Request $request, Certificacion $certificacion): JsonResponse
    {
        abort_unless($certificacion->organizacionProductora->user_id === $request->user()->id, 403);
        $datos = $request->validate(['operacion' => ['required', 'uuid']]);
        $fila = DB::transaction(function () use ($request, $certificacion, $datos): object {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $fila = DB::table('lotes_carga')->where('user_id', $request->user()->id)->where('operacion', $datos['operacion'])->first();
            if ($fila) {
                abort_unless($fila->certificacion_id === $certificacion->id, 409);

                return $fila;
            }
            $id = (string) Str::uuid();
            DB::table('lotes_carga')->insert(['id' => $id, 'operacion' => $datos['operacion'], 'user_id' => $request->user()->id, 'certificacion_id' => $certificacion->id, 'created_at' => now(), 'updated_at' => now()]);

            return DB::table('lotes_carga')->where('id', $id)->firstOrFail();
        });

        return response()->json(['id' => $fila->id]);
    }

    private function lote(Request $request, string $id): \stdClass
    {
        $lote = DB::table('lotes_carga')->where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        abort_unless(Certificacion::findOrFail((int) $lote->certificacion_id)->organizacionProductora->user_id === $request->user()->id, 403);

        return $lote;
    }

    public function estado(Request $request, string $lote): JsonResponse
    {
        $this->lote($request, $lote);

        return response()->json(['id' => $lote, 'items' => DB::table('items_carga')->where('lote_id', $lote)->get(['id', 'operacion', 'paso_certificacion_id', 'documento_certificacion_id', 'estado', 'error'])]);
    }

    public function subir(Request $request, string $lote, ArchivosExpediente $archivos): JsonResponse
    {
        $cabecera = $this->lote($request, $lote);
        $datos = $request->validate(['operacion' => ['required', 'uuid'], 'paso_id' => ['required', 'integer'], ...ArchivosExpediente::reglas()]);
        $paso = PasoCertificacion::where('certificacion_id', $cabecera->certificacion_id)->findOrFail((int) $datos['paso_id']);
        DB::transaction(function () use ($lote, $datos, $paso): void {
            DB::table('lotes_carga')->where('id', $lote)->lockForUpdate()->firstOrFail();
            $item = DB::table('items_carga')->where('lote_id', $lote)->where('operacion', $datos['operacion'])->first();
            if ($item) {
                if (in_array($item->estado, ['guardado', 'cancelado'], true)) {
                    abort_unless($item->paso_certificacion_id === $paso->id, 409);

                    return;
                }
                DB::table('items_carga')->where('id', $item->id)->update(['paso_certificacion_id' => $paso->id, 'metadatos' => json_encode(array_diff_key($datos, ['archivo' => true]), JSON_THROW_ON_ERROR), 'updated_at' => now()]);

                return;
            }
            if (DB::table('items_carga')->where('lote_id', $lote)->count() >= (int) config('seguimiento.archivos_lote')) {
                throw ValidationException::withMessages(['archivo' => 'El lote alcanzó el límite de archivos. Inicia otro lote.']);
            }
            DB::table('items_carga')->insert(['id' => (string) Str::uuid(), 'lote_id' => $lote, 'operacion' => $datos['operacion'], 'paso_certificacion_id' => $paso->id, 'metadatos' => json_encode(array_diff_key($datos, ['archivo' => true]), JSON_THROW_ON_ERROR), 'estado' => 'pendiente', 'created_at' => now(), 'updated_at' => now()]);
        });
        $guardado = null;
        try {
            $resultado = DB::transaction(function () use ($request, $lote, $datos, $paso, $archivos, &$guardado): array {
                DB::table('lotes_carga')->where('id', $lote)->lockForUpdate()->firstOrFail();
                $item = DB::table('items_carga')->where('lote_id', $lote)->where('operacion', $datos['operacion'])->firstOrFail();
                abort_unless($item->paso_certificacion_id === $paso->id, 409);
                abort_if($item->estado === 'cancelado', 409, 'Este archivo fue cancelado.');
                if ($item->estado === 'guardado') {
                    return ['id' => $item->id, 'estado' => 'guardado', 'documento_id' => $item->documento_certificacion_id];
                }
                DB::table('items_carga')->where('id', $item->id)->update(['estado' => 'subiendo', 'updated_at' => now()]);
                $guardado = $archivos->guardar($request->user(), $paso, $request->file('archivo'), $datos);
                DB::table('items_carga')->where('id', $item->id)->update(['estado' => 'guardado', 'documento_certificacion_id' => $guardado->id, 'error' => null, 'updated_at' => now()]);

                return ['id' => $item->id, 'estado' => 'guardado', 'documento_id' => $guardado->id];
            });

            return response()->json($resultado);
        } catch (Throwable $error) {
            DB::table('items_carga')->where('lote_id', $lote)->where('operacion', $datos['operacion'])->whereNotIn('estado', ['guardado', 'cancelado'])->update(['estado' => 'fallido', 'error' => 'No se guardó el archivo. Revisa los datos y reintenta.', 'updated_at' => now()]);
            if ($guardado !== null) {
                Storage::disk('local')->delete($guardado->ruta_archivo);
            }
            throw $error;
        }
    }

    public function cancelar(Request $request, string $lote, string $item): JsonResponse
    {
        $this->lote($request, $lote);
        DB::transaction(function () use ($lote, $item): void {
            DB::table('lotes_carga')->where('id', $lote)->lockForUpdate()->firstOrFail();
            $fila = DB::table('items_carga')->where('lote_id', $lote)->where('id', $item)->firstOrFail();
            abort_if($fila->estado === 'guardado', 409, 'El archivo ya se guardó. Elimínalo desde el paso correspondiente.');
            DB::table('items_carga')->where('id', $item)->update(['estado' => 'cancelado', 'updated_at' => now()]);
        });

        return response()->json(['estado' => 'cancelado']);
    }
}
