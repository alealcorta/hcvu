<script setup>
import { ref } from 'vue';

// Se llega desde el enlace del mail (trae el token y el email).
// Fortify valida el token, cambia la contraseña y redirige al login con un mensaje.
const props = defineProps({
    action: { type: String, required: true },
    csrf: { type: String, required: true },
    token: { type: String, required: true },
    urlLogin: { type: String, required: true },
    emailAnterior: { type: String, default: '' },
    errores: { type: [Object, Array], default: () => ({}) },
});

const email = ref(props.emailAnterior);
const password = ref('');
const confirmacion = ref('');
const verPassword = ref(false);
const enviando = ref(false);

const error = (campo) => (Array.isArray(props.errores) ? [] : props.errores[campo] ?? []);
</script>

<template>
    <v-card class="pa-4" elevation="2">
        <v-card-item class="text-center">
            <v-icon icon="mdi-lock-reset" size="48" color="primary" class="mb-2"></v-icon>
            <v-card-title class="text-h5">Elegí una contraseña nueva</v-card-title>
        </v-card-item>

        <v-card-text>
            <form method="POST" :action="action" @submit="enviando = true">
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="token" :value="token">

                <v-text-field
                    v-model="email"
                    name="email"
                    type="email"
                    label="Correo electrónico"
                    prepend-inner-icon="mdi-email-outline"
                    autocomplete="username"
                    required
                    :error-messages="error('email')"
                ></v-text-field>

                <v-text-field
                    v-model="password"
                    name="password"
                    :type="verPassword ? 'text' : 'password'"
                    label="Contraseña nueva"
                    prepend-inner-icon="mdi-lock-outline"
                    :append-inner-icon="verPassword ? 'mdi-eye-off' : 'mdi-eye'"
                    @click:append-inner="verPassword = !verPassword"
                    autocomplete="new-password"
                    hint="Mínimo 8 caracteres"
                    autofocus
                    required
                    :error-messages="error('password')"
                ></v-text-field>

                <v-text-field
                    v-model="confirmacion"
                    name="password_confirmation"
                    :type="verPassword ? 'text' : 'password'"
                    label="Repetir contraseña nueva"
                    prepend-inner-icon="mdi-lock-check-outline"
                    autocomplete="new-password"
                    required
                    :error-messages="error('password_confirmation')"
                ></v-text-field>

                <v-btn type="submit" color="primary" size="large" block class="mt-4" :loading="enviando">
                    Guardar contraseña
                </v-btn>
            </form>
        </v-card-text>

        <v-card-actions class="justify-center">
            <v-btn :href="urlLogin" variant="text" color="primary" prepend-icon="mdi-arrow-left">
                Volver a ingresar
            </v-btn>
        </v-card-actions>
    </v-card>
</template>
