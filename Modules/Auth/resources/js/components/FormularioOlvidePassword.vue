<script setup>
import { ref } from 'vue';

// Pide el email y Fortify envía el enlace para restablecer la contraseña.
// "estado" trae el mensaje de éxito; "errores", los de validación.
const props = defineProps({
    action: { type: String, required: true },
    csrf: { type: String, required: true },
    urlLogin: { type: String, required: true },
    emailAnterior: { type: String, default: '' },
    estado: { type: String, default: '' },
    errores: { type: [Object, Array], default: () => ({}) },
});

const email = ref(props.emailAnterior);
const enviando = ref(false);

const error = (campo) => (Array.isArray(props.errores) ? [] : props.errores[campo] ?? []);
</script>

<template>
    <div>
        <v-btn :href="urlLogin" variant="text" color="primary" prepend-icon="mdi-arrow-left" class="mb-6 px-0">Volver a ingresar</v-btn>

        <h1 class="text-h4 font-weight-bold mb-2">Recuperar contraseña</h1>
        <p class="text-body-1 text-medium-emphasis mb-8">
            Ingresá el correo de tu cuenta y te enviamos un enlace para elegir una contraseña nueva.
        </p>

        <v-alert v-if="estado" type="success" variant="tonal" class="mb-6" :text="estado"></v-alert>

        <form method="POST" :action="action" @submit="enviando = true">
            <input type="hidden" name="_token" :value="csrf">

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

            <v-btn type="submit" color="primary" size="large" height="48" block class="mt-2" :loading="enviando">Enviar enlace</v-btn>
        </form>
    </div>
</template>
