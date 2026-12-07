<?php

namespace App\Enums;

/**
 * Roles del sistema (entrega, módulo 1). Una misma persona puede tener cuenta de tutor y de veterinario.
 * El administrador hace las altas internas (clínicas, veterinarios, matrículas, catálogos)
 * y no puede ver historias clínicas.
 *
 * Uso: $user->assignRole(Rol::Veterinario->value); Route::middleware('role:'.Rol::Administrador->value)
 */
enum Rol: string
{
    case Administrador = 'administrador';
    case Veterinario = 'veterinario';
    case Tutor = 'tutor';
}
