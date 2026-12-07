<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePersonalRequest;
use App\Models\CatalogoRequisito;
use App\Models\FuenteRegulatoria;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Models\VersionRequisito;
use App\Services\Administracion\GestionCuentas;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdministracionController extends Controller
{
    public function usuarios(Request $request): Response
    {
        $datos = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'rol' => ['nullable', 'in:agricultor,asesor,administrador'], 'estado' => ['nullable', 'in:activo,suspendido,pendiente_activacion'], 'actividad' => ['nullable', 'in:reciente,inactiva_30,sin_casos']]);
        $query = User::query();
        if (! empty($datos['q'])) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$datos['q'].'%')->orWhere('email', 'like', '%'.$datos['q'].'%'));
        }
        if (! empty($datos['rol'])) {
            $query->where('rol', $datos['rol']);
        }
        if (! empty($datos['estado'])) {
            $query->where('estado_cuenta', $datos['estado']);
        }
        $corteActividad = now()->subDays(30);
        if (($datos['actividad'] ?? null) === 'reciente') {
            $query->where(fn ($usuarios) => $usuarios
                ->whereHas('solicitudesSoporte', fn ($solicitudes) => $solicitudes->where('ultima_actividad_en', '>=', $corteActividad))
                ->orWhereHas('casosAsignados', fn ($casos) => $casos->where('ultima_actividad_en', '>=', $corteActividad)));
        }
        if (($datos['actividad'] ?? null) === 'inactiva_30') {
            $this->aplicarSinActividadReciente($query, $corteActividad);
        }
        if (($datos['actividad'] ?? null) === 'sin_casos') {
            $query->doesntHave('solicitudesSoporte')->doesntHave('casosAsignados');
        }

        $base = User::query();
        $inactivas = $this->aplicarSinActividadReciente(clone $base, $corteActividad)->count();

        return Inertia::render('administracion/usuarios', [
            'usuarios' => $query->select('id', 'name', 'email', 'rol', 'estado_cuenta', 'created_at')
                ->withCount(['solicitudesSoporte', 'casosAsignados', 'casosAsignados as abiertos_count' => fn ($q) => $q->whereIn('estado', ['abierto', 'en_atencion', 'esperando_agricultor'])])
                ->withMax('solicitudesSoporte as ultima_solicitud_en', 'ultima_actividad_en')
                ->withMax('casosAsignados as ultimo_caso_en', 'ultima_actividad_en')
                ->orderByDesc('id')->paginate(20)->withQueryString(),
            'filtros' => $datos,
            'resumen' => [
                'activas' => (clone $base)->where('estado_cuenta', 'activo')->count(),
                'pendientes' => (clone $base)->where('estado_cuenta', 'pendiente_activacion')->count(),
                'suspendidas' => (clone $base)->where('estado_cuenta', 'suspendido')->count(),
                'inactivas_30' => $inactivas,
            ],
            'correo_real' => ! in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    /** @param Builder<User> $query
     * @return Builder<User> */
    private function aplicarSinActividadReciente(Builder $query, CarbonInterface $corteActividad): Builder
    {
        return $query->where('created_at', '<', $corteActividad)
            ->whereDoesntHave('solicitudesSoporte', fn ($solicitudes) => $solicitudes->where('ultima_actividad_en', '>=', $corteActividad))
            ->whereDoesntHave('casosAsignados', fn ($casos) => $casos->where('ultima_actividad_en', '>=', $corteActividad));
    }

    public function store(StorePersonalRequest $request, GestionCuentas $cuentas): RedirectResponse
    {
        $cuentas->crear($request->user(), $request->validated());

        return back()->with('success', 'Cuenta creada. La activación depende del correo configurado.');
    }

    public function update(Request $request, User $usuario, GestionCuentas $cuentas): RedirectResponse
    {
        $datos = $request->validate(['rol' => ['nullable', 'in:asesor,administrador'], 'estado_cuenta' => ['nullable', 'in:activo,suspendido'], 'motivo' => ['required', 'string', 'min:5', 'max:255'], 'current_password' => ['required', 'current_password']]);
        $cuentas->actualizar($request->user(), $usuario, $datos['rol'] ?? null, $datos['estado_cuenta'] ?? null, $datos['motivo']);

        return back()->with('success', 'Cuenta actualizada.');
    }

    public function invitar(Request $request, User $usuario, GestionCuentas $cuentas): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $resultado = $cuentas->invitar($request->user(), $usuario);

        return back()->with('success', $resultado === 'passwords.sent' ? 'Enlace de activación enviado por el canal configurado.' : 'No se pudo enviar. Revisa la configuración o espera antes de reintentar.');
    }

    public function actividad(Request $request): Response
    {
        $datos = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'tipo' => ['nullable', 'in:cuentas,solicitudes,catalogo,fuentes'], 'desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])]]);
        $query = RegistroAuditoria::with('actor:id,name');
        if (! empty($datos['q'])) {
            $query->where(fn ($q) => $q->where('accion', 'like', '%'.$datos['q'].'%')->orWhereHas('actor', fn ($actor) => $actor->where('name', 'like', '%'.$datos['q'].'%')));
        }
        if (! empty($datos['desde'])) {
            $query->whereDate('created_at', '>=', $datos['desde']);
        }
        if (! empty($datos['hasta'])) {
            $query->whereDate('created_at', '<=', $datos['hasta']);
        }
        $categorias = $this->categoriasAuditoria();
        $resumen = (clone $query)->selectRaw('recurso_tipo, count(*) as total')->groupBy('recurso_tipo')->pluck('total', 'recurso_tipo');
        if (! empty($datos['tipo'])) {
            $query->whereIn('recurso_tipo', $categorias[$datos['tipo']]);
        }

        return Inertia::render('administracion/actividad', [
            'registros' => $query->orderByDesc('id')->paginate(30)->withQueryString(),
            'filtros' => $datos,
            'resumen' => collect($categorias)->map(fn (array $tipos): int => (int) collect($tipos)->sum(fn (string $tipo): int => (int) ($resumen[$tipo] ?? 0)))->all(),
        ]);
    }

    /** @return array<string, array<int, class-string>> */
    private function categoriasAuditoria(): array
    {
        return [
            'cuentas' => [User::class],
            'solicitudes' => [SolicitudSoporte::class],
            'catalogo' => [CatalogoRequisito::class, VersionRequisito::class],
            'fuentes' => [FuenteRegulatoria::class],
        ];
    }
}
