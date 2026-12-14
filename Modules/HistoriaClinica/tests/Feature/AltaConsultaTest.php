<?php

namespace Modules\HistoriaClinica\Tests\Feature;

use App\Models\Clinica;
use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\Tratamiento;
use App\Models\User;
use App\Models\Veterinario;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\HistoriaClinica\Services\RegistrarConsulta;
use Tests\TestCase;

/**
 * Alta de consulta con los datos de prueba (DatosDePruebaSeeder): Laura (veterinaria@) atiende en
 * Veterinaria San Martín, Diego (veterinario@) en Clínica del Parque y Martín (pendiente@) no está validado.
 */
class AltaConsultaTest extends TestCase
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

    private function luna(): Mascota
    {
        return Mascota::firstWhere('nombre', 'Luna');
    }

    private function url(Mascota $mascota, string $sufijo = ''): string
    {
        return "/mascotas/{$mascota->id}/consultas{$sufijo}";
    }

    private function datos(array $cambios = []): array
    {
        return [
            'fecha_atencion' => now()->subHour()->format('Y-m-d\TH:i'),
            'clinica_id' => Clinica::firstWhere('nombre', 'Veterinaria San Martín')->id,
            'motivo' => 'Control de oído',
            'anamnesis' => 'Sacude la cabeza desde hace dos días.',
            'peso_kg' => '28.3',
            'temperatura_c' => '38.7',
            'frecuencia_cardiaca' => '95',
            'frecuencia_respiratoria' => '20',
            'examen_fisico' => 'Conducto auditivo derecho eritematoso.',
            'diagnostico' => 'Otitis externa.',
            'indicaciones' => 'Limpieza diaria. Control en 7 días.',
            ...$cambios,
        ];
    }

    private function comoLaura(): static
    {
        return $this->actingAs($this->usuario('veterinaria@hcvu.test'));
    }

    public function test_el_veterinario_ve_el_formulario_con_sus_clinicas(): void
    {
        $this->comoLaura()->get($this->url($this->luna(), '/nueva'))
            ->assertOk()
            ->assertSee('<alta-consulta', false)
            ->assertViewHas('mascota', fn (array $m) => $m['nombre'] === 'Luna' && $m['tutor'] === 'Ana Pérez')
            ->assertViewHas('clinicas', fn ($clinicas) => $clinicas->pluck('nombre')->all() === ['Veterinaria San Martín']);
    }

    public function test_solo_carga_consultas_un_veterinario_habilitado(): void
    {
        $luna = $this->luna();

        $this->get($this->url($luna, '/nueva'))->assertRedirect('/login');

        foreach (['admin@hcvu.test', 'tutor@hcvu.test', 'pendiente@hcvu.test'] as $email) {
            $this->actingAs($this->usuario($email));
            $this->get($this->url($luna, '/nueva'))->assertForbidden();
            $this->postJson($this->url($luna), $this->datos(['clinica_id' => null]))->assertForbidden();
        }

        $this->assertSame(3, $luna->consultas()->count());
    }

    public function test_registra_la_consulta(): void
    {
        $luna = $this->luna();

        $respuesta = $this->comoLaura()->postJson($this->url($luna), $this->datos())
            ->assertCreated();

        $consulta = Consulta::findOrFail($respuesta->json('id'));
        $this->assertSame('Control de oído', $consulta->motivo);
        $this->assertSame($luna->id, $consulta->mascota_id);
        $this->assertSame(Veterinario::firstWhere('nombre', 'Laura')->id, $consulta->veterinario_id);
        $this->assertSame('Otitis externa.', $consulta->diagnostico);
        $this->assertSame('28.30', $consulta->peso_kg);
        $this->assertNull($consulta->consulta_corregida_id);
    }

    public function test_registra_una_atencion_particular_con_los_campos_opcionales_vacios(): void
    {
        $datos = $this->datos(['clinica_id' => null]);
        foreach (['anamnesis', 'peso_kg', 'temperatura_c', 'frecuencia_cardiaca', 'frecuencia_respiratoria',
            'examen_fisico', 'diagnostico', 'indicaciones'] as $campo) {
            $datos[$campo] = null;
        }

        $respuesta = $this->comoLaura()->postJson($this->url($this->luna()), $datos)->assertCreated();

        $this->assertDatabaseHas('consultas', ['id' => $respuesta->json('id'), 'clinica_id' => null, 'peso_kg' => null]);
    }

    public function test_solo_se_elige_una_clinica_donde_atiende_el_veterinario(): void
    {
        $parque = Clinica::firstWhere('nombre', 'Clínica del Parque');

        $this->comoLaura()->postJson($this->url($this->luna()), $this->datos(['clinica_id' => $parque->id]))
            ->assertJsonValidationErrors(['clinica_id' => 'Elegí una de las clínicas donde atendés, o atención particular.']);
    }

    public function test_la_fecha_de_atencion_no_es_futura_ni_de_hace_mas_de_7_dias(): void
    {
        $luna = $this->luna();
        $this->comoLaura();

        $this->postJson($this->url($luna), $this->datos(['fecha_atencion' => now()->addHour()->format('Y-m-d\TH:i')]))
            ->assertJsonValidationErrors('fecha_atencion');
        $this->postJson($this->url($luna), $this->datos(['fecha_atencion' => now()->subDays(8)->format('Y-m-d\TH:i')]))
            ->assertJsonValidationErrors(['fecha_atencion' => 'La consulta se puede cargar hasta 7 días después de la atención.']);
        $this->postJson($this->url($luna), $this->datos(['fecha_atencion' => now()->subDays(6)->format('Y-m-d\TH:i')]))
            ->assertCreated();
    }

    public function test_valida_el_motivo_y_los_signos_vitales(): void
    {
        $this->comoLaura()->postJson($this->url($this->luna()), $this->datos([
            'motivo' => '',
            'peso_kg' => '0',
            'temperatura_c' => '50',
            'frecuencia_cardiaca' => '500',
            'frecuencia_respiratoria' => '2.5',
        ]))->assertJsonValidationErrors(['motivo', 'peso_kg', 'temperatura_c', 'frecuencia_cardiaca', 'frecuencia_respiratoria']);
    }

    public function test_no_carga_consultas_en_una_mascota_dada_de_baja(): void
    {
        $luna = $this->luna();
        DB::table('mascotas')->where('id', $luna->id)->update([
            'baja_motivo' => 'error_carga', 'baja_at' => now(), 'baja_por' => $this->usuario('admin@hcvu.test')->id,
        ]);

        $this->comoLaura()->postJson($this->url($luna), $this->datos())->assertForbidden();
    }

    public function test_si_la_base_rechaza_un_registro_asociado_no_queda_la_consulta(): void
    {
        $luna = $this->luna();
        $diego = Veterinario::firstWhere('nombre', 'Diego');

        // Dentro de la misma transacción se agrega un tratamiento cargado por otro veterinario:
        // el trigger lo rechaza (punto 1.1) y tiene que revertirse también la consulta.
        $this->app->instance(RegistrarConsulta::class, new class($diego) extends RegistrarConsulta
        {
            public function __construct(private Veterinario $otro) {}

            public function __invoke(Veterinario $veterinario, Mascota $mascota, array $datos, ?Closure $registrosAsociados = null): Consulta
            {
                return parent::__invoke($veterinario, $mascota, $datos, fn (Consulta $consulta) => Tratamiento::create([
                    'consulta_id' => $consulta->id, 'cargado_por' => $this->otro->id, 'medicamento' => 'Amoxicilina',
                    'dosis' => '250 mg', 'frecuencia' => 'Cada 12 horas', 'fecha_inicio' => now()->toDateString(),
                ]));
            }
        });

        $this->comoLaura()->postJson($this->url($luna), $this->datos())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Solo el veterinario de la consulta puede agregarle registros');

        $this->assertSame(3, $luna->consultas()->count());
        $this->assertDatabaseMissing('consultas', ['motivo' => 'Control de oído']);
    }

    public function test_el_servicio_guarda_la_consulta_y_sus_registros_juntos(): void
    {
        $luna = $this->luna();
        $laura = Veterinario::firstWhere('nombre', 'Laura');

        $consulta = app(RegistrarConsulta::class)($laura, $luna, [
            'fecha_atencion' => now()->subMinutes(30), 'motivo' => 'Herida en pata', 'clinica_id' => null,
        ], fn (Consulta $c) => Tratamiento::create([
            'consulta_id' => $c->id, 'cargado_por' => $laura->id, 'medicamento' => 'Cefalexina',
            'dosis' => '500 mg', 'frecuencia' => 'Cada 12 horas', 'fecha_inicio' => now()->toDateString(),
        ]));

        $this->assertTrue($consulta->exists);
        $this->assertSame(1, $consulta->tratamientos()->count());
    }
}
