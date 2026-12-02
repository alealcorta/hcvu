<?php

use Illuminate\Support\Facades\Route;
use Modules\Adjuntos\Http\Controllers\AdjuntosController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('adjuntos', AdjuntosController::class)->names('adjuntos');
});
