<?php

namespace Modules\Auth\Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesYPermisosSeeder::class);
    }

    public function test_muestra_la_pantalla_de_registro(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('<formulario-registro', false);
    }

    public function test_crea_la_cuenta_e_inicia_sesion(): void
    {
        $this->post('/register', [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'password' => 'Secreta123',
            'password_confirmation' => 'Secreta123',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ana@example.com', 'activo' => true]);
    }

    public function test_quien_se_registra_queda_como_tutor(): void
    {
        $this->post('/register', [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'password' => 'Secreta123',
            'password_confirmation' => 'Secreta123',
        ]);

        $this->assertSame(['tutor'], User::firstWhere('email', 'ana@example.com')->getRoleNames()->all());
    }

    public function test_rechaza_un_email_ya_registrado(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->from('/register')->post('/register', [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'password' => 'Secreta123',
            'password_confirmation' => 'Secreta123',
        ])->assertRedirect('/register')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_rechaza_contrasenas_que_no_coinciden(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'password' => 'Secreta123',
            'password_confirmation' => 'Otra12345',
        ])->assertRedirect('/register')->assertSessionHasErrors('password');

        $this->assertGuest();
    }
}
