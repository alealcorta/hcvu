<?php

use Illuminate\Support\Facades\Route;
use Modules\Accesos\Http\Controllers\AccesosController;

Route::resource('accesos', AccesosController::class)->names('accesos');
