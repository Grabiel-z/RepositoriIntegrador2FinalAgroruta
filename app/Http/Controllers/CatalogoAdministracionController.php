<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVersionRequisitoRequest;
use App\Models\CatalogoRequisito;
use App\Models\FuenteRegulatoria;
use App\Models\Predio;
use App\Models\RegistroAuditoria;
use App\Models\VersionRequisito;
use App\Services\Administracion\PublicacionCatalogo;
use App\Services\Roadmap\RoadmapRuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CatalogoAdministracionController extends Controller
{
    public function index(Request $request): Response
    {
        $datos = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = CatalogoRequisito::with('versiones.fuenteRegulatoria');
        if (! empty($datos['q'])) {
            $query->where(fn ($q) => $q->where('codigo', 'like', '%'.$datos['q'].'%')->orWhere('nombre', 'like', '%'.$datos['q'].'%'));
        }

        return Inertia::render('administracion/catalogo', ['catalogo' => $query->orderBy('codigo')->paginate(20)->withQueryString(), 'filtros' => $datos]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['codigo' => ['required', 'string', 'max:80', 'regex:/^[A-Z0-9_-]+$/', 'unique:catalogo_requisitos,codigo'], 'nombre' => ['required', 'string', 'max:255'], 'categoria' => ['required', 'in:legal,destino,comercial']]);
        $catalogo = CatalogoRequisito::create($datos);
        $catalogo->forceFill(['gestion_administrativa' => true])->save();
        RegistroAuditoria::registrar($request->user(), 'Requisito de catálogo creado', $catalogo);

        return to_route('administracion.catalogo.show', $catalogo);
    }

    public function show(CatalogoRequisito $requisito): Response
    {
        return Inertia::render('administracion/version', ['catalogo' => $requisito->load('versiones'), 'fuentes' => FuenteRegulatoria::orderBy('titulo')->get(), 'dependencias' => CatalogoRequisito::whereKeyNot($requisito->id)->get(['codigo', 'nombre']), 'version' => null, 'preview' => null]);
    }

    public function edit(CatalogoRequisito $requisito, VersionRequisito $version): Response
    {
        abort_unless($version->catalogo_requisito_id === $requisito->id, 404);

        $anterior = $requisito->versiones()->whereKeyNot($version->id)->where('estado_catalogo', 'activo')->latest('id')->first();
        $diferencias = [];
        foreach (['explicacion', 'instruccion_productor', 'condiciones', 'dependencias', 'evidencias_esperadas', 'documentos_organizacion', 'configuracion_costo', 'fuente_regulatoria_id', 'vigente_desde', 'vigente_hasta', 'etapa_codigo', 'orden_etapa', 'orden_paso'] as $campo) {
            if (json_encode($anterior?->getAttribute($campo)) !== json_encode($version->getAttribute($campo))) {
                $diferencias[] = ['campo' => $campo, 'anterior' => $anterior?->getAttribute($campo), 'nuevo' => $version->getAttribute($campo)];
            }
        }

        return Inertia::render('administracion/version', ['catalogo' => $requisito->load('versiones'), 'fuentes' => FuenteRegulatoria::orderBy('titulo')->get(), 'dependencias' => CatalogoRequisito::whereKeyNot($requisito->id)->get(['codigo', 'nombre']), 'version' => $version, 'preview' => session('catalogo_preview'), 'diferencias' => $diferencias, 'version_anterior' => $anterior?->version, 'previsualizada' => session('catalogo_verificado.'.$version->id) === hash('sha256', serialize($version->getAttributes()))]);
    }

    public function guardar(StoreVersionRequisitoRequest $request, CatalogoRequisito $requisito, PublicacionCatalogo $publicacion): RedirectResponse
    {
        $version = $publicacion->guardar($request->user(), $requisito, null, $request->validated());

        return to_route('administracion.catalogo.versiones.edit', [$requisito, $version])->with('success', 'Borrador creado.');
    }

    public function actualizar(StoreVersionRequisitoRequest $request, CatalogoRequisito $requisito, VersionRequisito $version, PublicacionCatalogo $publicacion): RedirectResponse
    {
        $publicacion->guardar($request->user(), $requisito, $version, $request->validated());

        return back()->with('success', 'Borrador guardado.');
    }

    public function clonar(Request $request, CatalogoRequisito $requisito, VersionRequisito $version): RedirectResponse
    {
        abort_unless($version->catalogo_requisito_id === $requisito->id, 404);
        $datos = $request->validate(['version' => ['required', 'string', 'max:40', 'regex:/^[a-zA-Z0-9._-]+$/']]);
        $nuevo = DB::transaction(function () use ($request, $requisito, $version, $datos): VersionRequisito {
            CatalogoRequisito::whereKey($requisito->id)->lockForUpdate()->firstOrFail();
            if ($requisito->versiones()->where('version', $datos['version'])->exists()) {
                throw ValidationException::withMessages(['version' => 'La versión ya existe.']);
            }
            $nuevo = $version->replicate(['publicado_por', 'publicado_en', 'motivo_publicacion']);
            $nuevo->forceFill(['version' => $datos['version'], 'estado_catalogo' => 'borrador', 'gestion_administrativa' => true])->save();
            RegistroAuditoria::registrar($request->user(), 'Versión clonada', $nuevo);

            return $nuevo;
        }, 3);

        return to_route('administracion.catalogo.versiones.edit', [$requisito, $nuevo]);
    }

    public function publicar(Request $request, CatalogoRequisito $requisito, VersionRequisito $version, PublicacionCatalogo $publicacion): RedirectResponse
    {
        abort_unless($version->catalogo_requisito_id === $requisito->id, 404);
        $datos = $request->validate(['motivo' => ['required', 'string', 'min:5', 'max:1000'], 'current_password' => ['required', 'current_password']]);
        if ($request->session()->get('catalogo_verificado.'.$version->id) !== hash('sha256', serialize($version->getAttributes()))) {
            throw ValidationException::withMessages(['publicacion' => 'Previsualiza la versión guardada con un perfil aplicable antes de publicarla.']);
        }
        $publicacion->publicar($request->user(), $version, $datos['motivo']);
        $request->session()->forget('catalogo_verificado.'.$version->id);

        return back()->with('success', 'Versión publicada. Los expedientes existentes se conservan.');
    }

    public function deshabilitar(Request $request, CatalogoRequisito $requisito, VersionRequisito $version): RedirectResponse
    {
        abort_unless($version->catalogo_requisito_id === $requisito->id, 404);
        $datos = $request->validate(['motivo' => ['required', 'string', 'min:5', 'max:1000'], 'current_password' => ['required', 'current_password']]);
        $version->forceFill(['estado_catalogo' => 'deshabilitado', 'gestion_administrativa' => true, 'motivo_publicacion' => $datos['motivo']])->save();
        RegistroAuditoria::registrar($request->user(), 'Versión deshabilitada', $version, ['motivo' => $datos['motivo']]);

        return back()->with('success', 'Versión deshabilitada sin borrar expedientes.');
    }

    public function preview(Request $request, CatalogoRequisito $requisito, VersionRequisito $version, RoadmapRuleEngine $motor): RedirectResponse
    {
        abort_unless($version->catalogo_requisito_id === $requisito->id, 404);
        $datos = $request->validate(['cultivo' => ['required', 'string', 'max:100'], 'variedad' => ['required', 'string', 'max:100'], 'presentacion' => ['required', 'in:fresco,congelado,procesado'], 'pais_destino_codigo' => ['required', 'string', 'size:2'], 'perfil_comprador_codigo' => ['nullable', 'string', 'max:40'], 'hectareas' => ['required', 'numeric', 'min:0.01', 'max:9999']]);
        $perfil = new Predio([...$datos, 'mercado_destino' => $datos['pais_destino_codigo'], 'perfil_comprador' => $datos['perfil_comprador_codigo'] ?? '', 'distrito' => 'Perfil de previsualización']);

        $preview = $motor->preview($perfil, $version);
        $request->session()->forget('catalogo_verificado.'.$version->id);
        if (collect($preview)->contains('codigo_tramite', $requisito->codigo)) {
            $request->session()->put('catalogo_verificado.'.$version->id, hash('sha256', serialize($version->getAttributes())));
        }

        return back()->with('catalogo_preview', $preview);
    }

    public function fuentes(): Response
    {
        return Inertia::render('administracion/fuentes', [
            'fuentes' => FuenteRegulatoria::withCount([
                'versionesRequisito',
                'versionesRequisito as versiones_activas_count' => fn ($query) => $query->where('estado_catalogo', 'activo'),
            ])->orderBy('titulo')->get(),
        ]);
    }

    public function fuente(Request $request, ?FuenteRegulatoria $fuente = null): RedirectResponse
    {
        $datos = $request->validate(['codigo' => ['required', 'string', 'max:80', 'regex:/^[A-Z0-9_-]+$/'], 'autoridad' => ['required', 'string', 'max:255'], 'titulo' => ['required', 'string', 'max:255'], 'url' => ['nullable', 'url:http,https', 'max:2048'], 'estado_revision' => ['required', 'in:vigente,por_revisar,retirada'], 'verificada_en' => ['nullable', 'date', 'before_or_equal:today'], 'vigente_desde' => ['nullable', 'date'], 'vigente_hasta' => ['nullable', 'date', 'after_or_equal:vigente_desde'], 'motivo' => ['required', 'string', 'min:5', 'max:255']]);
        $duplicado = FuenteRegulatoria::where('codigo', $datos['codigo']);
        if ($fuente) {
            $duplicado->whereKeyNot($fuente->id);
        }
        if ($duplicado->exists()) {
            return back()->withErrors(['codigo' => 'El código de fuente ya existe.']);
        }
        if ($datos['estado_revision'] === 'vigente' && (empty($datos['verificada_en']) || empty($datos['url']))) {
            return back()->withErrors(['estado_revision' => 'Registra enlace y fecha de revisión para declarar la fuente vigente.']);
        }
        $motivo = $datos['motivo'];
        unset($datos['motivo']);
        $fuente ??= new FuenteRegulatoria;
        $fuente->fill($datos)->forceFill(['gestion_administrativa' => true, 'revisado_por' => $request->user()->id])->save();
        RegistroAuditoria::registrar($request->user(), 'Fuente actualizada', $fuente, ['motivo' => $motivo]);

        return back()->with('success', 'Fuente guardada.');
    }
}
