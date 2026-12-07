<?php

use Illuminate\Support\Facades\Route;

// Pantalla de inicio: requiere sesión (sin sesión redirige a /login)
Route::get('/', fn () => view('inicio', ['usuario' => auth()->user()]))
    ->middleware('auth')
    ->name('inicio');

// Visor de logs: requiere sesión. Cuando estén los roles, restringirlo al administrador.
Route::get('logs', [\Rap2hpoutre\LaravelLogViewer\LogViewerController::class, 'index'])
    ->middleware('auth');
