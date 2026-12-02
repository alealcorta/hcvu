<?php

use Illuminate\Support\Facades\Route;
use Modules\Busqueda\Http\Controllers\BusquedaController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('busquedas', BusquedaController::class)->names('busqueda');
});
