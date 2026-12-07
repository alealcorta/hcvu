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
    <v-card class="pa-4" elevation="2">
        <v-card-item class="text-center">
            <v-icon icon="mdi-lock-reset" size="48" color="primary" class="mb-2"></v-icon>
            <v-card-title class="text-h5">Recuperar contraseña</v-card-title>
        </v-card-item>

        <v-card-text>
            <v-alert v-if="estado" type="success" variant="tonal" class="mb-4" :text="estado"></v-alert>

            <p v-else class="text-body-2 mb-4">
                Ingresá el correo de tu cuenta y te enviamos un enlace para elegir una contraseña nueva.
            </p>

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

                <v-btn type="submit" color="primary" size="large" block class="mt-2" :loading="enviando">
                    Enviar enlace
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
