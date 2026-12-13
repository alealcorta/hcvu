<?php

namespace App\Policies;

use App\Models\Mascota;
use App\Models\User;

/**
 * Quién puede hacer qué con UNA mascota. Los permisos (RolesYPermisosSeeder) dicen qué acción
 * puede hacer cada rol; acá se agrega la regla sobre el registro concreto:
 * - Veterinario habilitado: cualquier mascota (la historia es unificada; cada acceso se registra).
 * - Tutor: solo las mascotas de las que es titular hoy.
 * - Administrador: ninguna (no ve historias clínicas).
 *
 * Uso: $this->authorize('view', $mascota) en el controlador, @can('update', $mascota) en Blade,
 * o ->can('view', 'mascota') en la ruta.
 */
class MascotaPolicy
{
    /** Ver la ficha y la historia clínica. */
    public function view(User $user, Mascota $mascota): bool
    {
        return ($user->esVeterinarioHabilitado() && $user->can('historias.ver'))
            || ($user->can('portal.ver') && $user->esTitularDe($mascota));
    }

    public function create(User $user): bool
    {
        return $user->can('mascotas.crear');
    }

    public function update(User $user, Mascota $mascota): bool
    {
        return $user->can('mascotas.editar')
            && ! $mascota->estaDadaDeBaja()
            && $this->veterinarioOTitular($user, $mascota);
    }

    public function registrarFallecimiento(User $user, Mascota $mascota): bool
    {
        return $user->can('mascotas.registrar_fallecimiento')
            && ! $mascota->estaFallecida()
            && ! $mascota->estaDadaDeBaja()
            && $this->veterinarioOTitular($user, $mascota);
    }

    /** Portal del tutor: exportar la historia a PDF. */
    public function exportarPdf(User $user, Mascota $mascota): bool
    {
        return $user->can('portal.exportar_pdf') && $user->esTitularDe($mascota);
    }

    /** Portal del tutor: ver qué veterinarios consultaron la historia. */
    public function verAccesos(User $user, Mascota $mascota): bool
    {
        return $user->can('portal.ver_accesos') && $user->esTitularDe($mascota);
    }

    private function veterinarioOTitular(User $user, Mascota $mascota): bool
    {
        return $user->esVeterinarioHabilitado() || $user->esTitularDe($mascota);
    }
}
