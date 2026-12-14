<?php

use Illuminate\Support\Facades\Route;
use Modules\HistoriaClinica\Http\Controllers\ConsultaController;

/*
| Rutas web del módulo HistoriaClinica. Todas piden sesión.
| Para restringir por permiso: ->middleware('permission:nombre.permiso') (ver RolesYPermisosSeeder).
*/

Route::middleware(['auth'])->group(function () {
    Route::middleware('permission:consultas.crear')
        ->prefix('mascotas/{mascota}')
        ->name('historiaclinica.')
        ->group(function () {
            Route::get('consultas/nueva', [ConsultaController::class, 'create'])->name('consultas.create');
            Route::post('consultas', [ConsultaController::class, 'store'])->name('consultas.store');
        });
});
