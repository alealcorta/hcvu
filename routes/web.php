<?php

use Illuminate\Support\Facades\Route;

// Pantalla de inicio: requiere sesión (sin sesión redirige a /login)
Route::get('/', fn () => view('inicio', ['usuario' => auth()->user()]))
    ->middleware('auth')
    ->name('inicio');

// Visor de logs: solo el administrador (permiso logs.ver)
Route::get('logs', [\Rap2hpoutre\LaravelLogViewer\LogViewerController::class, 'index'])
    ->middleware(['auth', 'permission:logs.ver'])
    ->name('logs');
