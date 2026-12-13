<?php

namespace Modules\Auth\Tests\Feature;

use App\Enums\Rol;
use App\Models\Mascota;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Permisos con los datos de prueba (DatosDePruebaSeeder):
 * Ana (tutor@) es titular de Luna y Michi; Rocky es de Carlos López, que no tiene cuenta.
 */
class AutorizacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();   // catálogos, roles y datos de prueba
    }

    private function usuario(string $email): User
    {
        return User::firstWhere('email', $email);
    }

    private function mascota(string $nombre): Mascota
    {
        return Mascota::firstWhere('nombre', $nombre);
    }

    public function test_el_tutor_ve_su_mascota_pero_no_una_ajena(): void
    {
        $tutora = $this->usuario('tutor@hcvu.test');

        $this->assertTrue($tutora->can('view', $this->mascota('Luna')));
        $this->assertTrue($tutora->can('exportarPdf', $this->mascota('Luna')));
        $this->assertFalse($tutora->can('view', $this->mascota('Rocky')));
        $this->assertFalse($tutora->can('update', $this->mascota('Rocky')));
        $this->assertFalse($tutora->can('exportarPdf', $this->mascota('Rocky')));
    }

    public function test_el_veterinario_habilitado_ve_cualquier_mascota(): void
    {
        $vet = $this->usuario('veterinario@hcvu.test');

        $this->assertTrue($vet->esVeterinarioHabilitado());
        $this->assertTrue($vet->can('view', $this->mascota('Luna')));
        $this->assertTrue($vet->can('update', $this->mascota('Rocky')));
        // El portal es solo del tutor
        $this->assertFalse($vet->can('exportarPdf', $this->mascota('Luna')));
    }

    public function test_el_veterinario_sin_matricula_validada_no_puede_operar(): void
    {
        $vet = $this->usuario('pendiente@hcvu.test');

        $this->assertFalse($vet->esVeterinarioHabilitado());
        $this->assertFalse($vet->can('view', $this->mascota('Luna')));
        $this->assertFalse($vet->can('pacientes.buscar'));
        $this->assertFalse($vet->can('consultas.crear'));
        $this->assertFalse($vet->can('create', Mascota::class));
    }

    public function test_el_veterinario_sin_matricula_que_tambien_es_tutor_conserva_lo_de_tutor(): void
    {
        $vet = $this->usuario('pendiente@hcvu.test');
        $vet->assignRole(Rol::Tutor->value);
        $vet->unsetRelation('roles');

        $this->assertTrue($vet->can('portal.ver'));
        $this->assertTrue($vet->can('mascotas.crear'));      // lo tiene también como tutor
        $this->assertFalse($vet->can('consultas.crear'));    // solo de veterinario
    }

    public function test_el_veterinario_sin_matricula_ve_el_aviso_en_el_inicio(): void
    {
        $this->actingAs($this->usuario('pendiente@hcvu.test'))->get('/')
            ->assertOk()
            ->assertSee('Todavía no podés operar como veterinario')
            ->assertSee('Tu matrícula está pendiente de validación.');

        $this->actingAs($this->usuario('veterinario@hcvu.test'))->get('/')
            ->assertDontSee('Todavía no podés operar como veterinario');
    }

    public function test_el_administrador_no_ve_historias_clinicas(): void
    {
        $admin = $this->usuario('admin@hcvu.test');

        $this->assertFalse($admin->can('view', $this->mascota('Luna')));
        $this->assertFalse($admin->can('update', $this->mascota('Luna')));
        $this->assertFalse($admin->can('view', Tutor::firstWhere('apellido', 'López')));
    }

    public function test_los_datos_del_tutor_con_cuenta_solo_los_edita_el(): void
    {
        $ana = Tutor::firstWhere('apellido', 'Pérez');
        $carlos = Tutor::firstWhere('apellido', 'López');      // sin cuenta
        $vet = $this->usuario('veterinario@hcvu.test');
        $tutora = $this->usuario('tutor@hcvu.test');

        $this->assertTrue($tutora->can('update', $ana));
        $this->assertFalse($tutora->can('view', $carlos));
        $this->assertTrue($vet->can('view', $ana));
        $this->assertFalse($vet->can('update', $ana));
        $this->assertTrue($vet->can('update', $carlos));
    }
}
