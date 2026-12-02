<?php

use Illuminate\Support\Facades\Route;
use Modules\PortalTutor\Http\Controllers\PortalTutorController;

Route::resource('portaltutors', PortalTutorController::class)->names('portaltutor');
