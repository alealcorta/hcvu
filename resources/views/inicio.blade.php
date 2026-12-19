@extends('layouts.app')

@section('title', 'Inicio')

@section('content')
    @if ($usuario->hasRole(\App\Enums\Rol::Veterinario->value) && ! $usuario->esVeterinarioHabilitado())
        @php
            $motivo = match ($usuario->veterinario?->estadoMatricula()) {
                'suspendido' => 'Tu matrícula está suspendida.',
                'revocado' => 'Tu matrícula fue revocada.',
                'validado' => 'Tu perfil de veterinario está dado de baja.',
                default => 'Tu matrícula está pendiente de validación.',
            };
        @endphp
        <v-alert type="warning" variant="tonal" class="mb-4" title="Todavía no podés operar como veterinario">
            {{ $motivo }} Hasta que el administrador te habilite no vas a poder buscar pacientes ni cargar la historia clínica.
        </v-alert>
    @endif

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
