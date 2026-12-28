<script setup>
// Quién consultó la historia de la mascota (módulo 5). Lo usa el portal del tutor (módulo 10).
// Recibe la lista ya armada por Modules\Accesos\Services\ListarAccesos:
//   <listado-accesos :accesos='@json($accesos)'></listado-accesos>
defineProps({
    accesos: { type: Array, default: () => [] },
});

const encabezados = [
    { title: 'Fecha', key: 'fecha', sortable: false },
    { title: 'Veterinario', key: 'veterinario' },
    { title: 'Lugar', key: 'clinica' },
    { title: 'Qué hizo', key: 'accion', sortable: false },
];
</script>

<template>
    <v-card elevation="1">
        <v-card-item prepend-icon="mdi-shield-search">
            <v-card-title>Quién consultó la historia</v-card-title>
            <v-card-subtitle>Cada vez que un veterinario abre la historia o descarga un archivo, queda registrado.</v-card-subtitle>
        </v-card-item>

        <v-data-table
            :headers="encabezados"
            :items="accesos"
            :items-per-page="10"
            no-data-text="Ningún veterinario consultó la historia todavía."
        ></v-data-table>
    </v-card>
</template>
