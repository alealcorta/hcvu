<?php

namespace Database\Seeders;

use App\Enums\Rol;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles y matriz de permisos. Es la referencia de quién puede hacer qué: si un módulo necesita
 * un permiso nuevo, se agrega acá (y se vuelve a correr php artisan db:seed --class=RolesYPermisosSeeder).
 *
 * Los permisos dicen QUÉ acción puede hacer un rol. Las reglas sobre UN registro concreto
 * (por ejemplo, que el tutor solo vea sus mascotas) van en las policies de cada módulo.
 */
class RolesYPermisosSeeder extends Seeder
{
    /** permiso => roles que lo tienen, agrupados por módulo de la entrega */
    public const MATRIZ = [
        // 2. Administración interna
        'clinicas.gestionar' => [Rol::Administrador],
        'veterinarios.gestionar' => [Rol::Administrador],
        'matriculas.validar' => [Rol::Administrador],
        'catalogos.gestionar' => [Rol::Administrador],
        'logs.ver' => [Rol::Administrador],

        // 3. Tutores y mascotas
        'tutores.crear' => [Rol::Veterinario],
        'mascotas.crear' => [Rol::Veterinario, Rol::Tutor],
        'mascotas.editar' => [Rol::Veterinario, Rol::Tutor],
        'mascotas.registrar_fallecimiento' => [Rol::Veterinario, Rol::Tutor],

        // 4. Búsqueda de pacientes
        'pacientes.buscar' => [Rol::Veterinario],

        // 6. Historia clínica
        'historias.ver' => [Rol::Veterinario],
        'consultas.crear' => [Rol::Veterinario],
        'consultas.corregir' => [Rol::Veterinario],
        'registros.anular' => [Rol::Veterinario],

        // 7. Tratamientos y alertas
        'tratamientos.crear' => [Rol::Veterinario],
        'tratamientos.suspender' => [Rol::Veterinario],
        'alertas.crear' => [Rol::Veterinario],
        'alertas.resolver' => [Rol::Veterinario],

        // 8. Vacunación
        'vacunaciones.crear' => [Rol::Veterinario],
        'vacunaciones.corregir' => [Rol::Veterinario],

        // 9. Adjuntos
        'adjuntos.subir' => [Rol::Veterinario],
        'adjuntos.descargar' => [Rol::Veterinario],

        // 10. Portal del tutor (solo sus mascotas: lo controla la policy)
        'portal.ver' => [Rol::Tutor],
        'portal.exportar_pdf' => [Rol::Tutor],
        'portal.ver_accesos' => [Rol::Tutor],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Rol::cases() as $rol) {
            Role::findOrCreate($rol->value, 'web');
        }

        foreach (self::MATRIZ as $permiso => $roles) {
            Permission::findOrCreate($permiso, 'web');
        }

        foreach (Rol::cases() as $rol) {
            $permisos = array_keys(array_filter(self::MATRIZ, fn (array $roles) => in_array($rol, $roles, true)));
            Role::findByName($rol->value, 'web')->syncPermissions($permisos);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
