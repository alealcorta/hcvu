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
    <div>
        <h1 class="text-h4 font-weight-bold mb-2">Crear cuenta</h1>
        <p class="text-body-1 text-medium-emphasis mb-8">Registrate para ver la historia clínica de tus mascotas.</p>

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
                class="mb-2"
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
                autocomplete="new-password"
                hint="Mínimo 8 caracteres"
                persistent-hint
                required
                class="mb-2"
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

            <v-btn type="submit" color="primary" size="large" height="48" block class="mt-4" :loading="enviando">Crear cuenta</v-btn>
        </form>

        <p class="text-body-2 text-center text-medium-emphasis mt-8">
            ¿Ya tenés cuenta?
            <a :href="urlLogin" class="text-primary font-weight-semibold text-decoration-none">Ingresar</a>
        </p>
    </div>
</template>
