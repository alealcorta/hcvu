<?php

use Illuminate\Support\Facades\Route;
use Modules\Vacunacion\Http\Controllers\VacunacionController;

Route::resource('vacunacions', VacunacionController::class)->names('vacunacion');
