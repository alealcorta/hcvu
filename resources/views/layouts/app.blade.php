<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    @vite('resources/js/app.js')
</head>
<body>
<div id="app">
    <v-app>
        <v-navigation-drawer permanent>
            @include('layouts.menu')
        </v-navigation-drawer>
        <v-app-bar title="HCVU"></v-app-bar>
        <v-main>
            <v-container>
                @yield('content')
            </v-container>
        </v-main>
    </v-app>
</div>
</body>
</html>
