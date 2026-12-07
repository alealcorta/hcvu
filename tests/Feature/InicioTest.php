<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InicioTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_sesion_redirige_al_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_con_sesion_muestra_el_inicio_y_cerrar_sesion(): void
    {
        $user = User::factory()->create(['name' => 'Ana Pérez']);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Ana Pérez')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Cerrar sesión');
    }

    public function test_vue_no_interpreta_llaves_en_el_nombre_del_usuario(): void
    {
        // Un nombre con {{ }} no tiene que ejecutarse como expresión de Vue
        $user = User::factory()->create(['name' => '{{ 7*7 }}']);

        $this->actingAs($user)
            ->get('/')
            ->assertSee('<span v-pre>{{ 7*7 }}</span>', false);
    }

    public function test_despues_de_cerrar_sesion_vuelve_al_login(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout');

        $this->assertGuest();
        $this->get('/')->assertRedirect('/login');
    }
}
