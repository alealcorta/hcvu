<?php

use Illuminate\Support\Facades\Route;
use Modules\TratamientosAlertas\Http\Controllers\TratamientosAlertasController;

Route::resource('tratamientosalertas', TratamientosAlertasController::class)->names('tratamientosalertas');
