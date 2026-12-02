<?php

use Illuminate\Support\Facades\Route;
use Modules\TutoresMascotas\Http\Controllers\TutoresMascotasController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('tutoresmascotas', TutoresMascotasController::class)->names('tutoresmascotas');
});
