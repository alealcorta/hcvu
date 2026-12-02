<?php

use Illuminate\Support\Facades\Route;
use Modules\TratamientosAlertas\Http\Controllers\TratamientosAlertasController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('tratamientosalertas', TratamientosAlertasController::class)->names('tratamientosalertas');
});
