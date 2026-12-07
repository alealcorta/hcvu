@extends('layouts.app')

@section('title', 'Inicio')

@section('content')
    <v-card class="pa-2" elevation="1">
        <v-card-item>
            <template v-slot:prepend>
                <v-avatar color="primary" size="48">
                    <v-icon icon="mdi-paw"></v-icon>
                </v-avatar>
            </template>
            <v-card-title class="text-h5">Hola, <span v-pre>{{ $usuario->name }}</span></v-card-title>
            <v-card-subtitle>Historia Clínica Veterinaria Unificada</v-card-subtitle>
        </v-card-item>

        <v-card-text>
            <v-list density="compact" class="bg-transparent">
                <v-list-item prepend-icon="mdi-email-outline" title="{{ $usuario->email }}"></v-list-item>
                @if ($usuario->getRoleNames()->isNotEmpty())
                    <v-list-item prepend-icon="mdi-shield-account-outline"
                                 title="{{ $usuario->getRoleNames()->implode(', ') }}"></v-list-item>
                @endif
            </v-list>
        </v-card-text>
    </v-card>
@endsection
