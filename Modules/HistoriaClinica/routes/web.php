<?php

use Illuminate\Support\Facades\Route;
use Modules\HistoriaClinica\Http\Controllers\HistoriaClinicaController;

Route::resource('historiaclinicas', HistoriaClinicaController::class)->names('historiaclinica');
