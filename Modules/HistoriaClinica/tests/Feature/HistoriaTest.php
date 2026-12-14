<?php

namespace Modules\HistoriaClinica\Tests\Feature;

use App\Models\Anulacion;
use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\User;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vista cronológica con los datos de prueba (DatosDePruebaSeeder). Luna tiene tres consultas:
 * control con dos vacunas (hace 8 meses), dermatitis con tratamiento y alerta (hace 3 meses)
 * y vómitos con Diego en Clínica del Parque (hace 2 semanas). Michi no tiene consultas.
 */
class HistoriaTest extends TestCase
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

    private function mascota(string $nombre): Mascota
    {
        return Mascota::firstWhere('nombre', $nombre);
    }

    private function url(Mascota $mascota): string
    {
        return "/mascotas/{$mascota->id}/historia";
    }

    /** @return list<array<string, mixed>> las entradas que recibe el componente */
    private function entradas(Mascota $mascota): array
    {
        return $this->actingAs($this->usuario('veterinaria@hcvu.test'))
            ->get($this->url($mascota))
            ->assertOk()
            ->viewData('entradas');
    }

    private function consultaDeLaura(Mascota $mascota, array $datos = []): Consulta
    {
        return Consulta::create([
            'mascota_id' => $mascota->id,
            'veterinario_id' => Veterinario::firstWhere('nombre', 'Laura')->id,
            'fecha_atencion' => now()->subHour(),
            'motivo' => 'Renguera',
            ...$datos,
        ]);
    }

    public function test_muestra_las_consultas_de_la_mas_reciente_a_la_mas_vieja(): void
    {
        $luna = $this->mascota('Luna');

        $this->actingAs($this->usuario('veterinaria@hcvu.test'))->get($this->url($luna))
            ->assertOk()
            ->assertSee('<historia-cronologica', false)
            ->assertViewHas('mascota', fn (array $m) => $m['nombre'] === 'Luna')
            ->assertViewHas('urlNuevaConsulta', route('historiaclinica.consultas.create', $luna));

        $entradas = $this->entradas($luna);

        $this->assertSame(
            ['Vómitos desde ayer', 'Picazón y enrojecimiento en abdomen', 'Control anual y vacunación'],
            array_column($entradas, 'motivo'),
        );
        $this->assertSame('Diego Fernández', $entradas[0]['veterinario']);
        $this->assertSame('Clínica del Parque', $entradas[0]['lugar']);
        $this->assertSame(['27,90 kg', '39,1 °C', '100 lpm'], array_column($entradas[0]['signos'], 'valor'));
    }

    public function test_cada_consulta_trae_sus_tratamientos_alertas_y_vacunas(): void
    {
        [, $dermatitis, $control] = $this->entradas($this->mascota('Luna'));

        $this->assertSame('Prednisolona', $dermatitis['tratamientos'][0]['medicamento']);
        $this->assertSame('10 mg · Cada 24 horas · Oral', $dermatitis['tratamientos'][0]['detalle']);
        $this->assertNull($dermatitis['tratamientos'][0]['suspendido']);
        $this->assertSame('Alergia', $dermatitis['alertas'][0]['tipo']);
        $this->assertSame('Alergia a la penicilina', $dermatitis['alertas'][0]['descripcion']);

        $this->assertSame(['Séxtuple canina', 'Antirrábica'], array_column($control['vacunaciones'], 'vacuna'));
        $this->assertSame('vigente', $control['vacunaciones'][0]['estado']);
        $this->assertSame([], $control['tratamientos']);
    }

    public function test_una_consulta_corregida_es_una_sola_entrada_con_sus_versiones_anteriores(): void
    {
        $luna = $this->mascota('Luna');
        $original = $this->consultaDeLaura($luna, ['diagnostico' => 'Esguince']);
        $this->consultaDeLaura($luna, ['consulta_corregida_id' => $original->id, 'diagnostico' => 'Luxación de rótula']);

        $entradas = $this->entradas($luna);
        $renguera = collect($entradas)->firstWhere('motivo', 'Renguera');

        $this->assertCount(4, $entradas);
        $this->assertTrue($renguera['corregida']);
        $this->assertSame('Luxación de rótula', $renguera['diagnostico']);
        $this->assertSame(['Esguince'], array_column($renguera['versiones_anteriores'], 'diagnostico'));
    }

    public function test_una_consulta_anulada_sale_marcada_con_el_motivo(): void
    {
        $luna = $this->mascota('Luna');
        $consulta = $this->consultaDeLaura($luna);
        Anulacion::create([
            'consulta_id' => $consulta->id, 'veterinario_id' => $consulta->veterinario_id,
            'motivo' => 'Cargada en la mascota equivocada',
        ]);

        $renguera = collect($this->entradas($luna))->firstWhere('motivo', 'Renguera');

        $this->assertSame('Cargada en la mascota equivocada', $renguera['anulada']['motivo']);
        $this->assertSame('Laura Gómez', $renguera['anulada']['por']);
    }

    public function test_una_mascota_sin_consultas_tiene_la_historia_vacia(): void
    {
        $this->assertSame([], $this->entradas($this->mascota('Michi')));
    }

    public function test_solo_ve_la_historia_un_veterinario_habilitado(): void
    {
        $luna = $this->mascota('Luna');

        $this->get($this->url($luna))->assertRedirect('/login');

        // El tutor la ve desde el portal (módulo 10), no desde esta ruta
        foreach (['admin@hcvu.test', 'tutor@hcvu.test', 'pendiente@hcvu.test'] as $email) {
            $this->actingAs($this->usuario($email))->get($this->url($luna))->assertForbidden();
        }
    }

    public function test_despues_del_alta_vuelve_a_la_historia_con_el_aviso(): void
    {
        $luna = $this->mascota('Luna');
        $this->actingAs($this->usuario('veterinaria@hcvu.test'));

        $this->postJson("/mascotas/{$luna->id}/consultas", [
            'fecha_atencion' => now()->subHour()->format('Y-m-d\TH:i'), 'clinica_id' => null, 'motivo' => 'Control',
        ])->assertCreated()->assertJsonPath('historia_url', route('historiaclinica.historia', $luna));

        $this->get($this->url($luna))
            ->assertViewHas('aviso', 'Consulta registrada.')
            ->assertViewHas('entradas', fn (array $e) => $e[0]['motivo'] === 'Control');
    }
}
