<?php

namespace App\Policies;

use App\Models\Mascota;
use App\Models\User;

/**
 * Quién puede cargar consultas. El permiso consultas.crear ya deja afuera al veterinario
 * sin matrícula validada (ver User::hasPermissionViaRole); acá se agrega la regla sobre la mascota.
 * Las reglas del registro (lugar de atención, plazos, correcciones) las controla además la base.
 *
 * Uso: Gate::authorize('create', [Consulta::class, $mascota]).
 */
class ConsultaPolicy
{
    /** Registrar una consulta nueva en la historia de la mascota. */
    public function create(User $user, Mascota $mascota): bool
    {
        return $user->can('consultas.crear')
            && $user->veterinario !== null
            && ! $mascota->estaDadaDeBaja();
    }
}
