<?php

use App\Http\Controllers\AdjuntoSoporteController;
use App\Http\Controllers\AdministracionController;
use App\Http\Controllers\CatalogoAdministracionController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\SolicitudSoporteController;
use App\Http\Middleware\EnsureManagementEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureManagementEnabled::class)->group(function (): void {
    Route::get('/ayuda/adjuntos/{adjunto}/descargar', [AdjuntoSoporteController::class, 'download'])->middleware(['auth', 'role:agricultor'])->name('ayuda.adjuntos.download');
    Route::post('/atencion/{solicitud}/adjuntos', [AdjuntoSoporteController::class, 'store'])->middleware(['auth', 'role:agricultor', 'throttle:soporte-mensajes'])->name('atencion.adjuntos');
    Route::middleware(['auth', 'role:agricultor'])->prefix('ayuda/solicitudes')->name('ayuda.solicitudes.')->group(function (): void {
        Route::get('/', [SolicitudSoporteController::class, 'index'])->name('index');
        Route::get('/crear', [SolicitudSoporteController::class, 'create'])->name('create');
        Route::post('/', [SolicitudSoporteController::class, 'store'])->middleware('throttle:soporte-solicitudes')->name('store');
        Route::get('/{solicitud}', [SolicitudSoporteController::class, 'show'])->name('show');
    });
    Route::middleware(['auth', 'role:asesor'])->prefix('soporte')->name('soporte.')->group(function (): void {
        Route::get('/', [PanelController::class, 'soporte'])->name('index');
        Route::get('/casos', [SolicitudSoporteController::class, 'index'])->name('casos.index');
        Route::get('/casos/{solicitud}', [SolicitudSoporteController::class, 'show'])->name('casos.show');
        Route::get('/casos/{solicitud}/documentos/{comparticion}/descargar', [SolicitudSoporteController::class, 'descargar'])->name('documentos.download');
    });
    Route::middleware(['auth', 'role:administrador'])->prefix('administracion')->name('administracion.')->group(function (): void {
        Route::get('/', [PanelController::class, 'administracion'])->name('index');
        Route::get('/usuarios', [AdministracionController::class, 'usuarios'])->name('usuarios.index');
        Route::post('/usuarios', [AdministracionController::class, 'store'])->middleware('throttle:personal')->name('usuarios.store');
        Route::patch('/usuarios/{usuario}', [AdministracionController::class, 'update'])->name('usuarios.update');
        Route::post('/usuarios/{usuario}/activacion', [AdministracionController::class, 'invitar'])->middleware('throttle:personal')->name('usuarios.invitar');
        Route::get('/casos', [SolicitudSoporteController::class, 'index'])->name('casos.index');
        Route::get('/casos/{solicitud}', [SolicitudSoporteController::class, 'show'])->name('casos.show');
        Route::patch('/casos/{solicitud}/asignacion', [SolicitudSoporteController::class, 'asignar'])->name('casos.asignar');
        Route::get('/actividad', [AdministracionController::class, 'actividad'])->name('actividad');
        Route::get('/catalogo', [CatalogoAdministracionController::class, 'index'])->name('catalogo.index');
        Route::post('/catalogo', [CatalogoAdministracionController::class, 'store'])->name('catalogo.store');
        Route::get('/catalogo/{requisito}', [CatalogoAdministracionController::class, 'show'])->name('catalogo.show');
        Route::post('/catalogo/{requisito}/versiones', [CatalogoAdministracionController::class, 'guardar'])->name('catalogo.versiones.store');
        Route::get('/catalogo/{requisito}/versiones/{version}', [CatalogoAdministracionController::class, 'edit'])->name('catalogo.versiones.edit');
        Route::patch('/catalogo/{requisito}/versiones/{version}', [CatalogoAdministracionController::class, 'actualizar'])->name('catalogo.versiones.update');
        Route::post('/catalogo/{requisito}/versiones/{version}/clonar', [CatalogoAdministracionController::class, 'clonar'])->name('catalogo.versiones.clonar');
        Route::post('/catalogo/{requisito}/versiones/{version}/preview', [CatalogoAdministracionController::class, 'preview'])->name('catalogo.versiones.preview');
        Route::patch('/catalogo/{requisito}/versiones/{version}/publicar', [CatalogoAdministracionController::class, 'publicar'])->name('catalogo.versiones.publicar');
        Route::patch('/catalogo/{requisito}/versiones/{version}/deshabilitar', [CatalogoAdministracionController::class, 'deshabilitar'])->name('catalogo.versiones.deshabilitar');
        Route::get('/fuentes', [CatalogoAdministracionController::class, 'fuentes'])->name('fuentes.index');
        Route::post('/fuentes', [CatalogoAdministracionController::class, 'fuente'])->name('fuentes.store');
        Route::patch('/fuentes/{fuente}', [CatalogoAdministracionController::class, 'fuente'])->name('fuentes.update');
    });
    Route::middleware('auth')->group(function (): void {
        Route::inertia('/orientacion', 'gestion/orientacion')->middleware('role:asesor,administrador')->name('orientacion');
        Route::post('/atencion/{solicitud}/mensajes', [SolicitudSoporteController::class, 'mensaje'])->middleware('throttle:soporte-mensajes')->name('atencion.mensaje');
        Route::patch('/atencion/{solicitud}/estado', [SolicitudSoporteController::class, 'estado'])->name('atencion.estado');
        Route::post('/atencion/{solicitud}/documentos', [SolicitudSoporteController::class, 'compartir'])->name('atencion.compartir');
        Route::delete('/atencion/{solicitud}/documentos/{comparticion}', [SolicitudSoporteController::class, 'revocar'])->name('atencion.revocar');
        Route::get('/notificaciones', [NotificacionController::class, 'index'])->name('notificaciones.index');
        Route::patch('/notificaciones/{notificacion}/leer', [NotificacionController::class, 'leer'])->name('notificaciones.leer');
    });
});
