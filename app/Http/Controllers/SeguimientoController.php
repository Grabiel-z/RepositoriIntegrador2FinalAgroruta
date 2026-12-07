<?php

namespace App\Http\Controllers;

use App\Jobs\GenerarReporteConsolidado;
use App\Models\Certificacion;
use App\Models\OrganizacionProductora;
use App\Models\PasoCertificacion;
use App\Models\RequisitoRoadmap;
use App\Services\Seguimiento\AccesoSeguimiento;
use App\Services\Seguimiento\IndicadoresAvance;
use App\Services\Seguimiento\ReportesConsolidados;
use App\Services\Seguimiento\TransicionesAvance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SeguimientoController extends Controller
{
    public function index(Request $request, IndicadoresAvance $indicadores, AccesoSeguimiento $acceso): Response|JsonResponse
    {
        $filtros = $this->filtros($request);
        $datos = $indicadores->captura($request->user(), $filtros);
        if ($request->expectsJson()) {
            return response()->json($datos);
        }

        return Inertia::render('seguimiento/index', [
            'datos' => $datos, 'filtros' => $filtros,
            'predios' => $acceso->predios($request->user())->get(['id', 'nombre_unidad']),
            'certificaciones' => $acceso->certificaciones($request->user())->select('codigo', 'nombre')->distinct()->get(),
            'organizaciones' => OrganizacionProductora::query()->when($request->user()->rol->value !== 'administrador', fn ($q) => $q->where('user_id', $request->user()->id))->get(['id', 'nombre']),
            'reportes' => DB::table('reportes_consolidados')->where('user_id', $request->user()->id)->orderByDesc('created_at')->limit(20)->get(['id', 'estado', 'error', 'created_at', 'vence_en']),
        ]);
    }

    public function generar(Request $request, IndicadoresAvance $indicadores): RedirectResponse|JsonResponse
    {
        $filtros = $this->filtros($request);
        $id = (string) Str::uuid();
        DB::transaction(function () use ($request, $indicadores, $id, $filtros): void {
            $captura = $indicadores->captura($request->user(), $filtros);
            DB::table('reportes_consolidados')->insert(['id' => $id, 'user_id' => $request->user()->id, 'filtros' => json_encode($filtros, JSON_THROW_ON_ERROR), 'captura' => json_encode($captura, JSON_THROW_ON_ERROR), 'estado' => 'pendiente', 'vence_en' => now()->addDays((int) config('seguimiento.reportes_dias')), 'created_at' => now(), 'updated_at' => now()]);
            GenerarReporteConsolidado::dispatch($id)->afterCommit();
        });

        return $request->expectsJson() ? response()->json(['id' => $id], 202) : back()->with('success', 'Reporte solicitado. Podrás descargar PDF y Excel cuando termine.');
    }

    public function estado(Request $request, string $reporte, ReportesConsolidados $servicio): JsonResponse
    {
        $fila = $this->reporte($request, $reporte, $servicio);

        return response()->json(['id' => $fila->id, 'estado' => $fila->estado, 'error' => $fila->error, 'vence_en' => $fila->vence_en]);
    }

    public function descargar(Request $request, string $reporte, string $formato, ReportesConsolidados $servicio): StreamedResponse
    {
        abort_unless(in_array($formato, ['pdf', 'xlsx'], true), 404);
        $fila = $this->reporte($request, $reporte, $servicio);
        abort_unless($fila->estado === 'listo' && Storage::disk('local')->exists("reportes/{$reporte}/consolidado.{$formato}"), 404);

        return Storage::disk('local')->download("reportes/{$reporte}/consolidado.{$formato}", "AgroRuta-{$reporte}.{$formato}", ['Cache-Control' => 'private, no-store']);
    }

    public function reintentar(Request $request, string $reporte, ReportesConsolidados $servicio): RedirectResponse
    {
        $fila = $this->reporte($request, $reporte, $servicio);
        abort_unless($fila->estado === 'fallido', 409);
        if (DB::table('reportes_consolidados')->where('id', $reporte)->where('estado', 'fallido')->update(['estado' => 'pendiente', 'error' => null, 'updated_at' => now()])) {
            GenerarReporteConsolidado::dispatch($reporte);
        }

        return back()->with('success', 'Se reintentará la generación.');
    }

    private function reporte(Request $request, string $id, ReportesConsolidados $servicio): \stdClass
    {
        $fila = DB::table('reportes_consolidados')->where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        abort_if(now()->gt($fila->vence_en), 410, 'El reporte caducó. Genera uno nuevo.');
        $servicio->autorizar($request->user(), json_decode($fila->captura, true, flags: JSON_THROW_ON_ERROR));

        return $fila;
    }

    /** @return array<string, mixed> */
    private function filtros(Request $request): array
    {
        return $request->validate(['predio_id' => ['nullable', 'integer'], 'organizacion_id' => ['nullable', 'integer'], 'certificacion' => ['nullable', 'string', 'max:50'], 'destino' => ['nullable', 'string', 'size:2'], 'desde' => ['nullable', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])]]);
    }

    public function cambiarRequisito(Request $request, RequisitoRoadmap $requisito, TransicionesAvance $transiciones): RedirectResponse
    {
        abort_unless($requisito->predio?->user_id === $request->user()->id, 403);
        $datos = $request->validate(['estado' => ['required', 'in:en_proceso,en_revision,completado'], 'estado_esperado' => ['required', 'string']]);
        $transiciones->cambiar($requisito, $datos['estado'], $datos['estado_esperado']);

        return back()->with('success', 'Estado registrado en el historial.');
    }

    public function exclusiones(Request $request, PasoCertificacion $paso): RedirectResponse
    {
        abort_unless($paso->certificacion->organizacionProductora->user_id === $request->user()->id, 403);
        $datos = $request->validate(['exclusiones' => ['present', 'array'], 'exclusiones.*' => ['required', 'string', 'min:10', 'max:500']]);
        $permitidos = collect($paso->documentos_esperados ?? [])->pluck('codigo')->filter(fn ($codigo) => str_contains($codigo, 'si_aplica'))->all();
        foreach (array_keys($datos['exclusiones']) as $codigo) {
            abort_unless(in_array($codigo, $permitidos, true), 422, 'Solo se pueden excluir documentos condicionales.');
        }
        $paso->update(['exclusiones' => $datos['exclusiones'], 'estado' => 'en_proceso']);
        if (in_array($paso->certificacion->estado, ['en_preparacion', 'listo_para_auditoria'], true)) {
            $paso->certificacion->update(['estado' => 'en_preparacion']);
        }

        return back()->with('success', 'Aplicabilidad actualizada con su justificación.');
    }

    public function vigencia(Request $request, Certificacion $certificacion): RedirectResponse
    {
        abort_unless($certificacion->organizacionProductora->user_id === $request->user()->id, 403);
        $datos = $request->validate(['entidad_certificadora' => ['nullable', 'string', 'max:255'], 'numero_certificado' => ['nullable', 'string', 'max:255'], 'fecha_emision' => ['nullable', 'date_format:Y-m-d'], 'fecha_vencimiento' => ['nullable', 'date_format:Y-m-d', ...($request->filled('fecha_emision') ? ['after_or_equal:fecha_emision'] : [])]]);
        $certificacion->update($datos);

        return back()->with('success', 'Vigencia registrada. Confirma la validez con la entidad emisora.');
    }
}
