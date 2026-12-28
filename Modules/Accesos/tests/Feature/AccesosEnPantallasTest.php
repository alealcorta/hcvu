<?php

namespace Modules\Accesos\Tests\Feature;

use App\Models\AccesoHistoria;
use App\Models\Clinica;
use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Cada pantalla que muestra la historia clínica deja su registro, y un acceso rechazado no.
 * Datos de prueba: Laura (veterinaria@) atiende en Veterinaria San Martín; Luna es de Ana (tutor@).
 */
class AccesosEnPantallasTest extends TestCase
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
    }

    private function nuevos(): Builder
    {
        return AccesoHistoria::where('id', '>', $this->ultimoAcceso);
    }

    private function usuario(string $email): User
    {
        return User::firstWhere('email', $email);
    }

    private function comoLaura(): static
    {
        return $this->actingAs($this->usuario('veterinaria@hcvu.test'));
    }

    public function test_abrir_la_historia_deja_el_registro(): void
    {
        $this->comoLaura()->get("/mascotas/{$this->luna->id}/historia")->assertOk();

        $acceso = $this->nuevos()->sole();
        $this->assertSame($this->luna->id, $acceso->mascota_id);
        $this->assertSame('ver_ficha', $acceso->accion);
    }

    public function test_abrir_la_correccion_de_una_consulta_deja_el_registro(): void
    {
        $id = $this->comoLaura()->postJson("/mascotas/{$this->luna->id}/consultas", [
            'fecha_atencion' => now()->subHours(2)->format('Y-m-d\TH:i'),
            'clinica_id' => Clinica::firstWhere('nombre', 'Veterinaria San Martín')->id,
            'motivo' => 'Renguera',
            'diagnostico' => 'Esguince',
        ])->assertCreated()->json('id');

        $this->get("/mascotas/{$this->luna->id}/consultas/{$id}/corregir")->assertOk();

        $this->assertSame(['ver_ficha'], $this->nuevos()->pluck('accion')->all());
    }

    public function test_un_acceso_rechazado_no_deja_registro(): void
    {
        // Veterinario sin matrícula validada, administrador y tutor (que entra por el portal, no por acá)
        foreach (['pendiente@hcvu.test', 'admin@hcvu.test', 'tutor@hcvu.test'] as $email) {
            $this->actingAs($this->usuario($email))->get("/mascotas/{$this->luna->id}/historia")->assertForbidden();
        }

        // Diego no cargó esta consulta: no puede abrir su corrección
        $consulta = Consulta::where('mascota_id', $this->luna->id)->firstOrFail();
        $this->actingAs($this->usuario('veterinario@hcvu.test'))
            ->get("/mascotas/{$this->luna->id}/consultas/{$consulta->id}/corregir")->assertForbidden();

        $this->assertSame(0, $this->nuevos()->count());
    }

    public function test_si_no_se_puede_guardar_el_acceso_no_se_muestra_la_historia(): void
    {
        AccesoHistoria::creating(fn () => throw new RuntimeException('La base no está disponible'));
        $this->withoutExceptionHandling();

        $this->expectException(RuntimeException::class);

        $this->comoLaura()->get("/mascotas/{$this->luna->id}/historia");
    }
}
