<?php

namespace Modules\Administracion\Tests\Feature;

use App\Enums\Rol;
use App\Models\Provincia;
use App\Models\User;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProvinciasTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/administracion/provincias';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesYPermisosSeeder::class);
    }

    private function usuarioCon(Rol $rol): User
    {
        return tap(User::factory()->create())->assignRole($rol->value);
    }

    private function comoAdmin(): static
    {
        return $this->actingAs($this->usuarioCon(Rol::Administrador));
    }

    public function test_el_administrador_ve_la_pantalla_con_las_provincias(): void
    {
        Provincia::create(['nombre' => 'Mendoza']);

        $this->comoAdmin()->get(self::URL)
            ->assertOk()
            ->assertSee('<abm-provincias', false)
            ->assertSee('Mendoza');
    }

    public function test_solo_entra_quien_gestiona_catalogos(): void
    {
        $this->get(self::URL)->assertRedirect('/login');

        $this->actingAs($this->usuarioCon(Rol::Veterinario))->get(self::URL)->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::Tutor))->postJson(self::URL, ['nombre' => 'Salta'])->assertForbidden();
    }

    public function test_el_menu_muestra_provincias_solo_al_administrador(): void
    {
        $this->comoAdmin()->get('/')->assertSee(self::URL);
        $this->actingAs($this->usuarioCon(Rol::Veterinario))->get('/')->assertDontSee(self::URL);
    }

    public function test_crea_una_provincia(): void
    {
        $this->comoAdmin()->postJson(self::URL, ['nombre' => '  Tierra del Fuego  '])
            ->assertCreated()
            ->assertJson(['nombre' => 'Tierra del Fuego']);

        $this->assertDatabaseHas('provincias', ['nombre' => 'Tierra del Fuego']);
    }

    public function test_rechaza_nombres_vacios_o_repetidos(): void
    {
        Provincia::create(['nombre' => 'Salta']);

        $this->comoAdmin()->postJson(self::URL, ['nombre' => ''])->assertJsonValidationErrors('nombre');
        $this->postJson(self::URL, ['nombre' => 'Salta'])
            ->assertJsonValidationErrors(['nombre' => 'Ya existe una provincia con ese nombre.']);
    }

    public function test_edita_una_provincia_y_puede_guardar_su_mismo_nombre(): void
    {
        $provincia = Provincia::create(['nombre' => 'Cordoba']);

        $this->comoAdmin()->putJson(self::URL."/{$provincia->id}", ['nombre' => 'Córdoba'])
            ->assertOk()
            ->assertJson(['id' => $provincia->id, 'nombre' => 'Córdoba']);

        $this->putJson(self::URL."/{$provincia->id}", ['nombre' => 'Córdoba'])->assertOk();
    }

    public function test_borra_una_provincia_sin_uso(): void
    {
        $provincia = Provincia::create(['nombre' => 'Jujuy']);

        $this->comoAdmin()->deleteJson(self::URL."/{$provincia->id}")->assertNoContent();

        $this->assertDatabaseMissing('provincias', ['id' => $provincia->id]);
    }

    public function test_no_borra_una_provincia_que_usa_un_tutor(): void
    {
        $provincia = Provincia::create(['nombre' => 'Neuquén']);
        DB::table('tutores')->insert([
            'nombre' => 'Ana', 'apellido' => 'Pérez', 'numero_documento' => '30111222',
            'telefono' => '2994000000', 'provincia_id' => $provincia->id,
        ]);

        $this->comoAdmin()->deleteJson(self::URL."/{$provincia->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No se puede borrar Neuquén: hay tutores, veterinarios o clínicas que la usan.');

        $this->assertDatabaseHas('provincias', ['id' => $provincia->id]);
    }
}
