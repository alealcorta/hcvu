<?php

namespace Tests\Feature\Base;

use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Toda ruta pide sesión (auth) o token (auth:sanctum), salvo las de la lista.
 * Si agregás una ruta pública a propósito, sumala acá y explicá por qué.
 */
class ProteccionDeRutasTest extends TestCase
{
    private const PUBLICAS = [
        'login', 'register', 'forgot-password', 'reset-password', 'reset-password/{token}',
        'two-factor-challenge',     // segundo paso del login
        'sanctum/csrf-cookie',      // cookie CSRF para el login desde JavaScript
        'up',                       // chequeo de salud del servidor
        'docs/asset/{asset}',       // archivos estáticos de Swagger
        'api/oauth2-callback',      // vuelta del login OAuth de Swagger
        'storage/{path}',           // archivos públicos (los adjuntos no van acá)
    ];

    public function test_todas_las_rutas_piden_sesion_salvo_las_publicas(): void
    {
        $sinProteccion = collect(app('router')->getRoutes()->getRoutes())
            ->reject(fn (Route $ruta) => in_array($ruta->uri(), self::PUBLICAS, true))
            ->reject(fn (Route $ruta) => Str::startsWith($ruta->uri(), '_debugbar'))
            ->reject(fn (Route $ruta) => collect($ruta->gatherMiddleware())
                ->contains(fn ($m) => is_string($m) && ($m === 'auth' || Str::startsWith($m, 'auth:'))))
            ->map(fn (Route $ruta) => implode('|', $ruta->methods()).' '.$ruta->uri())
            ->values()
            ->all();

        $this->assertSame([], $sinProteccion, 'Rutas sin auth: '.implode(', ', $sinProteccion));
    }

    public function test_la_documentacion_de_la_api_pide_sesion(): void
    {
        $this->get('/api/documentation')->assertRedirect('/login');
    }
}
