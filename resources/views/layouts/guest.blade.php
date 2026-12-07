<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    @vite('resources/js/app.js')
</head>
<body>
{{-- Layout para pantallas sin sesión (login, registro): sin menú lateral --}}
<div id="app">
    <v-app>
        <v-main class="bg-grey-lighten-4">
            <v-container class="fill-height">
                <v-row justify="center">
                    <v-col cols="12" sm="8" md="6" lg="4">
                        @yield('content')
                    </v-col>
                </v-row>
            </v-container>
        </v-main>
    </v-app>
</div>
</body>
</html>
