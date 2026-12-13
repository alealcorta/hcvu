<?php

namespace Tests\Feature\Base;

use App\Enums\Rol;
use App\Models\User;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesYPermisosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesYPermisosSeeder::class);
    }

    private function usuarioCon(Rol $rol): User
    {
        return tap(User::factory()->create())->assignRole($rol->value);
    }

    public function test_crea_los_tres_roles_de_la_entrega(): void
    {
        $this->assertEqualsCanonicalizing(
            ['administrador', 'veterinario', 'tutor'],
            Role::pluck('name')->all(),
        );
    }

    public function test_el_administrador_no_puede_ver_historias_clinicas(): void
    {
        $admin = $this->usuarioCon(Rol::Administrador);

        $this->assertTrue($admin->can('matriculas.validar'));
        $this->assertFalse($admin->can('historias.ver'));
        $this->assertFalse($admin->can('consultas.crear'));
    }

    public function test_cada_rol_tiene_sus_permisos(): void
    {
        // Los permisos del rol (el usuario veterinario además necesita la matrícula validada: ver AutorizacionTest)
        $veterinario = Role::findByName(Rol::Veterinario->value);
        $tutor = $this->usuarioCon(Rol::Tutor);

        $this->assertTrue($veterinario->hasPermissionTo('pacientes.buscar'));
        $this->assertFalse($veterinario->hasPermissionTo('clinicas.gestionar'));
        $this->assertTrue($tutor->can('portal.ver'));
        $this->assertFalse($tutor->can('pacientes.buscar'));
    }

    public function test_los_logs_son_solo_para_el_administrador(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Administrador))->get('/logs')->assertOk();
        $this->actingAs($this->usuarioCon(Rol::Veterinario))->get('/logs')->assertForbidden();
    }

    public function test_el_menu_muestra_las_entradas_segun_el_permiso(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Administrador))->get('/')->assertSee('Logs del sistema');
        $this->actingAs($this->usuarioCon(Rol::Tutor))->get('/')->assertDontSee('Logs del sistema');
    }
}
