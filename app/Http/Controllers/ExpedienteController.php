<?php

namespace App\Http\Controllers;

use App\Models\Certificacion;
use App\Models\DocumentoRequisito;
use App\Models\PasoCertificacion;
use App\Models\RequisitoRoadmap;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Services\Expediente\BibliotecaArchivos;
use App\Services\Expediente\EstadoOrganizacionDocumental;
use App\Services\Roadmap\MisRutas;
use App\Services\Seguimiento\ArchivosExpediente;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ExpedienteController extends Controller
{
    public function index(Request $request, EstadoOrganizacionDocumental $estadoDocumental): Response
    {
        $filters = $request->validate([
            'predio_id' => ['nullable', 'integer'],
            'ruta' => ['nullable', 'string', 'max:80', 'regex:/^(exportacion|certificacion|soporte):[1-9][0-9]*$/'],
            'etapa' => ['nullable', 'integer', 'min:1', 'max:99'],
            'tipo' => ['nullable', 'alpha_dash', 'max:80'],
            'vencimiento' => ['nullable', 'in:todos,proximos_30_dias,vencidos,sin_fecha'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $predioFiltro = $request->filled('predio_id') ? $request->integer('predio_id') : null;
        if ($predioFiltro !== null) {
            abort_unless($user->predios()->whereKey($predioFiltro)->exists(), 403);
        }

        $rutaFiltro = $filters['ruta'] ?? null;
        $rutaTipo = null;
        $rutaId = null;
        if (is_string($rutaFiltro) && $rutaFiltro !== '') {
            [$rutaTipo, $rutaIdRaw] = explode(':', $rutaFiltro, 2);
            $rutaId = (int) $rutaIdRaw;
            $autorizado = match ($rutaTipo) {
                'exportacion' => $user->predios()->whereKey($rutaId)->exists(),
                'certificacion' => Certificacion::whereHas('organizacionProductora', fn ($q) => $q->where('user_id', $user->id))->whereKey($rutaId)->exists(),
                'soporte' => SolicitudSoporte::where('solicitante_id', $user->id)->whereKey($rutaId)->exists(),
                default => false,
            };
            abort_unless($autorizado, 403);
        }

        /** @var Collection<int, RequisitoRoadmap> $requisitos */
        $requisitos = RequisitoRoadmap::query()
            ->whereHas('predio', fn ($query) => $query->where('user_id', $user->id))
            ->with([
                'predio',
                'versionRequisito',
                'documentos' => fn ($query) => $query->where('user_id', $user->id)->latest(),
            ])
            ->get();

        /** @var Collection<int, DocumentoRequisito> $documentos */
        $documentos = DocumentoRequisito::query()
            ->where('user_id', $user->id)
            ->with(['requisitoRoadmap.predio', 'requisitoRoadmap.versionRequisito'])
            ->latest()
            ->get();
        $adicionales = app(BibliotecaArchivos::class)->adicionales($user);

        // Alcance contextual para documentos, listas documentales y alertas;
        // la cuota de cuenta (total_documentos y bytes_usados) permanece global.
        $requisitosEnAlcance = $requisitos->filter(function (RequisitoRoadmap $requisito) use ($predioFiltro, $rutaTipo, $rutaId): bool {
            if ($predioFiltro !== null && (int) $requisito->predio_id !== $predioFiltro) {
                return false;
            }
            if ($rutaTipo !== null) {
                return $rutaTipo === 'exportacion' && (int) $requisito->predio_id === $rutaId;
            }

            return true;
        })->values();

        $documentosEnAlcance = $documentos->filter(function (DocumentoRequisito $documento) use ($predioFiltro, $rutaTipo, $rutaId): bool {
            $predioDoc = (int) $documento->requisitoRoadmap?->predio_id;
            if ($predioFiltro !== null && $predioDoc !== $predioFiltro) {
                return false;
            }
            if ($rutaTipo !== null) {
                return $rutaTipo === 'exportacion' && $predioDoc === $rutaId;
            }

            return true;
        })->values();

        $adicionalesEnAlcance = $adicionales->filter(
            fn (array $d): bool => ($predioFiltro === null || $d['predio_id'] === $predioFiltro)
                && ($rutaFiltro === null || $d['ruta_id'] === $rutaFiltro)
        )->values();

        $resumenes = $requisitosEnAlcance->mapWithKeys(fn (RequisitoRoadmap $requisito): array => [
            $requisito->id => $estadoDocumental->paraRequisito($requisito, $requisito->documentos),
        ]);

        $etapas = $requisitosEnAlcance
            ->map(fn (RequisitoRoadmap $requisito): array => $this->etapaDel($requisito))
            ->unique('orden')
            ->sortBy('orden')
            ->values();

        $tipos = $documentosEnAlcance
            ->pluck('tipo_documento_codigo')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->map(fn (string $codigo): array => ['codigo' => $codigo, 'nombre' => $this->nombreTipo($codigo, $documentosEnAlcance)]);

        $hoy = today()->startOfDay();
        $proximosHasta = $hoy->copy()->addDays(30)->endOfDay();
        $filtrados = $documentosEnAlcance
            ->filter(function (DocumentoRequisito $documento) use ($filters, $hoy, $proximosHasta): bool {
                $etapa = $this->etapaDel($documento->requisitoRoadmap);

                if (isset($filters['etapa']) && $etapa['orden'] !== (int) $filters['etapa']) {
                    return false;
                }
                if (isset($filters['tipo']) && $documento->tipo_documento_codigo !== $filters['tipo']) {
                    return false;
                }

                return match ($filters['vencimiento'] ?? 'todos') {
                    'proximos_30_dias' => $documento->fecha_vencimiento !== null
                        && $documento->fecha_vencimiento->betweenIncluded($hoy, $proximosHasta),
                    'vencidos' => $documento->fecha_vencimiento !== null && $documento->fecha_vencimiento->isBefore($hoy),
                    'sin_fecha' => $documento->fecha_vencimiento === null,
                    default => true,
                };
            })
            ->map(function (DocumentoRequisito $documento) use ($resumenes, $hoy, $proximosHasta): array {
                $requisito = $documento->requisitoRoadmap;

                return [
                    'id' => $documento->id,
                    'referencia' => 'requisito:'.$documento->id, 'origen' => 'exportacion',
                    'predio_id' => $requisito->predio_id, 'ruta_id' => 'exportacion:'.$requisito->predio_id,
                    'cultivo' => $requisito->predio?->cultivo, 'ruta_nombre' => 'Exportación · '.$requisito->predio?->mercado_destino,
                    'url_descarga' => route('documentos.download', $documento, false),
                    'url_paso' => route('requisitos.show', $requisito->id, false),
                    'titulo' => $documento->titulo,
                    'nombre_original' => $documento->nombre_original,
                    'tipo_documento_codigo' => $documento->tipo_documento_codigo,
                    'mime_type' => $documento->mime_type,
                    'tamano_bytes' => $documento->tamano_bytes,
                    'fecha_documento' => $documento->fecha_documento?->toDateString(),
                    'fecha_vencimiento' => $documento->fecha_vencimiento?->toDateString(),
                    'estado_vencimiento' => $this->estadoVencimiento($documento, $hoy, $proximosHasta),
                    'created_at' => $documento->created_at?->toDateString(),
                    'requisito' => [
                        'id' => $requisito?->id,
                        'nombre' => $requisito?->nombre,
                        'etapa' => $this->etapaDel($requisito),
                        'organizacion_documental' => $requisito ? $resumenes->get($requisito->id) : null,
                    ],
                    'predio_nombre' => $requisito?->predio?->nombre_unidad,
                ];
            })
            ->values();

        $checklists = $requisitosEnAlcance
            ->map(function (RequisitoRoadmap $requisito) use ($resumenes): ?array {
                $items = collect($this->checklistDel($requisito))
                    ->filter(fn (array $item): bool => is_string($item['codigo'] ?? null) && $item['codigo'] !== '')
                    ->map(function (array $item) use ($requisito): array {
                        $codigo = $item['codigo'];
                        $cantidad = $requisito->documentos
                            ->where('tipo_documento_codigo', $codigo)
                            ->count();

                        return [
                            'codigo' => $codigo,
                            'nombre' => is_string($item['nombre'] ?? null) ? $item['nombre'] : str_replace('_', ' ', $codigo),
                            'detalle' => is_string($item['detalle'] ?? null) ? $item['detalle'] : null,
                            'nivel' => ($item['nivel'] ?? 'principal') === 'condicional' ? 'condicional' : 'principal',
                            'organizado' => $cantidad > 0,
                            'cantidad_archivos' => $cantidad,
                        ];
                    })
                    ->values();

                if ($items->isEmpty()) {
                    return null;
                }

                return [
                    'requisito' => [
                        'id' => $requisito->id,
                        'nombre' => $requisito->nombre,
                        'etapa' => $this->etapaDel($requisito),
                    ],
                    'organizacion_documental' => $resumenes->get($requisito->id),
                    'items' => $items,
                ];
            })
            ->filter()
            ->values();

        $cantidadProxima = $documentosEnAlcance->filter(fn (DocumentoRequisito $documento): bool => $documento->fecha_vencimiento !== null && $documento->fecha_vencimiento->betweenIncluded($hoy, $proximosHasta))->count();
        $cantidadVencida = $documentosEnAlcance->filter(fn (DocumentoRequisito $documento): bool => $documento->fecha_vencimiento !== null && $documento->fecha_vencimiento->isBefore($hoy))->count();
        $alertasRequisitos = $documentosEnAlcance
            ->filter(fn (DocumentoRequisito $documento): bool => in_array($this->estadoVencimiento($documento, $hoy, $proximosHasta), ['vencido', 'proximo'], true))
            ->map(fn (DocumentoRequisito $documento): array => [
                'id' => $documento->id,
                'nombre' => $documento->titulo ?? $documento->nombre_original,
                'fecha_vencimiento' => $documento->fecha_vencimiento?->toDateString(),
                'estado_vencimiento' => $this->estadoVencimiento($documento, $hoy, $proximosHasta),
                'requisito_id' => $documento->requisito_roadmap_id,
                'url' => route('requisitos.show', $documento->requisito_roadmap_id, false),
                '_orden_ts' => $documento->fecha_vencimiento?->getTimestamp() ?? PHP_INT_MAX,
            ]);
        $alertasAdicionales = $adicionalesEnAlcance
            ->filter(fn (array $d): bool => in_array($d['estado_vencimiento'], ['vencido', 'proximo'], true))
            ->map(fn (array $d): array => [
                'id' => $d['id'],
                'nombre' => $d['titulo'] ?? $d['nombre_original'],
                'fecha_vencimiento' => $d['fecha_vencimiento'],
                'estado_vencimiento' => $d['estado_vencimiento'],
                'requisito_id' => null,
                'url' => $d['url_paso'],
                '_orden_ts' => $d['fecha_vencimiento'] ? (strtotime((string) $d['fecha_vencimiento']) ?: PHP_INT_MAX) : PHP_INT_MAX,
            ]);
        $alertasVencimiento = $alertasRequisitos
            ->concat($alertasAdicionales)
            ->sortBy('_orden_ts')
            ->take(3)
            ->map(fn (array $alerta): array => collect($alerta)->except('_orden_ts')->all())
            ->values();

        $adicionalesFiltrados = $adicionalesEnAlcance->filter(function (array $d) use ($filters): bool {
            if (isset($filters['etapa']) && $d['requisito']['etapa']['orden'] !== (int) $filters['etapa']) {
                return false;
            }
            if (isset($filters['tipo']) && $d['tipo_documento_codigo'] !== $filters['tipo']) {
                return false;
            }

            return match ($filters['vencimiento'] ?? 'todos') {
                'proximos_30_dias' => $d['estado_vencimiento'] === 'proximo', 'vencidos' => $d['estado_vencimiento'] === 'vencido',
                'sin_fecha' => $d['fecha_vencimiento'] === null, default => true,
            };
        });
        $filtrados = $filtrados->concat($adicionalesFiltrados)->sortByDesc('created_at')->values();
        $rutas = app(MisRutas::class)->para($user);
        $destinos = $requisitos->where('visible_en_roadmap', true)->map(fn (RequisitoRoadmap $req): array => [
            'tipo' => 'requisito', 'id' => $req->id, 'ruta_id' => 'exportacion:'.$req->predio_id,
            'predio_id' => $req->predio_id, 'nombre' => $req->nombre,
            'tipos' => $this->checklistDel($req),
            'etiqueta' => $req->predio?->cultivo.' · '.$req->predio?->nombre_unidad.' · '.$req->nombre,
        ])->concat(PasoCertificacion::whereHas('certificacion.organizacionProductora', fn ($q) => $q->where('user_id', $user->id))
            ->with('certificacion.predio')->get()->map(fn (PasoCertificacion $paso): array => [
                'tipo' => 'certificacion', 'id' => $paso->id, 'ruta_id' => 'certificacion:'.$paso->certificacion_id,
                'predio_id' => $paso->certificacion->predio_id, 'nombre' => $paso->nombre,
                'tipos' => $paso->documentos_esperados ?? [],
                'etiqueta' => data_get($paso->certificacion->alcance, 'cultivo').' · '.$paso->certificacion->nombre.' · '.$paso->nombre,
            ]))->values();

        return Inertia::render('expediente/index', [
            'documentos' => $filtrados,
            'rutas' => $rutas, 'destinos' => $destinos,
            'seleccion' => $request->only(['ruta', 'predio_id', 'subir', 'paso_id']),
            'filters' => [
                'etapa' => isset($filters['etapa']) ? (int) $filters['etapa'] : null,
                'tipo' => $filters['tipo'] ?? null,
                'vencimiento' => $filters['vencimiento'] ?? 'todos',
            ],
            'filter_options' => [
                'etapas' => $etapas,
                'tipos' => $tipos->concat($adicionalesEnAlcance->pluck('tipo_documento_codigo')->filter()->unique()->map(fn (string $c): array => ['codigo' => $c, 'nombre' => str_replace('_', ' ', $c)]))->unique('codigo')->values(),
            ],
            'resumen' => [
                'total_documentos' => $documentos->count() + $adicionales->count(),
                'checklist_organizado' => $checklists->sum(fn (array $checklist): int => collect($checklist['items'])->where('organizado', true)->count()),
                'checklist_total' => $checklists->sum(fn (array $checklist): int => count($checklist['items'])),
                'bytes_usados' => (int) $documentos->sum('tamano_bytes') + (int) $adicionales->sum('tamano_bytes'),
                'proximos_30_dias' => $cantidadProxima + $adicionalesEnAlcance->where('estado_vencimiento', 'proximo')->count(),
                'vencidos' => $cantidadVencida + $adicionalesEnAlcance->where('estado_vencimiento', 'vencido')->count(),
                'limite_documentos' => (int) config('expediente.max_archivos_por_usuario'),
                'limite_bytes' => (int) config('expediente.max_bytes_por_usuario'),
                'eliminacion_automatica' => (bool) config('expediente.eliminacion_automatica'),
            ],
            'checklists' => $checklists,
            'alertas_vencimiento' => $alertasVencimiento,
        ]);
    }

    public function store(Request $request, ArchivosExpediente $archivos): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', 'in:requisito,certificacion'], 'paso_id' => ['required', 'integer'],
            'operacion' => ['required', 'uuid'], 'archivos' => ['required', 'array', 'min:1', 'max:20'],
            'archivos.*' => ArchivosExpediente::reglas()['archivo'],
            ...collect(ArchivosExpediente::reglas())->except('archivo')->all(),
        ]);
        $destino = $datos['tipo'] === 'requisito'
            ? RequisitoRoadmap::whereHas('predio', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail((int) $datos['paso_id'])
            : PasoCertificacion::whereHas('certificacion.organizacionProductora', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail((int) $datos['paso_id']);
        $guardados = [];
        try {
            DB::transaction(function () use ($request, $datos, $destino, $archivos, &$guardados): void {
                User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $anterior = DB::table('cargas_directas')->where('user_id', $request->user()->id)->where('operacion', $datos['operacion'])->first();
                if ($anterior) {
                    abort_unless($anterior->tipo === $datos['tipo'] && (int) $anterior->paso_id === (int) $datos['paso_id'], 409);

                    return;
                }
                foreach ($datos['archivos'] as $archivo) {
                    $guardados[] = $archivos->guardar($request->user(), $destino, $archivo, $datos)->ruta_archivo;
                }
                DB::table('cargas_directas')->insert(['user_id' => $request->user()->id, 'operacion' => $datos['operacion'], 'tipo' => $datos['tipo'], 'paso_id' => $destino->id, 'created_at' => now(), 'updated_at' => now()]);
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($guardados);
            throw $error;
        }

        return back()->with('success', 'Archivos guardados en el paso seleccionado.');
    }

    /** @return array{orden: int, nombre: string} */
    private function etapaDel(?RequisitoRoadmap $requisito): array
    {
        $ruta = data_get($requisito?->origen_regla, 'ruta', []);
        $orden = (int) ($ruta['orden_etapa'] ?? 99);

        return [
            'orden' => $orden,
            'nombre' => (string) ($ruta['etapa_nombre'] ?? 'Otros requisitos'),
        ];
    }

    /** @param Collection<int, DocumentoRequisito> $documentos */
    private function nombreTipo(string $codigo, $documentos): string
    {
        $requisito = $documentos->first(fn (DocumentoRequisito $documento): bool => $documento->tipo_documento_codigo === $codigo)?->requisitoRoadmap;
        $lista = $requisito?->versionRequisito->documentos_organizacion
            ?? data_get($requisito?->origen_regla, 'documentos_organizacion', []);

        $item = collect(is_array($lista) ? $lista : [])->firstWhere('codigo', $codigo);

        return is_array($item) && is_string($item['nombre'] ?? null)
            ? $item['nombre']
            : str_replace('_', ' ', $codigo);
    }

    /** @return array<int, array<string, mixed>> */
    private function checklistDel(RequisitoRoadmap $requisito): array
    {
        $desdeVersion = $requisito->versionRequisito?->documentos_organizacion;

        if (is_array($desdeVersion)) {
            return $desdeVersion;
        }

        $desdeCaptura = data_get($requisito->origen_regla, 'documentos_organizacion', []);

        return is_array($desdeCaptura) ? $desdeCaptura : [];
    }

    private function estadoVencimiento(DocumentoRequisito $documento, CarbonInterface $hoy, CarbonInterface $proximosHasta): string
    {
        if ($documento->fecha_vencimiento === null) {
            return 'sin_fecha';
        }

        if ($documento->fecha_vencimiento->isBefore($hoy)) {
            return 'vencido';
        }

        return $documento->fecha_vencimiento->betweenIncluded($hoy, $proximosHasta)
            ? 'proximo'
            : 'vigente';
    }
}
