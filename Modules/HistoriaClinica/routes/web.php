<?php

use Illuminate\Support\Facades\Route;
use Modules\HistoriaClinica\Http\Controllers\ConsultaController;
use Modules\HistoriaClinica\Http\Controllers\HistoriaController;

/*
| Rutas web del módulo HistoriaClinica. Todas piden sesión.
| Para restringir por permiso: ->middleware('permission:nombre.permiso') (ver RolesYPermisosSeeder).
| scopeBindings: la {consulta} tiene que ser de la {mascota} de la URL (si no, 404).
*/

Route::middleware(['auth'])->prefix('mascotas/{mascota}')->name('historiaclinica.')->scopeBindings()->group(function () {
    // El tutor ve la historia desde el portal (módulo 10), con el mismo componente
    Route::get('historia', [HistoriaController::class, 'show'])
        ->middleware('permission:historias.ver')
        ->name('historia');

    Route::middleware('permission:consultas.crear')->group(function () {
        Route::get('consultas/nueva', [ConsultaController::class, 'create'])->name('consultas.create');
        Route::post('consultas', [ConsultaController::class, 'store'])->name('consultas.store');
    });

    Route::middleware('permission:consultas.corregir')->group(function () {
        Route::get('consultas/{consulta}/corregir', [ConsultaController::class, 'corregir'])->name('consultas.corregir');
        Route::post('consultas/{consulta}/correcciones', [ConsultaController::class, 'storeCorreccion'])->name('consultas.correcciones.store');
    });

    Route::post('consultas/{consulta}/anulacion', [ConsultaController::class, 'anular'])
        ->middleware('permission:registros.anular')
        ->name('consultas.anular');
});
