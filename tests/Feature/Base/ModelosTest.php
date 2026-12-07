<?php

namespace Tests\Feature\Base;

use App\Exceptions\ConflictoDeVersionException;
use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\Veterinario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

/**
 * Los modelos reflejan las reglas del esquema, y los seeders cargan datos que pasan los triggers.
 */
class ModelosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_los_seeders_cargan_catalogos_y_datos_de_prueba(): void
    {
        $this->assertDatabaseCount('provincias', 24);
        $this->assertDatabaseHas('razas', ['nombre' => 'Mestizo / sin definir']);

        $luna = Mascota::where('nombre', 'Luna')->firstOrFail();
        $this->assertSame('Perro', $luna->raza->especie->nombre);
        $this->assertSame('Ana Pérez', $luna->tutor->nombre_completo);
        $this->assertCount(3, $luna->consultas);
        $this->assertCount(1, $luna->titularidades);
    }

    public function test_el_estado_de_matricula_sale_de_la_base(): void
    {
        $validada = Veterinario::where('matricula', 'MP-4521')->firstOrFail();
        $pendiente = Veterinario::where('matricula', 'MP-9902')->firstOrFail();

        $this->assertTrue($validada->estaHabilitado());
        $this->assertSame(Veterinario::ESTADO_PENDIENTE, $pendiente->estadoMatricula());
        $this->assertFalse($pendiente->estaHabilitado());
    }

    public function test_la_mascota_recibe_un_codigo_aleatorio_con_el_formato_del_esquema(): void
    {
        $this->assertMatchesRegularExpression('/^HCVU-[0-9A-Z]{6}$/', Mascota::firstOrFail()->codigo);
    }

    public function test_el_registro_clinico_no_se_modifica_ni_se_borra(): void
    {
        $consulta = Consulta::firstOrFail();

        $this->assertThrows(fn () => $consulta->update(['motivo' => 'otro']), LogicException::class);
        $this->assertThrows(fn () => $consulta->delete(), LogicException::class);

        // Y si alguien saltea el modelo, lo frena el trigger de la base
        $this->assertThrows(
            fn () => DB::table('consultas')->where('id', $consulta->id)->update(['motivo' => 'otro']),
            QueryException::class,
        );
    }

    public function test_los_datos_maestros_no_se_borran(): void
    {
        $this->assertThrows(fn () => Mascota::firstOrFail()->delete(), LogicException::class);
    }

    public function test_detecta_si_otro_usuario_modifico_el_registro(): void
    {
        $mascota = Mascota::where('nombre', 'Luna')->firstOrFail();
        $version = $mascota->version;

        $mascota->actualizarConVersion(['senas_particulares' => 'Mancha blanca'], $version);
        $this->assertSame($version + 1, $mascota->version);

        // Otro usuario seguía editando la versión anterior
        $this->assertThrows(
            fn () => $mascota->actualizarConVersion(['nombre' => 'Lunita'], $version),
            ConflictoDeVersionException::class,
        );
    }
}
