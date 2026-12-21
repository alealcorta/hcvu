<?php

namespace Modules\HistoriaClinica\Tests\Feature;

use App\Models\Anulacion;
use App\Models\Clinica;
use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Correcciones y anulaciones de consultas (punto 2.2), con los datos de prueba (DatosDePruebaSeeder).
 * Laura (veterinaria@) cargó dos consultas viejas de Luna (8 y 3 meses) y Diego (veterinario@) una de hace 2 semanas.
 */
class CorreccionesYAnulacionesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function usuario(string $email): User
    {
        return User::firstWhere('email', $email);
    }

    private function luna(): Mascota
    {
        return Mascota::firstWhere('nombre', 'Luna');
    }

    private function comoLaura(): static
    {
        return $this->actingAs($this->usuario('veterinaria@hcvu.test'));
    }

    private function datos(array $cambios = []): array
    {
        return [
            'fecha_atencion' => now()->subHours(2)->format('Y-m-d\TH:i'),
            'clinica_id' => Clinica::firstWhere('nombre', 'Veterinaria San Martín')->id,
            'motivo' => 'Renguera',
            'diagnostico' => 'Esguince',
            ...$cambios,
        ];
    }

    /** Laura carga una consulta de hoy por la pantalla de alta. */
    private function consultaDeHoy(): Consulta
    {
        $id = $this->comoLaura()->postJson("/mascotas/{$this->luna()->id}/consultas", $this->datos())
            ->assertCreated()->json('id');

        return Consulta::findOrFail($id);
    }

    private function corregir(Consulta $consulta, array $cambios = []): TestResponse
    {
        return $this->postJson("/mascotas/{$consulta->mascota_id}/consultas/{$consulta->id}/correcciones", $this->datos($cambios));
    }

    private function anular(Consulta $consulta, string $motivo = 'Cargada en la mascota equivocada'): TestResponse
    {
        return $this->postJson("/mascotas/{$consulta->mascota_id}/consultas/{$consulta->id}/anulacion",
            ['motivo' => $motivo, 'clinica_id' => null]);
    }

    /** @return array<string, mixed> la entrada de la historia que tiene ese motivo */
    private function entrada(string $motivo): array
    {
        return collect($this->get("/mascotas/{$this->luna()->id}/historia")->viewData('entradas'))->firstWhere('motivo', $motivo);
    }

    public function test_la_historia_ofrece_corregir_y_anular_solo_al_autor_y_dentro_del_plazo(): void
    {
        $hoy = $this->consultaDeHoy();

        $this->comoLaura();
        $this->assertSame([
            'corregir' => route('historiaclinica.consultas.corregir', [$hoy->mascota_id, $hoy->id]),
            'anular' => route('historiaclinica.consultas.anular', [$hoy->mascota_id, $hoy->id]),
        ], $this->entrada('Renguera')['acciones']);

        // Su consulta de hace 3 meses ya no se corrige (la base no acepta la atención de hace más de 7 días)
        $vieja = $this->entrada('Picazón y enrojecimiento en abdomen')['acciones'];
        $this->assertNull($vieja['corregir']);
        $this->assertNotNull($vieja['anular']);

        // La de Diego no la puede tocar
        $this->assertSame(['corregir' => null, 'anular' => null], $this->entrada('Vómitos desde ayer')['acciones']);
    }

    public function test_el_formulario_de_correccion_arranca_con_los_datos_de_la_consulta(): void
    {
        $hoy = $this->consultaDeHoy();

        $this->get("/mascotas/{$hoy->mascota_id}/consultas/{$hoy->id}/corregir")
            ->assertOk()
            ->assertSee('/correcciones', false)
            ->assertViewHas('consulta', fn (array $c) => $c['id'] === $hoy->id
                && $c['datos']['motivo'] === 'Renguera'
                && $c['datos']['diagnostico'] === 'Esguince');
    }

    public function test_la_correccion_es_una_consulta_nueva_y_la_anterior_queda_como_version_anterior(): void
    {
        $hoy = $this->consultaDeHoy();

        $id = $this->corregir($hoy, ['diagnostico' => 'Luxación de rótula'])
            ->assertCreated()
            ->assertJsonPath('historia_url', route('historiaclinica.historia', $hoy->mascota_id))
            ->json('id');

        $this->assertSame($hoy->id, Consulta::findOrFail($id)->consulta_corregida_id);
        $this->assertSame('Esguince', $hoy->fresh()->diagnostico);   // la original no cambió
        $this->assertSame('Corrección registrada. La versión anterior queda en la historia.',
            $this->get("/mascotas/{$hoy->mascota_id}/historia")->viewData('aviso'));

        $entrada = $this->entrada('Renguera');
        $this->assertSame($id, $entrada['id']);
        $this->assertSame('Luxación de rótula', $entrada['diagnostico']);
        $this->assertSame(['Esguince'], array_column($entrada['versiones_anteriores'], 'diagnostico'));
    }

    public function test_solo_se_corrige_la_ultima_version(): void
    {
        $hoy = $this->consultaDeHoy();
        $segunda = Consulta::findOrFail($this->corregir($hoy, ['diagnostico' => 'Segunda'])->json('id'));

        $this->corregir($hoy, ['diagnostico' => 'Otra'])->assertForbidden();
        $this->get("/mascotas/{$hoy->mascota_id}/consultas/{$hoy->id}/corregir")->assertForbidden();

        $this->corregir($segunda, ['diagnostico' => 'Tercera'])->assertCreated();
        $this->assertSame(['Segunda', 'Esguince'], array_column($this->entrada('Renguera')['versiones_anteriores'], 'diagnostico'));
    }

    public function test_la_correccion_se_valida_como_el_alta(): void
    {
        $hoy = $this->consultaDeHoy();

        $this->corregir($hoy, ['motivo' => '', 'temperatura_c' => '20'])
            ->assertJsonValidationErrors(['motivo', 'temperatura_c']);
    }

    public function test_solo_corrige_y_anula_quien_cargo_la_consulta(): void
    {
        $hoy = $this->consultaDeHoy();

        $this->actingAs($this->usuario('veterinario@hcvu.test'));
        $this->corregir($hoy)->assertForbidden();
        $this->anular($hoy)->assertForbidden();

        foreach (['admin@hcvu.test', 'tutor@hcvu.test', 'pendiente@hcvu.test'] as $email) {
            $this->actingAs($this->usuario($email));
            $this->corregir($hoy)->assertForbidden();
            $this->anular($hoy)->assertForbidden();
        }

        $this->assertFalse(Consulta::where('consulta_corregida_id', $hoy->id)->exists());
        $this->assertNull($hoy->anulacion()->first());
    }

    public function test_pasados_7_dias_de_la_atencion_no_se_corrige_pero_se_puede_anular(): void
    {
        $vieja = Consulta::firstWhere('motivo', 'Picazón y enrojecimiento en abdomen');
        $this->comoLaura();

        $this->get("/mascotas/{$vieja->mascota_id}/consultas/{$vieja->id}/corregir")->assertForbidden();
        $this->corregir($vieja, ['fecha_atencion' => $vieja->fecha_atencion->format('Y-m-d\TH:i')])->assertForbidden();

        $this->anular($vieja)->assertCreated();
    }

    public function test_anula_la_consulta_con_el_motivo(): void
    {
        $hoy = $this->consultaDeHoy();

        $this->anular($hoy)->assertCreated();

        $this->assertDatabaseHas('anulaciones', [
            'consulta_id' => $hoy->id, 'veterinario_id' => $hoy->veterinario_id,
            'clinica_id' => null, 'motivo' => 'Cargada en la mascota equivocada',
        ]);
        $this->assertSame('Cargada en la mascota equivocada', $this->entrada('Renguera')['anulada']['motivo']);
        $this->assertSame(['corregir' => null, 'anular' => null], $this->entrada('Renguera')['acciones']);
    }

    public function test_lo_anulado_no_se_corrige_ni_se_vuelve_a_anular(): void
    {
        $hoy = $this->consultaDeHoy();
        $this->anular($hoy)->assertCreated();

        $this->corregir($hoy)->assertForbidden();
        $this->anular($hoy, 'De nuevo')->assertForbidden();
        $this->assertSame(1, Anulacion::where('consulta_id', $hoy->id)->count());
    }

    public function test_una_consulta_corregida_se_anula_desde_la_ultima_version_y_se_anula_toda_la_cadena(): void
    {
        $hoy = $this->consultaDeHoy();
        $correccion = Consulta::findOrFail($this->corregir($hoy, ['diagnostico' => 'Luxación'])->json('id'));

        $this->anular($hoy)->assertForbidden();
        $this->anular($correccion)->assertCreated();

        $entrada = $this->entrada('Renguera');
        $this->assertNotNull($entrada['anulada']);
        $this->assertCount(1, $entrada['versiones_anteriores']);
    }

    public function test_la_anulacion_pide_motivo_y_un_lugar_donde_atiende(): void
    {
        $hoy = $this->consultaDeHoy();
        $parque = Clinica::firstWhere('nombre', 'Clínica del Parque');

        $this->postJson("/mascotas/{$hoy->mascota_id}/consultas/{$hoy->id}/anulacion", ['motivo' => '', 'clinica_id' => $parque->id])
            ->assertJsonValidationErrors(['motivo', 'clinica_id']);

        $this->postJson("/mascotas/{$hoy->mascota_id}/consultas/{$hoy->id}/anulacion", [
            'motivo' => 'Duplicada', 'clinica_id' => Clinica::firstWhere('nombre', 'Veterinaria San Martín')->id,
        ])->assertCreated();
    }

    public function test_la_consulta_tiene_que_ser_de_la_mascota_de_la_url(): void
    {
        $hoy = $this->consultaDeHoy();
        $michi = Mascota::firstWhere('nombre', 'Michi');

        $this->get("/mascotas/{$michi->id}/consultas/{$hoy->id}/corregir")->assertNotFound();
        $this->postJson("/mascotas/{$michi->id}/consultas/{$hoy->id}/anulacion", ['motivo' => 'x'])->assertNotFound();
    }
}
