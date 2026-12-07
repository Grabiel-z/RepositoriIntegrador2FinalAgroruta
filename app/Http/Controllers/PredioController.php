<?php

namespace App\Http\Controllers;

use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\UnidadProductiva;
use App\Models\User;
use App\Services\Roadmap\ContextosProductivos;
use App\Services\Roadmap\RoadmapRuleEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PredioController extends Controller
{
    public function __construct(private readonly RoadmapRuleEngine $roadmapRuleEngine) {}

    /**
     * Show the form for creating or profiling a predio.
     */
    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $request->validate(['predio_id' => ['nullable', 'integer'], 'base_id' => ['nullable', 'integer']]);
        $id = $request->integer('predio_id') ?: $request->integer('base_id');
        $predio = $id ? $user->predios()->findOrFail($id) : null;

        return Inertia::render('predio/create', [
            'predio' => $predio,
            'nuevo' => ! $request->filled('predio_id'),
            'unidades' => UnidadProductiva::where('user_id', $user->id)->orderBy('nombre')->get(),
            'unidad_id' => $predio?->cultivoCampana?->unidad_productiva_id,
        ]);
    }

    public function update(Request $request, Predio $predio): RedirectResponse
    {
        abort_unless($predio->user_id === $request->user()->id, 403);
        $request->merge(['predio_id' => $predio->id]);

        return $this->store($request);
    }

    /**
     * Store a newly created or updated predio and generate its dynamic roadmap.
     */
    public function store(Request $request): RedirectResponse
    {
        $destino = $request->input('mercado_destino') ?? $request->input('destino') ?? 'USA - Estados Unidos (USDA / APHIS)';

        $validated = $request->validate($this->reglas());

        /** @var User $user */
        $user = $request->user();

        $nombreUnidad = $validated['nombre_unidad'] ?? 'Fundo Los Algarrobos - Parcela B';

        $explicito = $request->has('nuevo') || $request->filled('predio_id');
        $predio = DB::transaction(function () use ($request, $user, $validated, $nombreUnidad, $destino, $explicito): Predio {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! empty($validated['operacion'])) {
                $existente = $user->predios()->where('operacion', $validated['operacion'])->first();
                if ($existente) {
                    return $existente;
                }
            }
            $anterior = ! empty($validated['predio_id']) ? $user->predios()->findOrFail((int) $validated['predio_id']) : null;
            // Compatibilidad con formularios antiguos: solo recalcular el mismo perfil.
            if (! $explicito) {
                $anterior = $user->predios()->where('nombre_unidad', $nombreUnidad)
                    ->where('cultivo', $validated['cultivo'])->where('variedad', $validated['variedad'])->first();
            }
            $datos = [
                'nombre_unidad' => $nombreUnidad,
                'cultivo' => $validated['cultivo'],
                'nombre_cientifico' => $validated['nombre_cientifico'] ?? $this->scientificNameFor($validated['cultivo']),
                'variedad' => $validated['variedad'],
                'presentacion' => $validated['presentacion'] ?? 'fresco',
                'uso_producto' => $validated['uso_producto'] ?? 'consumo',
                'hectareas' => $validated['hectareas'],
                'departamento' => $validated['departamento'] ?? 'Piura',
                'provincia' => $validated['provincia'] ?? 'Morropón',
                'distrito' => $validated['distrito'],
                'mercado_destino' => $destino,
                'pais_origen_codigo' => 'PE',
                'pais_destino_codigo' => $validated['pais_destino_codigo'] ?? $this->destinationCodeFor($destino),
                'partida_arancelaria' => $validated['partida_arancelaria'] ?? null,
                'campana' => $validated['campana'] ?? now()->format('Y').'/'.now()->addYear()->format('Y'),
                'perfil_comprador' => $validated['perfil_comprador'] ?? 'Importador comercial estadounidense',
                'perfil_comprador_codigo' => $validated['perfil_comprador_codigo'] ?? $this->buyerProfileCodeFor($validated['perfil_comprador'] ?? 'Importador comercial estadounidense'),
            ];
            $alcance = ['cultivo', 'variedad', 'presentacion', 'uso_producto', 'mercado_destino', 'pais_destino_codigo', 'perfil_comprador', 'perfil_comprador_codigo', 'campana', 'partida_arancelaria'];
            $cambia = $anterior && collect($alcance)->contains(fn (string $campo): bool => (string) $anterior->getAttribute($campo) !== (string) ($datos[$campo] ?? ''));
            if ($cambia && $explicito && ! $request->boolean('confirmar_cambio')) {
                throw ValidationException::withMessages(['confirmar_cambio' => 'Confirma la nueva versión: el historial y los archivos anteriores se conservarán sin trasladar su avance.']);
            }
            $contextos = app(ContextosProductivos::class);
            if ($anterior && ! $anterior->getAttribute('cultivo_campana_id')) {
                $contextos->vincular($anterior);
            }
            if ($anterior && $request->filled('unidad_productiva_id') && $request->integer('unidad_productiva_id') !== $anterior->cultivoCampana?->unidad_productiva_id) {
                throw ValidationException::withMessages(['unidad_productiva_id' => 'Para trabajar en otro terreno, crea una ruta nueva desde Mis rutas.']);
            }
            $unidadId = $request->integer('unidad_productiva_id') ?: $anterior?->cultivoCampana?->unidad_productiva_id;
            $unidad = $unidadId ? UnidadProductiva::where('user_id', $user->id)->findOrFail($unidadId) : null;
            if ($unidad && ! $anterior) {
                $datos = array_replace($datos, ['nombre_unidad' => $unidad->nombre, 'departamento' => $unidad->departamento, 'provincia' => $unidad->provincia, 'distrito' => $unidad->distrito]);
            }
            $sincronizarIdentidadFisica = function (UnidadProductiva $unidadObjetivo) use ($datos): void {
                $unidadObjetivo->update([
                    'nombre' => $datos['nombre_unidad'],
                    'departamento' => $datos['departamento'],
                    'provincia' => $datos['provincia'],
                    'distrito' => $datos['distrito'],
                ]);
                // Sincroniza únicamente los perfiles comerciales activos de la unidad productiva;
                // los perfiles archivados y las instantáneas históricas conservan sus valores originales.
                Predio::whereHas('cultivoCampana', fn ($q) => $q->where('unidad_productiva_id', $unidadObjetivo->id))
                    ->whereNull('archivado_en')
                    ->update(collect($datos)->only(['nombre_unidad', 'departamento', 'provincia', 'distrito'])->all());
            };
            if ($anterior && ! $cambia) {
                $predio = $anterior;
                $predio->update($datos);
                if ($unidad) {
                    $sincronizarIdentidadFisica($unidad);
                }
            } else {
                if ($anterior && $request->boolean('archivar_anterior')) {
                    $anterior->update(['archivado_en' => now()]);
                }
                if ($anterior && $unidad) {
                    $sincronizarIdentidadFisica($unidad);
                }
                if ($unidad) {
                    $duplicado = $user->predios()->whereNull('archivado_en')
                        ->whereHas('cultivoCampana', fn ($q) => $q->where('unidad_productiva_id', $unidad->id));
                    foreach ($alcance as $campo) {
                        $duplicado->where($campo, $datos[$campo] ?? null);
                    }
                    if ($encontrado = $duplicado->first()) {
                        return $encontrado;
                    }
                }
                $predio = $user->predios()->create([...$datos, 'perfil_anterior_id' => $anterior?->id, 'operacion' => $validated['operacion'] ?? null]);
                $contextos->vincular($predio, $unidad?->id);
            }
            if (! $predio->getAttribute('cultivo_campana_id')) {
                $contextos->vincular($predio, $unidad?->id);
            }
            $this->generarRequisitos($predio, $explicito && $predio->wasRecentlyCreated);

            return $predio;
        });

        return redirect()->route('roadmap.index', $explicito ? ['predio_id' => $predio->id] : [])
            ->with('success', 'Ruta guardada. Tus otras rutas y sus documentos se conservan.');
    }

    public function preview(Request $request, Predio $predio): JsonResponse
    {
        abort_unless($predio->user_id === $request->user()->id, 403);
        $datos = $request->validate($this->reglas());
        $propuesto = new Predio(array_replace($predio->getAttributes(), $datos));
        $antes = $predio->requisitos()->where('visible_en_roadmap', true)->get(['codigo_tramite', 'nombre']);
        $despues = collect($this->roadmapRuleEngine->generate($propuesto));
        if (! $this->roadmapRuleEngine->hasActiveCatalogFor($propuesto)) {
            $despues = collect();
        }

        return response()->json([
            'nuevos' => $despues->whereNotIn('codigo_tramite', $antes->pluck('codigo_tramite'))->pluck('nombre')->values(),
            'revisar' => $despues->whereIn('codigo_tramite', $antes->pluck('codigo_tramite'))->pluck('nombre')->values(),
            'anteriores' => $antes->whereNotIn('codigo_tramite', $despues->pluck('codigo_tramite'))->pluck('nombre')->values(),
            'total' => $despues->count(),
        ]);
    }

    /** @return array<string, array<int, string>> */
    private function reglas(): array
    {
        return [
            'predio_id' => ['nullable', 'integer'],
            'unidad_productiva_id' => ['nullable', 'integer'],
            'nuevo' => ['sometimes', 'boolean'],
            'operacion' => ['nullable', 'uuid'],
            'confirmar_cambio' => ['sometimes', 'boolean'],
            'archivar_anterior' => ['sometimes', 'boolean'],
            'nombre_unidad' => ['nullable', 'string', 'max:255'],
            'cultivo' => ['required', 'string', 'max:100'],
            'nombre_cientifico' => ['nullable', 'string', 'max:150'],
            'variedad' => ['required', 'string', 'max:100'],
            'presentacion' => ['nullable', 'in:fresco,congelado,procesado'],
            'uso_producto' => ['nullable', 'in:consumo,industria,propagacion'],
            'hectareas' => ['required', 'numeric', 'min:0.01', 'max:9999.99'],
            'departamento' => ['nullable', 'string', 'max:100'],
            'provincia' => ['nullable', 'string', 'max:100'],
            'distrito' => ['required', 'string', 'max:100'],
            'mercado_destino' => ['nullable', 'string', 'max:255'],
            'pais_destino_codigo' => ['nullable', 'string', 'size:2'],
            'partida_arancelaria' => ['nullable', 'string', 'max:20'],
            'campana' => ['nullable', 'string', 'max:20'],
            'destino' => ['nullable', 'string', 'max:255'],
            'perfil_comprador' => ['nullable', 'string', 'max:255'],
            'perfil_comprador_codigo' => ['nullable', 'string', 'max:40'],
        ];
    }

    private function generarRequisitos(Predio $predio, bool $sinAvancePrevio = false): void
    {
        $etapas = $this->roadmapRuleEngine->generate($predio);

        // Nunca se rellena una ruta con requisitos o costos de ejemplo. Si el
        // catálogo no tiene una fuente vigente para el perfil, se conserva el
        // expediente y se pide al equipo publicar una regla verificable.
        if (! $this->roadmapRuleEngine->hasActiveCatalogFor($predio)) {
            $etapas = [];
        }

        $codigosActivos = collect($etapas)->pluck('codigo_tramite')->all();
        $requisitosAnteriores = $predio->requisitos();

        if ($codigosActivos === []) {
            $requisitosAnteriores->update(['visible_en_roadmap' => false]);
        } else {
            $requisitosAnteriores
                ->whereNotIn('codigo_tramite', $codigosActivos)
                ->update(['visible_en_roadmap' => false]);
        }

        foreach ($etapas as $etapa) {
            $requisito = $predio->requisitos()
                ->where('codigo_tramite', $etapa['codigo_tramite'])
                ->first();

            if ($requisito === null) {
                if ($sinAvancePrevio && $etapa['estado'] === 'completado') {
                    // El formulario acredita sus propios datos, nunca trámites previos.
                    $perfilCompleto = $etapa['codigo_tramite'] === 'PREDIO-PERFIL'
                        && collect(['cultivo', 'variedad', 'presentacion', 'uso_producto', 'pais_destino_codigo', 'campana'])->every(fn (string $campo): bool => filled($predio->getAttribute($campo)));
                    $etapa['estado'] = $perfilCompleto ? 'completado' : 'en_proceso';
                }
                RequisitoRoadmap::create([
                    'predio_id' => $predio->id,
                    'visible_en_roadmap' => true,
                    ...$etapa,
                ]);

                continue;
            }

            // Se actualiza solo la metadata calculada. El estado y los documentos
            // existentes pertenecen al expediente del productor y no se reinician.
            $requisito->update([
                'nombre' => $etapa['nombre'],
                'categoria' => $etapa['categoria'],
                'dependencia_codigo' => $etapa['dependencia_codigo'],
                'fecha_limite' => $etapa['fecha_limite'],
                'costo_calculado' => $etapa['costo_calculado'],
                'version_requisito_id' => $etapa['version_requisito_id'] ?? null,
                'origen_regla' => $etapa['origen_regla'] ?? null,
                'visible_en_roadmap' => true,
            ]);
        }

    }

    private function scientificNameFor(string $cultivo): ?string
    {
        return match ($cultivo) {
            'Mango' => 'Mangifera indica',
            'Palto' => 'Persea americana',
            'Uva' => 'Vitis vinifera',
            'Arándano' => 'Vaccinium corymbosum',
            'Espárrago' => 'Asparagus officinalis',
            'Banano' => 'Musa acuminata',
            'Granada' => 'Punica granatum',
            'Cítricos' => 'Citrus spp.',
            'Café' => 'Coffea arabica',
            'Cacao' => 'Theobroma cacao',
            default => null,
        };
    }

    private function destinationCodeFor(string $destino): ?string
    {
        return match (true) {
            str_starts_with($destino, 'USA') => 'US',
            str_starts_with($destino, 'Unión Europea & Reino Unido') => 'GB',
            str_starts_with($destino, 'Unión Europea') => 'EU',
            str_starts_with($destino, 'Canadá') => 'CA',
            str_starts_with($destino, 'Chile') => 'CL',
            str_starts_with($destino, 'China') => 'CN',
            str_starts_with($destino, 'Japón') => 'JP',
            str_starts_with($destino, 'Corea del Sur') => 'KR',
            str_starts_with($destino, 'Mercado Nacional') => 'PE',
            default => null,
        };
    }

    private function buyerProfileCodeFor(string $perfil): ?string
    {
        return match ($perfil) {
            'Importador comercial estadounidense' => 'US_IMPORTER',
            'Supermercado Británico Tesco (GLOBALG.A.P. IFA v6 + GRASP + TESCO Nurture)' => 'UK_RETAIL',
            'Cadena Europea Ética y Sostenible (GLOBALG.A.P. + SMETA Sedex + Rainforest Alliance)' => 'EU_SUSTAINABLE',
            'Comercializador frontera' => 'NATIONAL',
            default => null,
        };
    }
}
