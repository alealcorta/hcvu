<?php

use Illuminate\Support\Facades\Route;
use Modules\Adjuntos\Http\Controllers\AdjuntosController;

Route::middleware(["auth"])->group(function () {
    Route::resource('adjuntos', AdjuntosController::class)->names('adjuntos');
});
