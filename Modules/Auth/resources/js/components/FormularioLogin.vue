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
    <div>
        <h1 class="text-h4 font-weight-bold mb-2">Ingresar</h1>
        <p class="text-body-1 text-medium-emphasis mb-8">Te damos la bienvenida. Ingresá con tu correo y tu contraseña.</p>

        <v-alert v-if="estado" type="success" variant="tonal" class="mb-6" :text="estado"></v-alert>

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
                class="mb-2"
                :error-messages="error('email')"
            ></v-text-field>

            <v-text-field
                v-model="password"
                name="password"
                :type="verPassword ? 'text' : 'password'"
                label="Contraseña"
                prepend-inner-icon="mdi-lock-outline"
                :append-inner-icon="verPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                @click:append-inner="verPassword = !verPassword"
                autocomplete="current-password"
                required
                :error-messages="error('password')"
            ></v-text-field>

            <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-6">
                <v-checkbox v-model="recordar" label="Recordarme" density="compact" hide-details class="flex-grow-0"></v-checkbox>
                <a v-if="urlOlvide" :href="urlOlvide" class="text-body-2 text-primary font-weight-medium text-decoration-none">
                    ¿Olvidaste tu contraseña?
                </a>
            </div>

            <v-btn type="submit" color="primary" size="large" height="48" block :loading="enviando">Ingresar</v-btn>
        </form>

        <p v-if="urlRegistro" class="text-body-2 text-center text-medium-emphasis mt-8">
            ¿No tenés cuenta?
            <a :href="urlRegistro" class="text-primary font-weight-semibold text-decoration-none">Crear cuenta</a>
        </p>
    </div>
</template>
