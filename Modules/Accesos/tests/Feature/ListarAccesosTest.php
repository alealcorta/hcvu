<?php

namespace Modules\Accesos\Tests\Feature;

use App\Models\AccesoHistoria;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Accesos\Services\ListarAccesos;
use Tests\TestCase;

/**
 * Datos de prueba: Luna tiene dos accesos cargados (Laura hace 3 meses en San Martín
 * y Diego hace 2 semanas en Clínica del Parque). Michi no tiene ninguno.
 */
class ListarAccesosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function listar(string $mascota): array
    {
        return app(ListarAccesos::class)(Mascota::firstWhere('nombre', $mascota))->all();
    }

    public function test_lista_los_accesos_del_mas_reciente_al_mas_viejo(): void
    {
        $accesos = $this->listar('Luna');

        $this->assertSame(['Diego Fernández', 'Laura Gómez'], array_column($accesos, 'veterinario'));
        $this->assertSame(['Clínica del Parque', 'Veterinaria San Martín'], array_column($accesos, 'clinica'));
        $this->assertSame('Consultó la historia', $accesos[0]['accion']);
        $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}$/', $accesos[0]['fecha']);
    }

    public function test_un_acceso_sin_clinica_dice_sin_clinica_indicada(): void
    {
        // Abrir la historia sin haber elegido lugar de atención (hasta que exista el módulo 4)
        $this->actingAs(User::firstWhere('email', 'veterinaria@hcvu.test'))
            ->get('/mascotas/'.Mascota::firstWhere('nombre', 'Luna')->id.'/historia')->assertOk();

        $this->assertSame(ListarAccesos::SIN_CLINICA, $this->listar('Luna')[0]['clinica']);
    }

    public function test_no_incluye_la_ip(): void
    {
        foreach ($this->listar('Luna') as $acceso) {
            $this->assertSame(['id', 'fecha', 'veterinario', 'clinica', 'accion'], array_keys($acceso));
        }
    }

    public function test_solo_trae_los_accesos_de_esa_mascota(): void
    {
        $this->assertSame([], $this->listar('Michi'));
        $this->assertSame(2, AccesoHistoria::where('mascota_id', Mascota::firstWhere('nombre', 'Luna')->id)->count());
    }
}
