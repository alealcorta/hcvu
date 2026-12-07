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
    <div>
        <v-btn :href="urlLogin" variant="text" color="primary" prepend-icon="mdi-arrow-left" class="mb-6 px-0">Volver a ingresar</v-btn>

        <h1 class="text-h4 font-weight-bold mb-2">Elegí una contraseña nueva</h1>
        <p class="text-body-1 text-medium-emphasis mb-8">Después vas a poder ingresar con ella.</p>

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
                class="mb-2"
                :error-messages="error('email')"
            ></v-text-field>

            <v-text-field
                v-model="password"
                name="password"
                :type="verPassword ? 'text' : 'password'"
                label="Contraseña nueva"
                prepend-inner-icon="mdi-lock-outline"
                :append-inner-icon="verPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                @click:append-inner="verPassword = !verPassword"
                autocomplete="new-password"
                hint="Mínimo 8 caracteres"
                persistent-hint
                autofocus
                required
                class="mb-2"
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

            <v-btn type="submit" color="primary" size="large" height="48" block class="mt-4" :loading="enviando">Guardar contraseña</v-btn>
        </form>
    </div>
</template>
