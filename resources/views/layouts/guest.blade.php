<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    @include('layouts.partials.iconos')
    @include('layouts.partials.cargando-estilos')
    @vite('resources/js/app.js')
</head>
<body>
{{-- Layout para pantallas sin sesión (login, registro, recuperar contraseña): sin menú lateral --}}
<div id="app" v-cloak>
    <v-app>
        <v-main>
            <v-row no-gutters class="pantalla-invitado">
                {{-- Panel de marca (se oculta en pantallas chicas) --}}
                <v-col md="6" lg="7" class="panel-marca d-none d-md-flex flex-column justify-space-between pa-12">
                    <v-icon icon="mdi-paw" size="220" class="huella" style="top: -30px; right: -40px; transform: rotate(20deg);"></v-icon>
                    <v-icon icon="mdi-paw" size="140" class="huella" style="bottom: 60px; left: -30px; transform: rotate(-25deg);"></v-icon>

                    <div class="d-flex align-center ga-3">
                        <v-avatar color="white" size="44">
                            <v-icon icon="mdi-paw" color="primary"></v-icon>
                        </v-avatar>
                        <span class="text-h6 font-weight-bold">HCVU</span>
                    </div>

                    <div style="max-width: 520px;">
                        <h1 class="text-h3 font-weight-bold mb-4" style="line-height: 1.15;">
                            La historia clínica de tu mascota, en un solo lugar.
                        </h1>
                        <p class="text-body-1 mb-10" style="opacity: .85;">
                            Historia Clínica Veterinaria Unificada: cada veterinaria donde se atiende ve los mismos antecedentes.
                        </p>

                        @foreach ([
                            ['mdi-file-document-multiple-outline', 'Historia unificada', 'Consultas, tratamientos y estudios de todas las veterinarias.'],
                            ['mdi-needle', 'Vacunas y alertas al día', 'Próximas dosis, alergias y patologías crónicas a la vista.'],
                            ['mdi-shield-lock-outline', 'Acceso seguro y registrado', 'Cada consulta a la ficha queda registrada.'],
                        ] as [$icono, $titulo, $texto])
                            <div class="d-flex align-start ga-4 mb-5">
                                <v-avatar class="beneficio-icono" size="40" rounded="lg">
                                    <v-icon icon="{{ $icono }}" color="white"></v-icon>
                                </v-avatar>
                                <div>
                                    <div class="font-weight-semibold">{{ $titulo }}</div>
                                    <div class="text-body-2" style="opacity: .8;">{{ $texto }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="text-caption" style="opacity: .7;">Trabajo Final Integrador · UTN</div>
                </v-col>

                {{-- Formulario --}}
                <v-col cols="12" md="6" lg="5" class="d-flex align-center justify-center pa-6 pa-sm-10 bg-surface">
                    <div class="formulario-invitado">
                        {{-- Logo en pantallas chicas, donde no se ve el panel de marca --}}
                        <div class="d-flex d-md-none align-center ga-3 mb-8">
                            <v-avatar color="primary" size="40">
                                <v-icon icon="mdi-paw" color="white"></v-icon>
                            </v-avatar>
                            <span class="text-h6 font-weight-bold">HCVU</span>
                        </div>

                        @yield('content')
                    </div>
                </v-col>
            </v-row>
        </v-main>
    </v-app>
</div>
@include('layouts.partials.cargando')
</body>
</html>
