<?php

namespace App\Http\Controllers;

use App\Enums\RolUsuario;
use App\Models\FuenteRegulatoria;
use App\Models\RequisitoRoadmap;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Services\Expediente\EstadoOrganizacionDocumental;
use App\Services\Soporte\PresentacionSoporte;
use App\Services\Soporte\SlaSoporte;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PanelController extends Controller
{
    public function index(Request $request, RoadmapController $roadmap, EstadoOrganizacionDocumental $estadoDocumental): RedirectResponse|Response
    {
        if ($request->user()->hasRole(RolUsuario::Agricultor)) {
            return $roadmap->index($request, $estadoDocumental);
        }

        return to_route(match ($request->user()->rol) {
            RolUsuario::Agricultor => 'roadmap.index',RolUsuario::Asesor => 'soporte.index',RolUsuario::Administrador => 'administracion.index'
        });
    }

    public function soporte(Request $request, PresentacionSoporte $presentacion): Response
    {
        return $this->panel($request, $presentacion);
    }

    public function administracion(Request $request, PresentacionSoporte $presentacion, EstadoOrganizacionDocumental $estadoDocumental): Response
    {
        return $this->panel($request, $presentacion, $estadoDocumental);
    }

    private function panel(Request $request, PresentacionSoporte $presentacion, ?EstadoOrganizacionDocumental $estadoDocumental = null): Response
    {
        $actor = $request->user();
        $esAdministrador = $actor->hasRole(RolUsuario::Administrador);
        $query = $presentacion->consulta($actor);
        $totales = (clone $query)->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        return Inertia::render('gestion/inicio', [
            'sla' => app(SlaSoporte::class)->resumen(clone $query),
            'totales' => $totales,
            'mensajes_nuevos' => $presentacion->sinLeer(clone $query, $actor)->count(),
            'alertas' => $esAdministrador ? $this->alertasAdministrador($query, $presentacion, $actor) : null,
            'tendencia' => $esAdministrador ? $this->tendenciaAdministrador($query) : [],
            'carga_asesores' => $esAdministrador ? $this->cargaAsesores() : [],
            'embudo_documental' => $esAdministrador && $estadoDocumental ? $this->embudoDocumental($estadoDocumental) : null,
            'usuarios' => $esAdministrador ? [
                'agricultores' => User::where('rol', 'agricultor')->where('estado_cuenta', 'activo')->count(),
                'asesores' => User::where('rol', 'asesor')->where('estado_cuenta', 'activo')->count(),
                'administradores' => User::where('rol', 'administrador')->where('estado_cuenta', 'activo')->count(),
                'fuentes' => FuenteRegulatoria::where('estado_revision', '!=', 'vigente')->count(),
                'fuentes_vigentes' => FuenteRegulatoria::where('estado_revision', 'vigente')->count(),
                'fuentes_sin_reglas' => FuenteRegulatoria::doesntHave('versionesRequisito')->count(),
            ] : null,
            'recientes' => $presentacion->conLectura(clone $query, $actor)->with('solicitante:id,name')->orderByDesc('sin_leer')->orderByDesc('ultima_actividad_en')->orderByDesc('id')->limit(8)->get()->map(fn (SolicitudSoporte $caso): array => ['id' => $caso->id, 'codigo' => $caso->codigo, 'asunto' => $caso->asunto, 'prioridad' => $caso->prioridad, 'estado' => $caso->estado, 'sin_leer' => $caso->getAttribute('sin_leer'), 'agricultor' => $caso->solicitante->name ?? 'Cuenta eliminada']),
        ]);
    }

    /** @param Builder<SolicitudSoporte> $query
     * @return array<string, mixed> */
    private function alertasAdministrador(Builder $query, PresentacionSoporte $presentacion, User $actor): array
    {
        $estadosAbiertos = SolicitudSoporte::ESTADOS_ABIERTOS;
        $abiertos = (clone $query)->whereIn('estado', $estadosAbiertos);
        $sinActividad = (clone $abiertos)->orderBy('ultima_actividad_en')->first(['id', 'codigo', 'asunto', 'ultima_actividad_en']);

        return [
            'sin_asignar' => (clone $abiertos)->whereNull('asesor_id')->count(),
            'sin_leer' => $presentacion->sinLeer(clone $query, $actor)->count(),
            'sin_actividad' => $sinActividad ? [
                'id' => $sinActividad->id,
                'codigo' => $sinActividad->codigo,
                'asunto' => $sinActividad->asunto,
                'fecha' => $sinActividad->ultima_actividad_en->toIso8601String(),
            ] : null,
        ];
    }

    /** @param Builder<SolicitudSoporte> $query
     * @return array<int, array{semana: string, creadas: int, resueltas: int}> */
    private function tendenciaAdministrador(Builder $query): array
    {
        $inicio = now()->startOfWeek()->subWeeks(5);
        $creadas = (clone $query)->where('created_at', '>=', $inicio)->get(['created_at'])->countBy(
            fn (SolicitudSoporte $caso): string => $caso->created_at->startOfWeek()->toDateString(),
        );
        $resueltas = (clone $query)->whereNotNull('resuelto_en')->where('resuelto_en', '>=', $inicio)->get(['resuelto_en'])->countBy(
            fn (SolicitudSoporte $caso): string => $caso->resuelto_en->startOfWeek()->toDateString(),
        );

        return collect(range(0, 5))->map(function (int $desplazamiento) use ($inicio, $creadas, $resueltas): array {
            $semana = $inicio->copy()->addWeeks($desplazamiento);
            $clave = $semana->toDateString();

            return [
                'semana' => $semana->format('d/m'),
                'creadas' => (int) ($creadas[$clave] ?? 0),
                'resueltas' => (int) ($resueltas[$clave] ?? 0),
            ];
        })->all();
    }

    /** @return array<int, array{id: int, nombre: string, casos_abiertos: int, casos_sin_movimiento: int, espera_promedio_horas: int}> */
    private function cargaAsesores(): array
    {
        $estadosAbiertos = SolicitudSoporte::ESTADOS_ABIERTOS;
        $corteSinMovimiento = now()->subDays(3);
        $asesores = User::query()
            ->where('rol', RolUsuario::Asesor)
            ->where('estado_cuenta', 'activo')
            ->withCount([
                'casosAsignados as casos_abiertos' => fn ($casos) => $casos->whereIn('estado', $estadosAbiertos),
                'casosAsignados as casos_sin_movimiento' => fn ($casos) => $casos->whereIn('estado', $estadosAbiertos)->where('ultima_actividad_en', '<', $corteSinMovimiento),
            ])
            ->orderByDesc('casos_abiertos')
            ->orderBy('name')
            ->get(['id', 'name']);
        $casos = SolicitudSoporte::query()
            ->whereIn('asesor_id', $asesores->pluck('id'))
            ->whereIn('estado', $estadosAbiertos)
            ->get(['asesor_id', 'ultima_actividad_en'])
            ->groupBy('asesor_id');

        return $asesores->map(function (User $asesor) use ($casos): array {
            $asignados = $casos->get($asesor->id, collect());

            return [
                'id' => $asesor->id,
                'nombre' => $asesor->name,
                'casos_abiertos' => (int) $asesor->getAttribute('casos_abiertos'),
                'casos_sin_movimiento' => (int) $asesor->getAttribute('casos_sin_movimiento'),
                'espera_promedio_horas' => $asignados->isEmpty()
                    ? 0
                    : (int) round($asignados->avg(fn (SolicitudSoporte $caso): float => max(0, $caso->ultima_actividad_en->diffInHours(now())))),
            ];
        })->all();
    }

    /** @return array{pasos_totales: int, tipos_requeridos: int, documentos_organizados: int, documentos_pendientes: int, pasos_sin_archivos: int, pasos_en_proceso: int, pasos_organizados: int} */
    private function embudoDocumental(EstadoOrganizacionDocumental $estadoDocumental): array
    {
        $requisitos = RequisitoRoadmap::query()
            ->where('visible_en_roadmap', true)
            ->with([
                'documentos:id,requisito_roadmap_id,tipo_documento_codigo',
                'versionRequisito:id,documentos_organizacion',
            ])
            ->get(['id', 'version_requisito_id', 'origen_regla']);
        $estados = $requisitos->map(
            fn (RequisitoRoadmap $requisito): array => $estadoDocumental->paraRequisito($requisito),
        );
        $tiposRequeridos = (int) $estados->sum('total_lista');
        $documentosOrganizados = (int) $estados->sum('documentos_relacionados');

        return [
            'pasos_totales' => $requisitos->count(),
            'tipos_requeridos' => $tiposRequeridos,
            'documentos_organizados' => $documentosOrganizados,
            'documentos_pendientes' => max(0, $tiposRequeridos - $documentosOrganizados),
            'pasos_sin_archivos' => $estados->where('estado', 'sin_archivos')->count(),
            'pasos_en_proceso' => $estados->where('estado', 'en_proceso')->count(),
            'pasos_organizados' => $estados->where('estado', 'documentos_guardados')->count(),
        ];
    }
}
