<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IconoTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_pantallas_sin_sesion_usan_el_icono_del_sistema(): void
    {
        $this->get('/login')->assertSee('href="'.asset('favicon.svg').'"', false);
    }

    public function test_las_pantallas_con_sesion_usan_el_icono_del_sistema(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertSee('href="'.asset('favicon.svg').'"', false);
    }

    public function test_los_archivos_del_icono_existen(): void
    {
        foreach (['favicon.svg', 'favicon.ico', 'apple-touch-icon.png'] as $archivo) {
            $this->assertFileExists(public_path($archivo));
            $this->assertGreaterThan(0, filesize(public_path($archivo)), "$archivo está vacío");
        }
    }
}
