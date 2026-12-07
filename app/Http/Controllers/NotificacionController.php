<?php

namespace App\Http\Controllers;

use App\Enums\RolUsuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificacionController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('gestion/notificaciones', ['avisos' => $request->user()->notifications()->orderByDesc('created_at')->paginate(20)]);
    }

    public function leer(Request $request, string $notificacion): RedirectResponse
    {
        $aviso = $request->user()->notifications()->findOrFail($notificacion);
        $aviso->markAsRead();
        if (isset($aviso->data['solicitud_id'])) {
            return to_route(match ($request->user()->rol) {
                RolUsuario::Agricultor => 'ayuda.solicitudes.show',RolUsuario::Asesor => 'soporte.casos.show',RolUsuario::Administrador => 'administracion.casos.show'
            }, $aviso->data['solicitud_id']);
        }

        if (($aviso->data['url'] ?? null) === '/indicadores') {
            return redirect('/indicadores');
        }

        return back();
    }
}
