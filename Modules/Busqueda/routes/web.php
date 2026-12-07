<?php

use Illuminate\Support\Facades\Route;
use Modules\Busqueda\Http\Controllers\BusquedaController;

Route::middleware(["auth"])->group(function () {
    Route::resource('busquedas', BusquedaController::class)->names('busqueda');
});
