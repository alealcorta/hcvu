<?php

use Illuminate\Support\Facades\Route;
use Modules\PortalTutor\Http\Controllers\PortalTutorController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('portaltutors', PortalTutorController::class)->names('portaltutor');
});
