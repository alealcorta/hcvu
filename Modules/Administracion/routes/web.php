<?php

use Illuminate\Support\Facades\Route;
use Modules\Administracion\Http\Controllers\AdministracionController;

Route::resource('administracions', AdministracionController::class)->names('administracion');
