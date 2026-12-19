<?php

namespace App\Policies;

use App\Models\Tutor;
use App\Models\User;

/**
 * Quién puede hacer qué con UN tutor:
 * - El propio tutor ve y edita sus datos.
 * - Un veterinario habilitado ve cualquier tutor (lo necesita al atender) y edita los que todavía
 *   no tienen cuenta (los cargó un veterinario). Cuando el tutor se registra, sus datos son suyos.
 * - Administrador: ninguno.
 */
class TutorPolicy
{
    public function view(User $user, Tutor $tutor): bool
    {
        return $this->esElTutor($user, $tutor) || $this->veterinarioQueCargaTutores($user);
    }

    public function create(User $user): bool
    {
        return $user->can('tutores.crear');
    }

    public function update(User $user, Tutor $tutor): bool
    {
        return $this->esElTutor($user, $tutor)
            || ($tutor->user_id === null && $this->veterinarioQueCargaTutores($user));
    }

    private function esElTutor(User $user, Tutor $tutor): bool
    {
        return $tutor->user_id !== null && (int) $tutor->user_id === (int) $user->id;
    }

    private function veterinarioQueCargaTutores(User $user): bool
    {
        return $user->esVeterinarioHabilitado() && $user->can('tutores.crear');
    }
}
