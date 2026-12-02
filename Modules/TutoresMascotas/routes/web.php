<?php

use Illuminate\Support\Facades\Route;
use Modules\TutoresMascotas\Http\Controllers\TutoresMascotasController;

Route::resource('tutoresmascotas', TutoresMascotasController::class)->names('tutoresmascotas');
