<?php

namespace Modules\Auth\Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class RecuperarPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_login_tiene_el_enlace_a_recuperar_contrasena(): void
    {
        $this->get('/login')->assertSee('url-olvide="'.route('password.request').'"', false);
    }

    public function test_muestra_la_pantalla_para_pedir_el_enlace(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('<formulario-olvide-password', false);
    }

    public function test_envia_el_enlace_al_email_de_la_cuenta(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', trans(Password::RESET_LINK_SENT));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_no_revela_si_el_email_no_tiene_cuenta(): void
    {
        Notification::fake();

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'nadie@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', trans(Password::RESET_LINK_SENT));

        Notification::assertNothingSent();
    }

    public function test_muestra_la_pantalla_de_contrasena_nueva(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->get('/reset-password/'.$token.'?email='.urlencode($user->email))
            ->assertOk()
            ->assertSee('<formulario-restablecer-password', false)
            ->assertSee('token="'.$token.'"', false)
            ->assertSee('email-anterior="'.$user->email.'"', false);
    }

    public function test_cambia_la_contrasena_con_un_token_valido(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NuevaClave123',
            'password_confirmation' => 'NuevaClave123',
        ])->assertRedirect('/login')
            ->assertSessionHas('status', trans(Password::PASSWORD_RESET));

        $this->assertTrue(Hash::check('NuevaClave123', $user->fresh()->password));
    }

    public function test_rechaza_un_token_invalido(): void
    {
        $user = User::factory()->create();

        $this->from('/reset-password/token-falso')->post('/reset-password', [
            'token' => 'token-falso',
            'email' => $user->email,
            'password' => 'NuevaClave123',
            'password_confirmation' => 'NuevaClave123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
