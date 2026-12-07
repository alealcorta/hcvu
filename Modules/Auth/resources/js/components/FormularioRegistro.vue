<script setup>
import { ref } from 'vue';

// Formulario clásico (POST a Fortify, que crea el usuario con CreateNewUser).
// Si la validación falla, Laravel vuelve con "errores" y los datos anteriores.
const props = defineProps({
    action: { type: String, required: true },
    csrf: { type: String, required: true },
    urlLogin: { type: String, required: true },
    nombreAnterior: { type: String, default: '' },
    emailAnterior: { type: String, default: '' },
    errores: { type: [Object, Array], default: () => ({}) },
});

const nombre = ref(props.nombreAnterior);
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
            <v-icon icon="mdi-paw" size="48" color="primary" class="mb-2"></v-icon>
            <v-card-title class="text-h5">Crear cuenta</v-card-title>
            <v-card-subtitle>Historia Clínica Veterinaria Unificada</v-card-subtitle>
        </v-card-item>

        <v-card-text>
            <form method="POST" :action="action" @submit="enviando = true">
                <input type="hidden" name="_token" :value="csrf">

                <v-text-field
                    v-model="nombre"
                    name="name"
                    label="Nombre"
                    prepend-inner-icon="mdi-account-outline"
                    autocomplete="name"
                    autofocus
                    required
                    :error-messages="error('name')"
                ></v-text-field>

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
                    label="Contraseña"
                    prepend-inner-icon="mdi-lock-outline"
                    :append-inner-icon="verPassword ? 'mdi-eye-off' : 'mdi-eye'"
                    @click:append-inner="verPassword = !verPassword"
                    autocomplete="new-password"
                    hint="Mínimo 8 caracteres"
                    required
                    :error-messages="error('password')"
                ></v-text-field>

                <v-text-field
                    v-model="confirmacion"
                    name="password_confirmation"
                    :type="verPassword ? 'text' : 'password'"
                    label="Repetir contraseña"
                    prepend-inner-icon="mdi-lock-check-outline"
                    autocomplete="new-password"
                    required
                    :error-messages="error('password_confirmation')"
                ></v-text-field>

                <v-btn type="submit" color="primary" size="large" block class="mt-4" :loading="enviando">
                    Crear cuenta
                </v-btn>
            </form>
        </v-card-text>

        <v-card-actions class="justify-center">
            <span class="text-body-2">¿Ya tenés cuenta?</span>
            <v-btn :href="urlLogin" variant="text" color="primary">Ingresar</v-btn>
        </v-card-actions>
    </v-card>
</template>
