<?php

use Illuminate\Support\Facades\Route;
use Modules\Adjuntos\Http\Controllers\AdjuntosController;

Route::resource('adjuntos', AdjuntosController::class)->names('adjuntos');
