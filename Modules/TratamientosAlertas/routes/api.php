<?php

use Illuminate\Support\Facades\Route;

/*
| API del módulo TratamientosAlertas: quedan en /api/v1/... y piden token de Sanctum.
| En los recursos clínicos solo se exponen GET y POST (entrega, módulo 11).
*/

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    //
});
