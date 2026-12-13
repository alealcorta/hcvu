<?php

use Illuminate\Support\Facades\Route;
use Modules\Administracion\Http\Controllers\ProvinciaController;

/*
| Rutas web del módulo Administracion. Todas piden sesión.
| Para restringir por permiso: ->middleware('permission:nombre.permiso') (ver RolesYPermisosSeeder).
*/

Route::middleware(['auth'])->group(function () {
    Route::middleware('permission:catalogos.gestionar')
        ->prefix('administracion')
        ->name('administracion.')
        ->group(function () {
            Route::resource('provincias', ProvinciaController::class)->only(['index', 'store', 'update', 'destroy']);
        });
});
