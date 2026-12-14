<?php

namespace Modules\HistoriaClinica\Tests\Feature;

use App\Models\Adjunto;
use App\Models\Alerta;
use App\Models\Anulacion;
use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\Tratamiento;
use App\Models\Vacuna;
use App\Models\Vacunacion;
use App\Models\Veterinario;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Punto 1.1: a una consulta le agrega tratamientos, alertas, vacunaciones y adjuntos solo el veterinario
 * que la cargó, dentro de las 24 h desde que la cargó (ventana_carga()), y solo si es la versión vigente
 * (ni corregida ni anulada). Lo controla el trigger validar_consulta_abierta en las cuatro tablas,
 * así que vale también para los módulos 7 a 9.
 *
 * El plazo se cuenta desde que se cargó la consulta (created_at), no desde la atención. Para tener
 * consultas cargadas hace horas se usa la carga histórica del esquema (hcvu.carga_historica).
 */
class RegistroFueraDePlazoTest extends TestCase
{
    use RefreshDatabase;

    private Veterinario $laura;

    private Veterinario $diego;

    private Mascota $luna;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->laura = Veterinario::firstWhere('nombre', 'Laura');
        $this->diego = Veterinario::firstWhere('nombre', 'Diego');
        $this->luna = Mascota::firstWhere('nombre', 'Luna');
    }

    /** Los cuatro registros que se agregan a una consulta. */
    public static function registros(): array
    {
        return [
            'tratamiento' => ['tratamiento'],
            'alerta' => ['alerta'],
            'vacunación' => ['vacunacion'],
            'adjunto' => ['adjunto'],
        ];
    }

    /** Una consulta de Laura cargada hace $horas horas (atendida una hora antes de cargarla). */
    private function consultaCargadaHace(int|float $horas, array $datos = []): Consulta
    {
        $cargada = now()->subMinutes((int) round($horas * 60));

        // Solo la consulta va con fecha del pasado: el registro que se agrega toma la hora real de la base
        DB::statement("SET LOCAL hcvu.carga_historica = 'on'");
        $consulta = new Consulta([
            'mascota_id' => $this->luna->id, 'veterinario_id' => $this->laura->id, 'clinica_id' => null,
            'fecha_atencion' => $cargada->copy()->subHour(), 'motivo' => 'Control', ...$datos,
        ]);
        $consulta->created_at = $cargada;
        $consulta->save();
        DB::statement("SET LOCAL hcvu.carga_historica = 'off'");

        return $consulta;
    }

    /** Agrega a la consulta un registro del tipo indicado, cargado por $veterinario. */
    private function agregar(string $tipo, Consulta $consulta, ?Veterinario $veterinario = null): void
    {
        $base = ['consulta_id' => $consulta->id, 'cargado_por' => ($veterinario ?? $this->laura)->id];

        match ($tipo) {
            'tratamiento' => Tratamiento::create([...$base, 'medicamento' => 'Meloxicam', 'dosis' => '1 mg',
                'frecuencia' => 'Cada 24 horas', 'fecha_inicio' => Carbon::today()]),
            'alerta' => Alerta::create([...$base, 'tipo' => 'patologia_cronica', 'descripcion' => 'Displasia de cadera']),
            // Transcripta de la libreta: la fecha de aplicación no depende de la hora de la consulta
            'vacunacion' => Vacunacion::create([...$base, 'vacuna_id' => Vacuna::firstWhere('nombre', 'Séxtuple canina')->id,
                'fecha_aplicacion' => Carbon::today()->subMonth(), 'origen' => 'transcripta']),
            'adjunto' => Adjunto::create([...$base, 'nombre_original' => 'radiografia.png',
                'ruta' => 'adjuntos/'.uniqid('prueba-', true).'.png', 'mime_type' => 'image/png',
                'tamano_bytes' => 2048, 'hash_sha256' => hash('sha256', uniqid())]),
        };
    }

    /**
     * Corre la carga en su propia transacción (para que el rechazo no aborte la de la prueba)
     * y devuelve el mensaje con que la rechaza la base.
     */
    private function rechazo(Closure $carga): string
    {
        try {
            DB::transaction($carga);
        } catch (QueryException $e) {
            $this->assertSame('23514', $e->getCode());

            return $e->getMessage();
        }

        $this->fail('La base aceptó un registro que tenía que rechazar.');
    }

    private function cantidad(string $tipo, Consulta $consulta): int
    {
        return DB::table(['tratamiento' => 'tratamientos', 'alerta' => 'alertas',
            'vacunacion' => 'vacunaciones', 'adjunto' => 'adjuntos'][$tipo])
            ->where('consulta_id', $consulta->id)->count();
    }

    #[DataProvider('registros')]
    public function test_dentro_de_las_24_horas_el_veterinario_de_la_consulta_agrega_registros(string $tipo): void
    {
        $consulta = $this->consultaCargadaHace(23);

        $this->agregar($tipo, $consulta);

        $this->assertSame(1, $this->cantidad($tipo, $consulta));
    }

    #[DataProvider('registros')]
    public function test_pasadas_las_24_horas_la_consulta_esta_cerrada(string $tipo): void
    {
        $consulta = $this->consultaCargadaHace(25);

        $mensaje = $this->rechazo(fn () => $this->agregar($tipo, $consulta));

        $this->assertStringContainsString('La consulta está cerrada', $mensaje);
        $this->assertSame(0, $this->cantidad($tipo, $consulta));
    }

    #[DataProvider('registros')]
    public function test_otro_veterinario_no_agrega_registros_aunque_este_en_plazo(string $tipo): void
    {
        $consulta = $this->consultaCargadaHace(1);

        $mensaje = $this->rechazo(fn () => $this->agregar($tipo, $consulta, $this->diego));

        $this->assertStringContainsString('Solo el veterinario de la consulta puede agregarle registros', $mensaje);
        $this->assertSame(0, $this->cantidad($tipo, $consulta));
    }

    #[DataProvider('registros')]
    public function test_en_una_consulta_corregida_se_agrega_en_la_version_vigente(string $tipo): void
    {
        $original = $this->consultaCargadaHace(2);
        $correccion = $this->consultaCargadaHace(1, ['consulta_corregida_id' => $original->id]);

        $mensaje = $this->rechazo(fn () => $this->agregar($tipo, $original));
        $this->assertStringContainsString('La consulta fue corregida: cargue el registro en la versión vigente', $mensaje);

        $this->agregar($tipo, $correccion);
        $this->assertSame(1, $this->cantidad($tipo, $correccion));
    }

    #[DataProvider('registros')]
    public function test_a_una_consulta_anulada_no_se_le_agregan_registros(string $tipo): void
    {
        $consulta = $this->consultaCargadaHace(1);
        Anulacion::create([
            'consulta_id' => $consulta->id, 'veterinario_id' => $this->laura->id, 'motivo' => 'Cargada por error',
        ]);

        $mensaje = $this->rechazo(fn () => $this->agregar($tipo, $consulta));

        $this->assertStringContainsString('La consulta está anulada', $mensaje);
        $this->assertSame(0, $this->cantidad($tipo, $consulta));
    }

    public function test_el_plazo_se_cuenta_desde_la_carga_y_no_desde_la_atencion(): void
    {
        // Atendida hace 5 días pero cargada hace una hora: todavía está abierta
        $consulta = $this->consultaCargadaHace(1, ['fecha_atencion' => now()->subDays(5)]);

        $this->agregar('tratamiento', $consulta);

        $this->assertSame(1, $this->cantidad('tratamiento', $consulta));
    }
}
