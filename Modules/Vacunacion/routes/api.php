<?php

use Illuminate\Support\Facades\Route;
use Modules\Vacunacion\Http\Controllers\VacunacionController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('vacunacions', VacunacionController::class)->names('vacunacion');
});
