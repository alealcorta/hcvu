<?php

use Illuminate\Support\Facades\Route;
use Modules\TratamientosAlertas\Http\Controllers\TratamientosAlertasController;

Route::middleware(["auth"])->group(function () {
    Route::resource('tratamientosalertas', TratamientosAlertasController::class)->names('tratamientosalertas');
});
