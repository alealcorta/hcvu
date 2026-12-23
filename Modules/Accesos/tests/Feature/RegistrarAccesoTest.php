<?php

namespace Modules\Accesos\Tests\Feature;

use App\Models\AccesoHistoria;
use App\Models\Clinica;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Modules\Accesos\Events\AccesoAHistoria;
use Modules\Accesos\Listeners\RegistrarAcceso;
use Tests\TestCase;

/**
 * El listener con los datos de prueba (DatosDePruebaSeeder): Diego (veterinario@) atiende en
 * Clínica del Parque y Laura (veterinaria@) en Veterinaria San Martín. Ana (tutor@) es la tutora de Luna.
 *
 * Usa dos rutas de prueba que disparan el evento: una web (con sesión) y una de API (sin sesión).
 */
class RegistrarAccesoTest extends TestCase
{
    use RefreshDatabase;

    private Mascota $luna;

    /** Los datos de prueba ya traen accesos: los tests miran solo los que se crean después. */
    private int $ultimoAcceso;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->luna = Mascota::firstWhere('nombre', 'Luna');
        $this->ultimoAcceso = (int) AccesoHistoria::max('id');

        $disparar = function (Mascota $mascota) {
            AccesoAHistoria::dispatch(request()->user(), $mascota, AccesoHistoria::ACCION_VER_FICHA);

            return 'ok';
        };
        Route::middleware(['web', 'auth'])->get('_prueba/web/{mascota}', $disparar);
        Route::middleware(['api', 'auth:sanctum'])->get('_prueba/api/{mascota}', $disparar);
    }

    private function nuevos()
    {
        return AccesoHistoria::where('id', '>', $this->ultimoAcceso);
    }

    private function usuario(string $email): User
    {
        return User::firstWhere('email', $email);
    }

    private function clinica(string $nombre): Clinica
    {
        return Clinica::firstWhere('nombre', $nombre);
    }

    public function test_registra_el_acceso_del_veterinario(): void
    {
        $diego = $this->usuario('veterinario@hcvu.test');

        $this->actingAs($diego)->get("/_prueba/web/{$this->luna->id}")->assertOk();

        $acceso = $this->nuevos()->sole();
        $this->assertSame($this->luna->id, $acceso->mascota_id);
        $this->assertSame($diego->veterinario->id, $acceso->veterinario_id);
        $this->assertSame('ver_ficha', $acceso->accion);
        $this->assertNull($acceso->clinica_id);      // todavía no eligió lugar de atención
        $this->assertNull($acceso->adjunto_id);
        $this->assertSame('127.0.0.1', $acceso->ip);
    }

    public function test_guarda_el_lugar_de_atencion_elegido_en_la_sesion(): void
    {
        $parque = $this->clinica('Clínica del Parque');

        $this->actingAs($this->usuario('veterinario@hcvu.test'))
            ->withSession(['lugar_atencion_id' => $parque->id])
            ->get("/_prueba/web/{$this->luna->id}")->assertOk();

        $this->assertSame($parque->id, $this->nuevos()->sole()->clinica_id);
    }

    public function test_no_guarda_una_clinica_donde_el_veterinario_no_atiende(): void
    {
        // Diego no atiende en San Martín (la base no lo controla: lo hace el listener)
        $this->actingAs($this->usuario('veterinario@hcvu.test'))
            ->withSession(['lugar_atencion_id' => $this->clinica('Veterinaria San Martín')->id])
            ->get("/_prueba/web/{$this->luna->id}")->assertOk();

        $this->assertNull($this->nuevos()->sole()->clinica_id);
    }

    public function test_sin_sesion_como_en_la_api_registra_sin_clinica(): void
    {
        $this->actingAs($this->usuario('veterinario@hcvu.test'), 'sanctum')
            ->getJson("/_prueba/api/{$this->luna->id}")->assertOk();

        $this->assertNull($this->nuevos()->sole()->clinica_id);
    }

    public function test_no_registra_al_tutor(): void
    {
        $this->actingAs($this->usuario('tutor@hcvu.test'))->get("/_prueba/web/{$this->luna->id}")->assertOk();

        $this->assertSame(0, $this->nuevos()->count());
    }

    public function test_el_listener_es_sincronico(): void
    {
        // En una cola no estarían la sesión ni la IP, y un error no frenaría la pantalla
        $this->assertNotInstanceOf(ShouldQueue::class, app(RegistrarAcceso::class));
    }
}
