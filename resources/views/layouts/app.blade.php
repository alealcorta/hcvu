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
<div id="app" v-cloak>
    <v-app>
        <v-navigation-drawer permanent>
            @include('layouts.menu')
        </v-navigation-drawer>

        <v-app-bar color="primary">
            <v-app-bar-title>
                <v-icon icon="mdi-paw" class="mr-2"></v-icon>HCVU
            </v-app-bar-title>

            @auth
                <span class="text-body-2 mr-2 d-none d-sm-inline">
                    <v-icon icon="mdi-account-circle" class="mr-1"></v-icon><span v-pre>{{ auth()->user()->name }}</span>
                </span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <v-btn type="submit" variant="text" prepend-icon="mdi-logout">Cerrar sesión</v-btn>
                </form>
            @endauth
        </v-app-bar>

        <v-main>
            <v-container>
                @yield('content')
            </v-container>
        </v-main>
    </v-app>
</div>
@include('layouts.partials.cargando')
</body>
</html>
