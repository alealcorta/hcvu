<?php

use Illuminate\Support\Facades\Route;
use Modules\HistoriaClinica\Http\Controllers\HistoriaClinicaController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('historiaclinicas', HistoriaClinicaController::class)->names('historiaclinica');
});
