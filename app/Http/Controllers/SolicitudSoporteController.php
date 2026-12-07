<?php

namespace App\Http\Controllers;

use App\Enums\RolUsuario;
use App\Http\Requests\StoreMensajeSoporteRequest;
use App\Http\Requests\StoreSolicitudSoporteRequest;
use App\Models\Certificacion;
use App\Models\DocumentoCompartidoSoporte;
use App\Models\RegistroAuditoria;
use App\Models\RequisitoRoadmap;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Services\Roadmap\MisRutas;
use App\Services\Seguimiento\ArchivosExpediente;
use App\Services\Soporte\AtencionSoporte;
use App\Services\Soporte\PresentacionSoporte;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SolicitudSoporteController extends Controller
{
    public function __construct(private AtencionSoporte $atencion, private PresentacionSoporte $presentacion) {}

    public function index(Request $request): Response
    {
        $query = $this->presentacion->consulta($request->user())->with('solicitante:id,name', 'asesor:id,name');
        $filters = $request->validate(['estado' => ['nullable', 'in:abierto,en_atencion,esperando_agricultor,resuelto,cerrado'], 'prioridad' => ['nullable', Rule::in(SolicitudSoporte::PRIORIDADES)], 'q' => ['nullable', 'string', 'max:150'], 'tema' => ['nullable', 'in:app,requisito,documentos,certificacion,otro'], 'asesor_id' => ['nullable', 'integer'], 'asignacion' => ['nullable', 'in:todas,sin_asignar,asignados'], 'sin_leer' => ['nullable', 'boolean'], 'desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])]]);
        if ($request->user()->hasRole(RolUsuario::Administrador)) {
            $filters['asignacion'] ??= 'sin_asignar';
            if ($filters['asignacion'] === 'sin_asignar') {
                $query->whereNull('asesor_id')->whereIn('estado', ['abierto', 'en_atencion', 'esperando_agricultor']);
            } elseif ($filters['asignacion'] === 'asignados') {
                $query->whereNotNull('asesor_id');
            }
        }
        if ($request->boolean('sin_leer')) {
            $this->presentacion->sinLeer($query, $request->user());
        }
        if (! empty($filters['estado'])) {
            $query->where('estado', $filters['estado']);
        }
        if (! empty($filters['prioridad'])) {
            $query->where('prioridad', $filters['prioridad']);
        }
        if (! empty($filters['tema'])) {
            $query->where('tema', $filters['tema']);
        }
        if (! empty($filters['desde'])) {
            $query->whereDate('created_at', '>=', $filters['desde']);
        }
        if (! empty($filters['hasta'])) {
            $query->whereDate('created_at', '<=', $filters['hasta']);
        }
        if ($request->user()->hasRole(RolUsuario::Administrador) && $request->filled('asesor_id')) {
            $query->where('asesor_id', $filters['asesor_id']);
        }
        if (! empty($filters['q'])) {
            $query->where(function ($q) use ($filters): void {
                $q->where('codigo', 'like', '%'.$filters['q'].'%')->orWhere('asunto', 'like', '%'.$filters['q'].'%')->orWhereHas('solicitante', fn ($sq) => $sq->where('name', 'like', '%'.$filters['q'].'%'));
            });
        }
        $casos = $query->orderByDesc('ultima_actividad_en')->orderByDesc('id')->paginate(20)->withQueryString();
        $leidos = DB::table('lecturas_soporte')->where('user_id', $request->user()->id)->whereIn('solicitud_soporte_id', $casos->pluck('id'))->pluck('ultimo_mensaje_id', 'solicitud_soporte_id');
        $ultimos = DB::table('mensajes_soporte')->whereIn('solicitud_soporte_id', $casos->pluck('id'))->where('autor_id', '!=', $request->user()->id)->selectRaw('solicitud_soporte_id, max(id) as ultimo')->groupBy('solicitud_soporte_id')->pluck('ultimo', 'solicitud_soporte_id');
        $casos->through(fn (SolicitudSoporte $caso): array => ['id' => $caso->id, 'codigo' => $caso->codigo, 'asunto' => $caso->asunto, 'tema' => $caso->tema, 'prioridad' => $caso->prioridad, 'estado' => $caso->estado, 'agricultor' => $caso->solicitante->name ?? 'Cuenta eliminada', 'asesor' => $caso->asesor?->name, 'sin_leer' => (int) ($ultimos[$caso->id] ?? 0) > (int) ($leidos[$caso->id] ?? 0), 'fecha' => $caso->ultima_actividad_en->toIso8601String()]);

        return Inertia::render('soporte/index', ['casos' => $casos, 'filtros' => $filters, 'asesores' => $request->user()->hasRole(RolUsuario::Administrador) ? User::where('rol', 'asesor')->orderBy('name')->get(['id', 'name']) : []]);
    }

    public function create(Request $request): Response
    {
        $contexto = null;
        if ($request->filled('requisito_roadmap_id') && $request->filled('certificacion_id')) {
            abort(422, 'Selecciona un solo contexto de ayuda.');
        }
        $predioQueryId = $request->filled('predio_id') ? $request->integer('predio_id') : null;
        if ($predioQueryId !== null) {
            abort_unless($request->user()->predios()->whereKey($predioQueryId)->exists(), 404);
        }
        if ($request->filled('requisito_roadmap_id')) {
            $req = RequisitoRoadmap::with(['predio', 'versionRequisito'])->findOrFail($request->integer('requisito_roadmap_id'));
            abort_unless($req->predio?->user_id === $request->user()->id, 404);
            abort_if($predioQueryId !== null && $predioQueryId !== (int) $req->predio_id, 422, 'El terreno seleccionado no corresponde al requisito indicado.');
            $contexto = [
                'tipo' => 'requisito', 'predio_id' => $req->predio_id,
                'id' => $req->id,
                'nombre' => $req->nombre,
                'codigo' => $req->codigo_tramite,
                'etapa' => data_get($req->origen_regla, 'ruta.etapa_nombre'),
                'cultivo' => $req->predio->cultivo,
                'variedad' => $req->predio->variedad,
                'mercado' => $req->predio->mercado_destino,
                'guia' => data_get($req->origen_regla, 'instruccion_productor.resumen'),
            ];
        } elseif ($request->filled('certificacion_id')) {
            $cert = Certificacion::with(['organizacionProductora', 'predio'])->findOrFail($request->integer('certificacion_id'));
            abort_unless($cert->organizacionProductora?->user_id === $request->user()->id, 404);
            abort_if($predioQueryId !== null && ($cert->predio_id === null || $predioQueryId !== (int) $cert->predio_id), 422, 'El terreno seleccionado no corresponde a la certificación indicada.');
            $contexto = [
                'tipo' => 'certificacion',
                'predio_id' => $cert->predio_id,
                'id' => $cert->id,
                'nombre' => $cert->nombre,
                'codigo' => $cert->codigo,
                'cultivo' => data_get($cert->alcance, 'cultivo') ?? $cert->predio?->cultivo,
                'variedad' => data_get($cert->alcance, 'variedad') ?? $cert->predio?->variedad,
                'mercado' => null,
                'etapa' => null,
                'guia' => null,
            ];
        }

        $contextos = app(MisRutas::class)->para($request->user())->where('archivada', false)->map(fn (array $ruta): array => [
            'tipo' => $ruta['tipo'], 'id' => $ruta['id'], 'predio_id' => $ruta['predio_id'],
            'nombre' => $ruta['nombre'], 'cultivo' => $ruta['cultivo'], 'variedad' => $ruta['variedad'],
            'campana' => $ruta['campana'], 'etiqueta' => implode(' · ', array_filter([$ruta['cultivo'], $ruta['variedad'], $ruta['campana'], $ruta['nombre']])),
        ])->values();
        if (! $contexto && $request->filled('predio_id')) {
            $contexto = $contextos->first(fn (array $item): bool => $item['tipo'] === 'exportacion' && $item['id'] === $request->integer('predio_id'));
            abort_unless($contexto !== null, 404);
        }

        return Inertia::render('soporte/crear', ['archivos' => $this->presentacion->archivos($request->user()), 'contexto' => $contexto, 'contextos' => $contextos]);
    }

    public function store(StoreSolicitudSoporteRequest $request): RedirectResponse
    {
        $caso = $this->atencion->crear($request->user(), $request->validated());

        return to_route('ayuda.solicitudes.show', $caso)->with('success', 'Solicitud registrada.');
    }

    public function show(Request $request, SolicitudSoporte $solicitud): Response
    {
        $datos = $this->presentacion->detalle($request->user(), $solicitud);
        $ultimoMensaje = $solicitud->mensajes->max('id') ?? 0;
        DB::table('lecturas_soporte')->upsert([['solicitud_soporte_id' => $solicitud->id, 'user_id' => $request->user()->id, 'ultimo_mensaje_id' => $ultimoMensaje, 'updated_at' => now(), 'created_at' => now()]], ['solicitud_soporte_id', 'user_id'], ['updated_at']);
        DB::table('lecturas_soporte')->where('solicitud_soporte_id', $solicitud->id)->where('user_id', $request->user()->id)->where('ultimo_mensaje_id', '<', $ultimoMensaje)->update(['ultimo_mensaje_id' => $ultimoMensaje]);

        return Inertia::render('soporte/show', ['caso' => $datos, 'archivos' => $this->presentacion->archivos($request->user()),
            'asesores' => $request->user()->hasRole(RolUsuario::Administrador) ? User::where('rol', 'asesor')->where('estado_cuenta', 'activo')->withCount(['casosAsignados as abiertos' => fn ($q) => $q->whereIn('estado', ['abierto', 'en_atencion', 'esperando_agricultor'])])->get(['id', 'name']) : []]);
    }

    public function mensaje(StoreMensajeSoporteRequest $request, SolicitudSoporte $solicitud): RedirectResponse
    {
        $this->atencion->responder($request->user(), $solicitud, $request->validated());

        return back()->with('success', 'Respuesta enviada.');
    }

    public function asignar(Request $request, SolicitudSoporte $solicitud): RedirectResponse
    {
        $datos = $request->validate(['asesor_id' => ['nullable', 'integer'], 'revision' => ['required', 'integer'], 'motivo' => ['required', 'string', 'min:5', 'max:255']]);
        $this->atencion->asignar($request->user(), $solicitud, isset($datos['asesor_id']) ? (int) $datos['asesor_id'] : null, (int) $datos['revision'], $datos['motivo']);

        return back()->with('success', 'Asignación actualizada.');
    }

    public function estado(Request $request, SolicitudSoporte $solicitud): RedirectResponse
    {
        $datos = $request->validate(['accion' => ['required', 'in:esperando_agricultor,en_atencion,resuelto,confirmar,cancelar,reabrir'], 'revision' => ['required', 'integer'], 'motivo' => ['nullable', 'string', 'max:3000']]);
        $this->atencion->estado($request->user(), $solicitud, $datos['accion'], (int) $datos['revision'], $datos['motivo'] ?? '');

        return back()->with('success', 'Estado actualizado.');
    }

    public function compartir(Request $request, SolicitudSoporte $solicitud): RedirectResponse
    {
        $datos = $request->validate(['documento' => ['required', 'string', 'regex:/^(requisito|certificacion|adjunto):[1-9][0-9]*$/'], 'revision' => ['required', 'integer'], 'consentimiento' => ['required', 'accepted']]);
        $this->atencion->compartir($request->user(), $solicitud, $datos['documento'], (int) $datos['revision']);

        return back()->with('success', 'Documento compartido.');
    }

    public function revocar(Request $request, SolicitudSoporte $solicitud, DocumentoCompartidoSoporte $comparticion): RedirectResponse
    {
        $datos = $request->validate(['revision' => ['required', 'integer']]);
        $this->atencion->revocar($request->user(), $solicitud, $comparticion, (int) $datos['revision']);

        return back()->with('success', 'Acceso retirado.');
    }

    public function descargar(Request $request, SolicitudSoporte $solicitud, DocumentoCompartidoSoporte $comparticion): StreamedResponse
    {
        $documento = DB::transaction(function () use ($request, $solicitud, $comparticion) {
            $caso = SolicitudSoporte::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            abort_unless(Gate::forUser($request->user())->allows('download', $caso) && $comparticion->solicitud_soporte_id === $caso->id, 404);
            $vinculo = DocumentoCompartidoSoporte::whereKey($comparticion->id)->firstOrFail();
            $archivo = $vinculo->archivo();
            abort_unless($vinculo->revocado_en === null && $archivo && $archivo->user_id === $caso->solicitante_id, 404);
            abort_unless(Storage::disk('local')->exists($archivo->ruta_archivo), 404);
            RegistroAuditoria::registrar($request->user(), 'Documento descargado por soporte', $caso, ['comparticion_id' => $vinculo->id]);

            return $archivo;
        }, 3);

        return ArchivosExpediente::descargar($documento->ruta_archivo, $documento->nombre_original);
    }
}
