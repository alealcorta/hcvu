<?php

use Illuminate\Support\Facades\Route;
use Modules\Accesos\Http\Controllers\AccesosController;

Route::middleware(["auth"])->group(function () {
    Route::resource('accesos', AccesosController::class)->names('accesos');
});
