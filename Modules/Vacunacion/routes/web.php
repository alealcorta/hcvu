<?php

use Illuminate\Support\Facades\Route;
use Modules\Vacunacion\Http\Controllers\VacunacionController;

Route::middleware(["auth"])->group(function () {
    Route::resource('vacunacions', VacunacionController::class)->names('vacunacion');
});
