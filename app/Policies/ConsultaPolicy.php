<?php

namespace App\Policies;

use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\User;

/**
 * Quién puede cargar, corregir y anular consultas. Los permisos (consultas.crear, consultas.corregir,
 * registros.anular) ya dejan afuera al veterinario sin matrícula validada (ver User::hasPermissionViaRole);
 * acá se agregan las reglas sobre la consulta, que la base vuelve a controlar con sus triggers:
 * - Corrige o anula solo quien la cargó, y siempre la última versión (punto 2.2).
 * - Lo anulado no se corrige ni se vuelve a anular.
 * - La corrección es una consulta nueva con la misma fecha de atención, y la base no acepta consultas
 *   con la atención de hace más de 7 días: pasado ese plazo ya no se puede corregir.
 *
 * Uso: Gate::authorize('create', [Consulta::class, $mascota]), Gate::authorize('corregir', $consulta).
 */
class ConsultaPolicy
{
    /** Días desde la atención en los que se puede cargar una consulta (CHECK de consultas.fecha_atencion). */
    public const DIAS_PARA_CARGAR = 7;

    /** Registrar una consulta nueva en la historia de la mascota. */
    public function create(User $user, Mascota $mascota): bool
    {
        return $user->can('consultas.crear')
            && $user->veterinario !== null
            && ! $mascota->estaDadaDeBaja();
    }

    /** Cargar una corrección (una versión nueva) de la consulta. */
    public function corregir(User $user, Consulta $consulta): bool
    {
        return $user->can('consultas.corregir')
            && $this->esVersionVigenteDelAutor($user, $consulta)
            && ! $consulta->mascota->estaDadaDeBaja()
            && $consulta->fecha_atencion->gte(now()->subDays(self::DIAS_PARA_CARGAR));
    }

    /** Anular la consulta (si fue corregida, se anula la última versión y queda anulada toda la cadena). */
    public function anular(User $user, Consulta $consulta): bool
    {
        return $user->can('registros.anular')
            && $this->esVersionVigenteDelAutor($user, $consulta);
    }

    private function esVersionVigenteDelAutor(User $user, Consulta $consulta): bool
    {
        return $user->veterinario !== null
            && (int) $consulta->veterinario_id === (int) $user->veterinario->id
            && $consulta->correccion === null
            && $consulta->anulacion === null;
    }
}
