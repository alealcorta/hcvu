<?php

use Illuminate\Support\Facades\Route;

/*
| Rutas web del módulo TutoresMascotas. Todas piden sesión.
| Para restringir por permiso: ->middleware('permission:nombre.permiso') (ver RolesYPermisosSeeder).
*/

Route::middleware(['auth'])->group(function () {
    //
});
