<?php

namespace App\Http\Controllers;

use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\OrganizacionProductora;
use App\Models\PasoCertificacion;
use App\Models\User;
use App\Services\Certificaciones\CatalogoCertificaciones;
use App\Services\Seguimiento\EvidenciasCertificacion;
use App\Services\Seguimiento\TransicionesAvance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CertificacionController extends Controller
{
    public function __construct(private readonly CatalogoCertificaciones $catalogo) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->organizacionIndividual($user);

        $organizaciones = $user->organizacionesProductoras()
            ->with(['certificaciones.predio', 'certificaciones.pasos'])
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get()
            ->map(fn (OrganizacionProductora $organizacion): array => [
                'id' => $organizacion->id,
                'nombre' => $organizacion->nombre,
                'tipo' => $organizacion->tipo,
                'ruc' => $organizacion->ruc,
                'cantidad_miembros' => $organizacion->cantidad_miembros,
                'certificaciones' => $organizacion->certificaciones->map(fn (Certificacion $certificacion): array => $this->resumen($certificacion))->values(),
            ])->values();

        return Inertia::render('certificaciones/index', [
            'organizaciones' => $organizaciones,
            'predios' => $user->predios()->whereNull('archivado_en')->latest()->get(['id', 'nombre_unidad', 'cultivo', 'variedad', 'campana']),
            'catalogo' => $this->catalogo->disponibles(),
            'nueva' => $request->boolean('nueva'),
            'predio_seleccionado' => $user->predios()->whereKey($request->integer('predio_id'))->value('id'),
        ]);
    }

    public function storeOrganizacion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'tipo' => ['required', Rule::in(['asociacion', 'cooperativa'])],
            'ruc' => ['nullable', 'digits:11'],
            'representante_legal' => ['nullable', 'string', 'max:255'],
            'cantidad_miembros' => ['nullable', 'integer', 'min:2', 'max:100000'],
        ]);

        $request->user()->organizacionesProductoras()->create($validated);

        return back()->with('success', 'Organización registrada. Ahora puedes iniciar una certificación para ella.');
    }

    public function store(Request $request): RedirectResponse
    {
        $availableCodes = collect($this->catalogo->disponibles())->pluck('codigo')->all();
        $validated = $request->validate([
            'organizacion_productora_id' => ['required', 'integer'],
            'predio_id' => ['nullable', 'integer'],
            'codigo' => ['required', Rule::in($availableCodes)],
            'exigida_por_comprador' => ['boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $organizacion = $user->organizacionesProductoras()->findOrFail((int) $validated['organizacion_productora_id']);
        $predio = isset($validated['predio_id'])
            ? $user->predios()->findOrFail((int) $validated['predio_id'])
            : null;

        $template = $this->catalogo->obtener($validated['codigo']);
        $certificacion = DB::transaction(function () use ($user, $organizacion, $predio, $validated, $template): Certificacion {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $certificacion = Certificacion::query()->firstOrCreate(
                [
                    'organizacion_productora_id' => $organizacion->id,
                    'predio_id' => $predio?->id,
                    'codigo' => $validated['codigo'],
                ],
                [
                    'nombre' => $template['nombre'],
                    'estado' => 'en_preparacion',
                    'exigida_por_comprador' => $validated['exigida_por_comprador'] ?? false,
                    'alcance' => [
                        'cultivo' => $predio?->cultivo,
                        'variedad' => $predio?->variedad,
                        'predio' => $predio?->nombre_unidad,
                        'tipo_organizacion' => $organizacion->tipo,
                        'campana' => $predio?->getAttribute('campana'),
                        'mercado_destino' => $predio?->mercado_destino,
                        'fuentes' => $template['fuentes'],
                        'nota' => 'Esta ruta organiza evidencias y no sustituye la evaluación de una autoridad o certificadora.',
                    ],
                ],
            );

            if ($certificacion->getAttribute('archivado_en')) {
                $certificacion->update(['archivado_en' => null]);
            }
            $this->asegurarPasos($certificacion);

            return $certificacion;
        });

        return redirect()->route('certificaciones.show', $certificacion)
            ->with('success', 'Ruta de certificación creada. Organiza la evidencia de cada paso antes de solicitar la auditoría.');
    }

    public function show(Request $request, Certificacion $certificacion): Response
    {
        $this->authorizeCertificacion($request, $certificacion);
        // Recupera rutas creadas durante una interrupción previa, cuando aún
        // no estaban disponibles las tablas de pasos y documentos.
        $this->asegurarPasos($certificacion);
        $certificacion->load(['organizacionProductora', 'predio', 'pasos.documentos']);
        $plantilla = $this->catalogo->obtener($certificacion->codigo);
        $fuentesPorPaso = collect($plantilla['pasos'])
            ->mapWithKeys(fn (array $paso): array => [$paso['codigo'] => $paso['fuentes'] ?: ($plantilla['fuentes'])]);

        return Inertia::render('certificaciones/show', [
            'certificacion' => [
                'id' => $certificacion->id,
                'codigo' => $certificacion->codigo,
                'nombre' => $certificacion->nombre,
                'estado' => $certificacion->estado,
                'entidad_certificadora' => $certificacion->entidad_certificadora,
                'numero_certificado' => $certificacion->numero_certificado,
                'fecha_emision' => $certificacion->fecha_emision?->toDateString(),
                'fecha_vencimiento' => $certificacion->fecha_vencimiento?->toDateString(),
                'exigida_por_comprador' => $certificacion->exigida_por_comprador,
                'alcance' => $certificacion->alcance,
                'organizacion' => [
                    'nombre' => $certificacion->organizacionProductora->nombre,
                    'tipo' => $certificacion->organizacionProductora->tipo,
                    'cantidad_miembros' => $certificacion->organizacionProductora->cantidad_miembros,
                ],
                'predio' => $certificacion->predio ? ['id' => $certificacion->predio->id, 'nombre_unidad' => data_get($certificacion->alcance, 'predio') ?? $certificacion->predio->nombre_unidad, 'cultivo' => data_get($certificacion->alcance, 'cultivo') ?? $certificacion->predio->cultivo, 'variedad' => data_get($certificacion->alcance, 'variedad') ?? $certificacion->predio->variedad] : null,
                'pasos' => $certificacion->pasos->map(fn (PasoCertificacion $paso): array => [
                    'id' => $paso->id,
                    'codigo' => $paso->codigo,
                    'nombre' => $paso->nombre,
                    'descripcion' => $paso->descripcion,
                    'orden' => $paso->orden,
                    'estado' => $paso->estado,
                    'documentos_esperados' => $paso->documentos_esperados ?? [],
                    'exclusiones' => $paso->getAttribute('exclusiones'),
                    // Las rutas existentes creadas antes de esta mejora no
                    // tenían fuentes por paso. Se entrega la fuente oficial
                    // actual del catálogo también para esos expedientes.
                    'fuentes' => filled($paso->fuentes)
                        ? $paso->fuentes
                        : ($fuentesPorPaso->get($paso->codigo) ?? ($plantilla['fuentes'])),
                    'documentos' => $paso->documentos->map(fn (DocumentoCertificacion $documento): array => [
                        'id' => $documento->id,
                        'titulo' => $documento->titulo,
                        'tipo_documento_codigo' => $documento->tipo_documento_codigo,
                        'nombre_original' => $documento->nombre_original,
                        'fecha_documento' => $documento->fecha_documento?->toDateString(),
                        'fecha_vencimiento' => $documento->fecha_vencimiento?->toDateString(),
                    ])->values(),
                ])->values(),
            ],
        ]);
    }

    public function updatePaso(Request $request, PasoCertificacion $paso): RedirectResponse
    {
        $paso->loadMissing('certificacion.organizacionProductora');
        $this->authorizeCertificacion($request, $paso->certificacion);

        $validated = $request->validate(['estado' => ['required', Rule::in(['por_organizar', 'en_proceso', 'organizado'])], 'estado_esperado' => ['nullable', 'string']]);
        if ($validated['estado'] === 'organizado' && ! app(EvidenciasCertificacion::class)->estado($paso)['completo']) {
            throw ValidationException::withMessages(['estado' => 'Completa la lista aplicable, confirma la vigencia o ausencia de caducidad y renueva los archivos vencidos.']);
        }
        app(TransicionesAvance::class)->cambiar($paso, $validated['estado'], $validated['estado_esperado'] ?? $paso->estado);

        return back()->with('success', $validated['estado'] === 'organizado'
            ? 'Paso marcado como evidencia organizada. Esto no equivale a una aprobación de la certificadora.'
            : 'Paso marcado nuevamente como pendiente de organizar.');
    }

    private function organizacionIndividual(User $user): OrganizacionProductora
    {
        return $user->organizacionesProductoras()->firstOrCreate(
            ['tipo' => 'individual'],
            ['nombre' => $user->unidad_productiva ?: 'Mi unidad productiva'],
        );
    }

    private function authorizeCertificacion(Request $request, Certificacion $certificacion): void
    {
        $certificacion->loadMissing('organizacionProductora');
        abort_unless($certificacion->organizacionProductora?->user_id === $request->user()->id, 403);
    }

    private function asegurarPasos(Certificacion $certificacion): void
    {
        if (! $certificacion->pasos()->exists()) {
            $this->catalogo->crearPasos($certificacion);
        }
    }

    /** @return array<string, mixed> */
    private function resumen(Certificacion $certificacion): array
    {
        $total = $certificacion->pasos->count();
        $organizados = $certificacion->pasos->where('estado', 'organizado')->count();

        return [
            'id' => $certificacion->id,
            'codigo' => $certificacion->codigo,
            'nombre' => $certificacion->nombre,
            'estado' => $certificacion->estado,
            'fecha_vencimiento' => $certificacion->fecha_vencimiento?->toDateString(),
            'predio_nombre' => data_get($certificacion->alcance, 'predio') ?? $certificacion->predio?->nombre_unidad,
            'cultivo' => data_get($certificacion->alcance, 'cultivo') ?? $certificacion->predio?->cultivo,
            'campana' => data_get($certificacion->alcance, 'campana') ?? $certificacion->predio?->getAttribute('campana'),
            'archivada' => $certificacion->getAttribute('archivado_en') !== null,
            'pasos_total' => $total,
            'pasos_organizados' => $organizados,
        ];
    }
}
