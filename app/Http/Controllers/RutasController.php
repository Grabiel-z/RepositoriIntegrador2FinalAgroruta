<?php

namespace App\Http\Controllers;

use App\Models\Certificacion;
use App\Services\Roadmap\MisRutas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RutasController extends Controller
{
    public function index(Request $request, MisRutas $rutas): Response
    {
        return Inertia::render('rutas/index', ['rutas' => $rutas->para($request->user())]);
    }

    public function archivar(Request $request, string $tipo, int $id): RedirectResponse
    {
        $datos = $request->validate(['archivada' => ['required', 'boolean']]);
        abort_unless(in_array($tipo, ['exportacion', 'certificacion'], true), 404);
        $ruta = $tipo === 'exportacion'
            ? $request->user()->predios()->findOrFail($id)
            : Certificacion::whereHas('organizacionProductora', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($id);
        $ruta->update(['archivado_en' => $datos['archivada'] ? now() : null]);

        return back()->with('success', $datos['archivada'] ? 'Ruta archivada. Su historial y documentos se conservan.' : 'Ruta recuperada.');
    }
}
