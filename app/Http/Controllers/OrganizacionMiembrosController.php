<?php

namespace App\Http\Controllers;

use App\Models\OrganizacionProductora;
use App\Models\Predio;
use App\Models\User;
use App\Services\Seguimiento\AvisosVigencia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrganizacionMiembrosController extends Controller
{
    public function index(Request $request): Response
    {
        $actor = $request->user();
        $organizaciones = OrganizacionProductora::where('user_id', $actor->id)->where('tipo', '!=', 'individual')->get()->map(function ($org) {
            return [...$org->only(['id', 'nombre', 'tipo']), 'miembros' => DB::table('miembros_organizacion as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.organizacion_productora_id', $org->id)->get(['m.id', 'm.estado', 'm.funcion', 'u.name', 'u.email', 'u.id as user_id']), 'predios' => DB::table('predios_organizacion as po')->join('predios as p', 'p.id', '=', 'po.predio_id')->where('po.organizacion_productora_id', $org->id)->whereNull('po.revocado_en')->get(['p.id', 'p.nombre_unidad', 'po.documentos'])];
        });

        return Inertia::render('seguimiento/organizaciones', ['organizaciones' => $organizaciones, 'invitaciones' => DB::table('miembros_organizacion as m')->join('organizaciones_productoras as o', 'o.id', '=', 'm.organizacion_productora_id')->where('m.user_id', $actor->id)->where('m.funcion', 'miembro')->get(['m.id', 'm.estado', 'o.nombre', 'o.id as organizacion_id']), 'predios' => $actor->predios()->get(['id', 'nombre_unidad'])]);
    }

    public function invitar(Request $request, OrganizacionProductora $organizacion): RedirectResponse
    {
        abort_unless($organizacion->user_id === $request->user()->id && $organizacion->tipo !== 'individual', 403);
        $datos = $request->validate(['email' => ['required', 'email']]);
        $usuario = User::where('email', $datos['email'])->where('rol', 'agricultor')->where('estado_cuenta', 'activo')->first();
        if (! $usuario || $usuario->id === $request->user()->id) {
            throw ValidationException::withMessages(['email' => 'Selecciona una cuenta activa de otro agricultor registrado.']);
        }
        DB::transaction(function () use ($usuario, $organizacion): void {
            $existente = DB::table('miembros_organizacion')->where('organizacion_productora_id', $organizacion->id)->where('user_id', $usuario->id)->first();
            if ($existente && in_array($existente->estado, ['pendiente', 'activo'], true)) {
                return;
            }
            DB::table('miembros_organizacion')->updateOrInsert(['organizacion_productora_id' => $organizacion->id, 'user_id' => $usuario->id], ['funcion' => 'miembro', 'estado' => 'pendiente', 'aceptado_en' => null, 'revocado_en' => null, 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Invitación disponible en Organizaciones para el agricultor.');
    }

    public function responder(Request $request, int $miembro): RedirectResponse
    {
        $datos = $request->validate(['accion' => ['required', 'in:aceptar,revocar'], 'predios' => ['sometimes', 'array'], 'predios.*' => ['integer', 'distinct'], 'documentos' => ['sometimes', 'boolean']]);
        DB::transaction(function () use ($request, $miembro, $datos): void {
            $fila = DB::table('miembros_organizacion')->where('id', $miembro)->lockForUpdate()->firstOrFail();
            $org = OrganizacionProductora::findOrFail((int) $fila->organizacion_productora_id);
            $propio = $fila->user_id === $request->user()->id;
            abort_unless($propio || ($org->user_id === $request->user()->id && $datos['accion'] === 'revocar'), 403);
            abort_unless($fila->funcion !== 'responsable', 422);
            User::whereKey($org->user_id)->lockForUpdate()->firstOrFail();
            app(AvisosVigencia::class)->invalidarUsuario($org->user_id);
            if ($datos['accion'] === 'aceptar') {
                abort_unless($propio && in_array($fila->estado, ['pendiente', 'activo'], true) && $org->user?->isActive(), 403);
                $predios = Predio::where('user_id', $request->user()->id)->whereIn('id', $datos['predios'] ?? [])->pluck('id');
                abort_unless($predios->count() === count($datos['predios'] ?? []), 403);
                DB::table('miembros_organizacion')->where('id', $miembro)->update(['estado' => 'activo', 'aceptado_en' => now(), 'revocado_en' => null, 'updated_at' => now()]);
                $todos = Predio::where('user_id', $fila->user_id)->pluck('id');
                DB::table('predios_organizacion')->where('organizacion_productora_id', $org->id)->whereIn('predio_id', $todos)->update(['revocado_en' => now(), 'updated_at' => now()]);
                foreach ($predios as $id) {
                    DB::table('predios_organizacion')->updateOrInsert(['organizacion_productora_id' => $org->id, 'predio_id' => $id], ['documentos' => $datos['documentos'] ?? false, 'revocado_en' => null, 'created_at' => now(), 'updated_at' => now()]);
                }
            } else {
                DB::table('miembros_organizacion')->where('id', $miembro)->update(['estado' => 'revocado', 'revocado_en' => now(), 'updated_at' => now()]);
                DB::table('predios_organizacion')->where('organizacion_productora_id', $org->id)->whereIn('predio_id', Predio::where('user_id', $fila->user_id)->select('id'))->update(['revocado_en' => now(), 'updated_at' => now()]);
            }
        });

        return back()->with('success', 'Permisos de la organización actualizados.');
    }
}
