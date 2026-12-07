<?php

use Illuminate\Support\Facades\Route;
use Modules\TutoresMascotas\Http\Controllers\TutoresMascotasController;

Route::middleware(["auth"])->group(function () {
    Route::resource('tutoresmascotas', TutoresMascotasController::class)->names('tutoresmascotas');
});
