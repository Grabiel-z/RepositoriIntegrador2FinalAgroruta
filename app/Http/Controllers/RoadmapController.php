<?php

namespace App\Http\Controllers;

use App\Models\Predio;
use App\Models\User;
use App\Services\Expediente\EstadoOrganizacionDocumental;
use App\Services\Roadmap\MisRutas;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoadmapController extends Controller
{
    /**
     * Display the dynamic export certification roadmap.
     */
    public function index(Request $request, EstadoOrganizacionDocumental $estadoDocumental): Response
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate(['predio_id' => ['nullable', 'integer']]);
        if ($request->filled('predio_id')) {
            abort_unless($user->predios()->whereKey($request->integer('predio_id'))->exists(), 403);
        }
        $predio = $user->predios()->when($request->filled('predio_id'), fn ($q) => $q->whereKey($request->integer('predio_id')))->when(! $request->filled('predio_id'), fn ($q) => $q->whereNull('archivado_en'))->with([
            'requisitos' => fn ($query) => $query
                ->where('visible_en_roadmap', true)
                ->with(['documentos', 'versionRequisito']),
        ])->latest('id')->first();

        if ($predio) {
            // Las fechas de la primera versión del prototipo se generaban a
            // partir del día actual y no tenían respaldo normativo. Se ocultan
            // en la vista sin modificar el expediente histórico del productor.
            $predio->requisitos->each(fn ($requisito) => $requisito->fecha_limite = null);
            $predio->requisitos->each(function ($requisito) use ($estadoDocumental): void {
                $requisito->setAttribute('organizacion_documental', $estadoDocumental->paraRequisito($requisito));
                $requisito->unsetRelation('documentos');
                $requisito->unsetRelation('versionRequisito');
            });

        }

        $requisitos = $predio
            ? $predio->requisitos->sortBy([
                fn ($requisito): int => (int) data_get($requisito->origen_regla, 'ruta.orden_etapa', 99),
                fn ($requisito): int => (int) data_get($requisito->origen_regla, 'ruta.orden_paso', 99),
                fn ($requisito): string => $requisito->codigo_tramite,
            ])->values()
            : collect();

        // Calculate progress percentage
        $total = $requisitos->count();
        $completados = $requisitos->where('estado', 'completado')->count();
        $progreso = $total > 0 ? (int) round($completados / $total * 100) : 0;

        $pteRequisito = $predio ? $predio->requisitos->firstWhere('codigo_tramite', 'COSECHA-PTE') : null;
        $alertaBloqueoHu04 = $pteRequisito && $pteRequisito->estado === 'bloqueado';
        $indicadoresPredios = $user->predios()->with([
            'requisitos' => fn ($query) => $query
                ->where('visible_en_roadmap', true)
                ->with(['documentos', 'versionRequisito']),
        ])->orderBy('nombre_unidad')->get()->map(
            fn ($item) => $this->resumenPredio($item, $estadoDocumental),
        )->values();
        $resumenDocumental = $predio
            ? $indicadoresPredios->firstWhere('id', $predio->id)
            : null;

        return Inertia::render($request->is('dashboard') ? 'dashboard' : 'roadmap/index', [
            'predio' => $predio,
            'rutas' => app(MisRutas::class)->para($user),
            'predios_disponibles' => $user->predios()->whereNull('archivado_en')->get(['id', 'nombre_unidad', 'cultivo', 'variedad', 'campana']),
            'sin_datos' => $total === 0,
            'cobertura_mvp' => ! $predio || collect(config()->array('gestion.rutas_priorizadas', []))->contains(fn (array $perfil): bool => collect($perfil)->every(fn ($valor, $clave): bool => $predio->getAttribute($clave) === $valor)),
            'requisitos' => $requisitos,
            'progreso' => $progreso,
            'indicadores_predios' => $indicadoresPredios,
            'resumen_documental' => $resumenDocumental,
            'alerta_bloqueo_hu04' => $alertaBloqueoHu04,
            'alerta_mensaje' => $alertaBloqueoHu04
                ? 'Hay pasos dependientes bloqueados. Se habilitan al completar los pasos previos de preparación. Confirma las autorizaciones oficiales con la entidad competente.'
                : null,
        ]);
    }

    /** @return array<string, mixed> */
    private function resumenPredio(Predio $predio, EstadoOrganizacionDocumental $estadoDocumental): array
    {
        $requisitos = $predio->requisitos->sortBy([
            fn ($requisito): int => (int) data_get($requisito->origen_regla, 'ruta.orden_etapa', 99),
            fn ($requisito): int => (int) data_get($requisito->origen_regla, 'ruta.orden_paso', 99),
            fn ($requisito): string => $requisito->codigo_tramite,
        ])->values();
        $documentos = $requisitos->mapWithKeys(
            fn ($requisito): array => [$requisito->id => $estadoDocumental->paraRequisito($requisito)],
        );
        $total = $requisitos->count();
        $completados = $requisitos->where('estado', 'completado')->count();
        $siguiente = $requisitos->first(
            fn ($requisito): bool => in_array($requisito->estado, ['en_revision', 'en_proceso', 'bloqueado'], true),
        );

        return [
            'id' => $predio->id,
            'nombre_unidad' => $predio->nombre_unidad,
            'total_requisitos' => $total,
            'completados' => $completados,
            'progreso' => $total > 0 ? (int) round($completados / $total * 100) : 0,
            'documentos_faltantes' => $documentos->sum(
                fn (array $estado): int => max(0, (int) $estado['total_lista'] - (int) $estado['documentos_relacionados']),
            ),
            'tipos_documentales_requeridos' => $documentos->sum('total_lista'),
            'documentos_organizados' => $documentos->sum('documentos_relacionados'),
            'requisitos_con_documentos_pendientes' => $documentos->filter(
                fn (array $estado): bool => $estado['total_lista'] > $estado['documentos_relacionados'],
            )->count(),
            'pasos_sin_archivos' => $documentos->where('estado', 'sin_archivos')->count(),
            'pasos_documentales_en_proceso' => $documentos->where('estado', 'en_proceso')->count(),
            'pasos_documentales_organizados' => $documentos->where('estado', 'documentos_guardados')->count(),
            'siguiente' => $siguiente ? [
                'id' => $siguiente->id,
                'nombre' => $siguiente->nombre,
                'estado' => $siguiente->estado,
            ] : null,
        ];
    }
}
