<?php

namespace Modules\Auth\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_muestra_la_pantalla_de_login(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<formulario-login', false);
    }

    public function test_ingresa_con_credenciales_correctas(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_rechaza_una_contrasena_incorrecta(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_rechaza_una_cuenta_dada_de_baja(): void
    {
        $user = User::factory()->create(['activo' => false]);

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'La cuenta está dada de baja.']);

        $this->assertGuest();
    }

    public function test_las_rutas_protegidas_redirigen_al_login(): void
    {
        $this->get('/logs')->assertRedirect('/login');
    }

    public function test_cierra_la_sesion(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
