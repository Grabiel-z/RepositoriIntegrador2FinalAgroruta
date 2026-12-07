<?php

use App\Http\Controllers\CargaMasivaController;
use App\Http\Controllers\OrganizacionMiembrosController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Middleware\EnsureSeguimientoEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureSeguimientoEnabled::class])->group(function (): void {
    Route::get('/indicadores', [SeguimientoController::class, 'index'])->name('indicadores.index');
    Route::get('/reportes', [SeguimientoController::class, 'index'])->name('reportes.index');
    Route::post('/reportes', [SeguimientoController::class, 'generar'])->middleware('throttle:reportes')->name('reportes.store');
    Route::get('/reportes/{reporte}', [SeguimientoController::class, 'estado'])->name('reportes.show');
    Route::get('/reportes/{reporte}/descargar/{formato}', [SeguimientoController::class, 'descargar'])->name('reportes.download');
    Route::post('/reportes/{reporte}/reintentar', [SeguimientoController::class, 'reintentar'])->middleware('throttle:reportes')->name('reportes.retry');
    Route::middleware('role:agricultor')->group(function (): void {
        Route::get('/organizaciones', [OrganizacionMiembrosController::class, 'index'])->name('organizaciones.index');
        Route::post('/organizaciones/{organizacion}/miembros', [OrganizacionMiembrosController::class, 'invitar'])->middleware('throttle:miembros')->name('organizaciones.invitar');
        Route::patch('/organizaciones/miembros/{miembro}', [OrganizacionMiembrosController::class, 'responder'])->name('organizaciones.responder');
        Route::patch('/requisitos/{requisito}/estado', [SeguimientoController::class, 'cambiarRequisito'])->name('requisitos.estado');
        Route::patch('/certificaciones/pasos/{paso}/exclusiones', [SeguimientoController::class, 'exclusiones'])->name('certificaciones.exclusiones');
        Route::patch('/certificaciones/{certificacion}/vigencia', [SeguimientoController::class, 'vigencia'])->name('certificaciones.vigencia');
        Route::post('/certificaciones/{certificacion}/cargas', [CargaMasivaController::class, 'crear'])->name('cargas.store');
        Route::get('/cargas/{lote}', [CargaMasivaController::class, 'estado'])->name('cargas.show');
        Route::post('/cargas/{lote}/archivos', [CargaMasivaController::class, 'subir'])->middleware('throttle:cargas')->name('cargas.subir');
        Route::delete('/cargas/{lote}/archivos/{item}', [CargaMasivaController::class, 'cancelar'])->name('cargas.cancelar');
    });
});
