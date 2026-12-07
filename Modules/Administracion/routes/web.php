<?php

use Illuminate\Support\Facades\Route;
use Modules\Administracion\Http\Controllers\AdministracionController;

Route::middleware(["auth"])->group(function () {
    Route::resource('administracions', AdministracionController::class)->names('administracion');
});
