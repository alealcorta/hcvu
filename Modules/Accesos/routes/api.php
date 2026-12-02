<?php

use Illuminate\Support\Facades\Route;
use Modules\Accesos\Http\Controllers\AccesosController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('accesos', AccesosController::class)->names('accesos');
});
