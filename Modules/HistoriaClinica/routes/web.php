<?php

use Illuminate\Support\Facades\Route;
use Modules\HistoriaClinica\Http\Controllers\ConsultaController;
use Modules\HistoriaClinica\Http\Controllers\HistoriaController;

/*
| Rutas web del módulo HistoriaClinica. Todas piden sesión.
| Para restringir por permiso: ->middleware('permission:nombre.permiso') (ver RolesYPermisosSeeder).
*/

Route::middleware(['auth'])->prefix('mascotas/{mascota}')->name('historiaclinica.')->group(function () {
    // El tutor ve la historia desde el portal (módulo 10), con el mismo componente
    Route::get('historia', [HistoriaController::class, 'show'])
        ->middleware('permission:historias.ver')
        ->name('historia');

    Route::middleware('permission:consultas.crear')->group(function () {
        Route::get('consultas/nueva', [ConsultaController::class, 'create'])->name('consultas.create');
        Route::post('consultas', [ConsultaController::class, 'store'])->name('consultas.store');
    });
});
