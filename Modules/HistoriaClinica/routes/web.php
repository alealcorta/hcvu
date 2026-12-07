<?php

use Illuminate\Support\Facades\Route;
use Modules\HistoriaClinica\Http\Controllers\HistoriaClinicaController;

Route::middleware(["auth"])->group(function () {
    Route::resource('historiaclinicas', HistoriaClinicaController::class)->names('historiaclinica');
});
