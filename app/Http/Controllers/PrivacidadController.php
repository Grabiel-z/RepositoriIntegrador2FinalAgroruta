<?php

namespace App\Http\Controllers;

use App\Models\AdjuntoSoporte;
use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudDerecho;
use App\Models\SolicitudSoporte;
use App\Models\UnidadProductiva;
use App\Services\Privacidad\AvisoPrivacidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PrivacidadController extends Controller
{
    public function aviso(AvisoPrivacidad $aviso): Response
    {
        return Inertia::render('privacidad/aviso', ['aviso' => $aviso->contenido()]);
    }

    public function index(Request $request, AvisoPrivacidad $aviso): Response
    {
        return Inertia::render('privacidad/mis-datos', [
            'aviso' => $aviso->contenido(), 'vigente' => $aviso->vigente($request->user()),
            'historial' => DB::table('consentimientos_privacidad')->where('user_id', $request->user()->id)->orderByDesc('id')->limit(30)->get(['version', 'accion', 'registrado_en']),
            'solicitudes' => SolicitudDerecho::where('user_id', $request->user()->id)->latest('id')->limit(50)->get(['id', 'codigo', 'tipo', 'detalle', 'estado', 'respuesta', 'created_at', 'respondida_en']),
            'plazos' => SolicitudDerecho::PLAZOS,
        ]);
    }

    public function aceptar(Request $request, AvisoPrivacidad $aviso): RedirectResponse
    {
        $request->validate(['terms' => ['required', 'accepted'], 'privacy_consent' => ['required', 'accepted']]);
        $aviso->registrar($request->user(), true);

        return to_route('privacidad.index')->with('success', 'Autorización registrada para esta versión del aviso.');
    }

    public function revocar(Request $request, AvisoPrivacidad $aviso): RedirectResponse
    {
        $aviso->registrar($request->user(), false);

        return to_route('privacidad.index')->with('success', 'Autorización revocada. Conservas acceso a privacidad y configuración para ejercer tus derechos. La revisión de supresión no se sustituye por esta revocación.');
    }

    public function solicitar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['tipo' => ['required', Rule::in(array_keys(SolicitudDerecho::PLAZOS))], 'detalle' => ['required', 'string', 'min:10', 'max:3000']]);
        $solicitud = SolicitudDerecho::create([...$datos, 'codigo' => (string) Str::uuid(), 'user_id' => $request->user()->id]);
        RegistroAuditoria::registrar($request->user(), 'Solicitud de derechos recibida', $solicitud, ['tipo' => $solicitud->tipo]);

        return to_route('privacidad.index')->with('success', 'Solicitud registrada. Conserva su código para el seguimiento.');
    }

    public function exportar(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $cuenta = $usuario->only(['name', 'email', 'dni', 'telefono', 'unidad_productiva', 'distrito', 'created_at']);
        $campos = ['titulo', 'nombre_original', 'mime_type', 'tamano_bytes', 'created_at'];
        $documentos = DocumentoRequisito::where('user_id', $usuario->id)->get($campos)->toBase()
            ->concat(DocumentoCertificacion::where('user_id', $usuario->id)->get($campos))
            ->concat(AdjuntoSoporte::where('user_id', $usuario->id)->get(['nombre_original', 'mime_type', 'tamano_bytes', 'created_at']));
        $casos = SolicitudSoporte::where('solicitante_id', $usuario->id)->with(['mensajes' => fn ($q) => $q->select(['id', 'solicitud_soporte_id', 'cuerpo', 'created_at'])])->get(['id', 'codigo', 'tema', 'asunto', 'estado', 'created_at']);
        RegistroAuditoria::registrar($usuario, 'Exportación personal solicitada', $usuario);

        return response()->json([
            'generado_en' => now()->toIso8601String(), 'cuenta' => $cuenta,
            'predios' => $usuario->predios()->get(),
            'unidades_y_cultivos' => UnidadProductiva::where('user_id', $usuario->id)->with('cultivos')->get(),
            'organizaciones_propias' => $usuario->organizacionesProductoras()->get(),
            'certificaciones_propias' => Certificacion::whereHas('organizacionProductora', fn ($q) => $q->where('user_id', $usuario->id))->get(),
            'documentos_metadatos' => $documentos->values(), 'soporte_propio' => $casos,
            'solicitudes_derechos' => SolicitudDerecho::where('user_id', $usuario->id)->get(['codigo', 'tipo', 'detalle', 'estado', 'respuesta', 'created_at', 'respondida_en']),
            'alcance' => 'Copia personal de datos principales y metadatos. Los archivos originales y otros extremos del derecho de acceso pueden pedirse mediante una solicitud. No incluye secretos de autenticación ni información de otras cuentas.',
        ])->header('Content-Disposition', 'attachment; filename="AgroRuta-mis-datos.json"')->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff');
    }

    public function administracion(): Response
    {
        return Inertia::render('privacidad/administracion', ['solicitudes' => SolicitudDerecho::latest('id')->paginate(20), 'plazos' => SolicitudDerecho::PLAZOS]);
    }

    public function responder(Request $request, SolicitudDerecho $solicitud): RedirectResponse
    {
        $datos = $request->validate(['estado' => ['required', 'in:en_revision,respondida,denegada'], 'respuesta' => ['required', 'string', 'min:10', 'max:5000']]);
        DB::transaction(function () use ($request, $solicitud, $datos): void {
            $actual = SolicitudDerecho::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            abort_if(in_array($actual->estado, ['respondida', 'denegada'], true), 409, 'La respuesta final ya está registrada.');
            $actual->update([...$datos, 'respondido_por' => $request->user()->id, 'respondida_en' => $datos['estado'] === 'en_revision' ? null : now()]);
            RegistroAuditoria::registrar($request->user(), 'Solicitud de derechos actualizada', $actual, ['estado' => $datos['estado']]);
        });

        return back()->with('success', 'Respuesta registrada. Comprueba que las actuaciones descritas se hayan realizado y que la comunicación llegue al titular.');
    }
}
