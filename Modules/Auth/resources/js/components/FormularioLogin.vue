<script setup>
import { ref } from 'vue';

// Formulario clásico (POST a Fortify): Laravel valida y, si hay errores,
// vuelve a esta vista con los mensajes en "errores" y el email anterior.
const props = defineProps({
    action: { type: String, required: true },
    csrf: { type: String, required: true },
    urlRegistro: { type: String, default: '' },
    urlOlvide: { type: String, default: '' },
    emailAnterior: { type: String, default: '' },
    estado: { type: String, default: '' },
    errores: { type: [Object, Array], default: () => ({}) },
});

const email = ref(props.emailAnterior);
const password = ref('');
const recordar = ref(false);
const verPassword = ref(false);
const enviando = ref(false);

const error = (campo) => (Array.isArray(props.errores) ? [] : props.errores[campo] ?? []);
</script>

<template>
    <v-card class="pa-4" elevation="2">
        <v-card-item class="text-center">
            <v-icon icon="mdi-paw" size="48" color="primary" class="mb-2"></v-icon>
            <v-card-title class="text-h5">Ingresar a HCVU</v-card-title>
            <v-card-subtitle>Historia Clínica Veterinaria Unificada</v-card-subtitle>
        </v-card-item>

        <v-card-text>
            <v-alert v-if="estado" type="success" variant="tonal" class="mb-4" :text="estado"></v-alert>

            <form method="POST" :action="action" @submit="enviando = true">
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="remember" :value="recordar ? 'on' : ''">

                <v-text-field
                    v-model="email"
                    name="email"
                    type="email"
                    label="Correo electrónico"
                    prepend-inner-icon="mdi-email-outline"
                    autocomplete="username"
                    autofocus
                    required
                    :error-messages="error('email')"
                ></v-text-field>

                <v-text-field
                    v-model="password"
                    name="password"
                    :type="verPassword ? 'text' : 'password'"
                    label="Contraseña"
                    prepend-inner-icon="mdi-lock-outline"
                    :append-inner-icon="verPassword ? 'mdi-eye-off' : 'mdi-eye'"
                    @click:append-inner="verPassword = !verPassword"
                    autocomplete="current-password"
                    required
                    :error-messages="error('password')"
                ></v-text-field>

                <div class="d-flex align-center justify-space-between flex-wrap">
                    <v-checkbox v-model="recordar" label="Mantener la sesión iniciada" density="compact" hide-details></v-checkbox>
                    <a v-if="urlOlvide" :href="urlOlvide" class="text-body-2 text-primary">¿Olvidaste tu contraseña?</a>
                </div>

                <v-btn type="submit" color="primary" size="large" block class="mt-4" :loading="enviando">
                    Ingresar
                </v-btn>
            </form>
        </v-card-text>

        <v-card-actions v-if="urlRegistro" class="justify-center">
            <span class="text-body-2">¿No tenés cuenta?</span>
            <v-btn :href="urlRegistro" variant="text" color="primary">Crear cuenta</v-btn>
        </v-card-actions>
    </v-card>
</template>
