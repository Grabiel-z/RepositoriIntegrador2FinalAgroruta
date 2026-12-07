<?php

use App\Http\Controllers\CertificacionController;
use App\Http\Controllers\DocumentoCertificacionController;
use App\Http\Controllers\DocumentoRequisitoController;
use App\Http\Controllers\ExpedienteController;
use App\Http\Controllers\MonitoreoController;
use App\Http\Controllers\OperationalHealthController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PredioController;
use App\Http\Controllers\PrivacidadController;
use App\Http\Controllers\ReadinessController;
use App\Http\Controllers\RequisitoController;
use App\Http\Controllers\RoadmapController;
use App\Http\Controllers\RutasController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');
Route::get('/privacidad', [PrivacidadController::class, 'aviso'])->name('privacidad.aviso');
Route::middleware('auth')->prefix('privacidad')->name('privacidad.')->group(function (): void {
    Route::get('/mis-datos', [PrivacidadController::class, 'index'])->name('index');
    Route::post('/aceptacion', [PrivacidadController::class, 'aceptar'])->name('aceptar');
    Route::post('/revocacion', [PrivacidadController::class, 'revocar'])->name('revocar');
    Route::post('/solicitudes', [PrivacidadController::class, 'solicitar'])->middleware('throttle:6,1')->name('solicitar');
    Route::get('/exportacion', [PrivacidadController::class, 'exportar'])->middleware('throttle:6,1')->name('exportar');
});
Route::middleware(['auth', 'role:administrador'])->group(function (): void {
    Route::get('/administracion/privacidad', [PrivacidadController::class, 'administracion'])->name('privacidad.administracion');
    Route::patch('/administracion/privacidad/{solicitud}', [PrivacidadController::class, 'responder'])->name('privacidad.responder');
});

Route::get('/ready', ReadinessController::class)
    ->withoutMiddleware(['web'])
    ->name('ops.ready');

Route::get('/ops/health', OperationalHealthController::class)
    ->middleware(['health.token', 'throttle:health'])
    ->name('ops.health');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [PanelController::class, 'index'])->name('dashboard');
});

Route::middleware(['auth', 'role:agricultor'])->group(function () {
    Route::inertia('/ayuda', 'ayuda')->name('ayuda');

    Route::get('/mis-rutas', [RutasController::class, 'index'])->name('rutas.index');
    Route::patch('/mis-rutas/{tipo}/{id}/archivo', [RutasController::class, 'archivar'])->name('rutas.archivar');
    Route::post('/predio/{predio}/preview', [PredioController::class, 'preview'])->name('predio.preview');
    Route::patch('/predio/{predio}', [PredioController::class, 'update'])->name('predio.update');
    Route::get('/expediente', fn () => redirect()->route('expediente.index'))->name('expediente.legacy');
    Route::get('/predio/crear', [PredioController::class, 'create'])->name('predio.create');
    Route::post('/predio', [PredioController::class, 'store'])->name('predio.store');

    Route::get('/roadmap', [RoadmapController::class, 'index'])->name('roadmap.index');
    Route::get('/certificaciones', [CertificacionController::class, 'index'])->name('certificaciones.index');
    Route::post('/certificaciones', [CertificacionController::class, 'store'])->name('certificaciones.store');
    Route::post('/certificaciones/organizaciones', [CertificacionController::class, 'storeOrganizacion'])->name('certificaciones.organizaciones.store');
    Route::get('/certificaciones/{certificacion}', [CertificacionController::class, 'show'])->name('certificaciones.show');
    Route::patch('/certificaciones/pasos/{paso}', [CertificacionController::class, 'updatePaso'])->name('certificaciones.pasos.update');
    Route::post('/certificaciones/pasos/{paso}/documentos', [DocumentoCertificacionController::class, 'store'])->name('certificaciones.documentos.store');
    Route::get('/certificaciones/documentos/{documento}/descargar', [DocumentoCertificacionController::class, 'download'])->name('certificaciones.documentos.download');
    Route::delete('/certificaciones/documentos/{documento}', [DocumentoCertificacionController::class, 'destroy'])->name('certificaciones.documentos.destroy');
    Route::post('/mis-archivos', [ExpedienteController::class, 'store'])->name('expediente.store');
    Route::get('/mis-archivos', [ExpedienteController::class, 'index'])->name('expediente.index');
    Route::match(['get', 'post'], '/requisitos/calcular-tupa', [RequisitoController::class, 'calcularTupa'])->name('requisitos.calcular-tupa');
    Route::get('/requisitos/{id}', [RequisitoController::class, 'show'])->name('requisitos.show');
    Route::post('/requisitos/{requisito}/documentos', [DocumentoRequisitoController::class, 'store'])->name('requisitos.documentos.store');
    Route::get('/documentos/{documento}/descargar', [DocumentoRequisitoController::class, 'download'])->name('documentos.download');
    Route::delete('/documentos/{documento}', [DocumentoRequisitoController::class, 'destroy'])->name('documentos.destroy');
});

require __DIR__.'/settings.php';

require __DIR__.'/gestion.php';

require __DIR__.'/seguimiento.php';

Route::middleware(['auth', 'role:administrador'])->group(function (): void {
    Route::get('/administracion/monitoreo', [MonitoreoController::class, 'index'])->name('monitoreo.index');
    Route::get('/administracion/monitoreo/reportes/{run}/{format}', [MonitoreoController::class, 'descargar'])->whereUuid('run')->name('monitoreo.download');
});
