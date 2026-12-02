<?php

use Illuminate\Support\Facades\Route;
use Modules\Administracion\Http\Controllers\AdministracionController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('administracions', AdministracionController::class)->names('administracion');
});
