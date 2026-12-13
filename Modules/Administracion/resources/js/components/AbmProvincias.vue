<script setup>
// ABM de provincias: componente de ejemplo para copiar en otras pantallas de alta, edición y baja.
//
// Cómo funciona:
// - La vista Blade le pasa la lista inicial (prop "provincias") y la URL base de las rutas (prop "url").
// - Alta:    POST   {url}        → devuelve la provincia creada
// - Edición: PUT    {url}/{id}   → devuelve la provincia actualizada
// - Baja:    DELETE {url}/{id}   → 204, o 422 con "message" si no se puede borrar
// - Si Laravel rechaza la validación (422), los errores vienen en "errors" y se muestran bajo cada campo.
import { computed, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    url: { type: String, required: true },
    provincias: { type: Array, default: () => [] },
});

const items = ref([...props.provincias]);
const buscar = ref('');

const encabezados = [
    { title: 'Nombre', key: 'nombre' },
    { title: 'Acciones', key: 'acciones', sortable: false, align: 'end' },
];

// Diálogo de alta y edición
const dialogo = ref(false);
const editando = ref(null);         // la provincia que se edita, o null si es un alta
const nombre = ref('');
const errores = ref({});
const guardando = ref(false);
const titulo = computed(() => (editando.value ? 'Editar provincia' : 'Nueva provincia'));

// Diálogo de confirmación de borrado
const aBorrar = ref(null);
const borrando = ref(false);

// Aviso al pie de la pantalla
const aviso = ref({ visible: false, texto: '', color: 'success' });
const avisar = (texto, color = 'success') => (aviso.value = { visible: true, texto, color });

const ordenar = () => items.value.sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'));

function abrirAlta() {
    editando.value = null;
    nombre.value = '';
    errores.value = {};
    dialogo.value = true;
}

function abrirEdicion(provincia) {
    editando.value = provincia;
    nombre.value = provincia.nombre;
    errores.value = {};
    dialogo.value = true;
}

async function guardar() {
    guardando.value = true;
    errores.value = {};

    try {
        if (editando.value) {
            const { data } = await axios.put(`${props.url}/${editando.value.id}`, { nombre: nombre.value });
            Object.assign(editando.value, data);
            avisar('Provincia actualizada.');
        } else {
            const { data } = await axios.post(props.url, { nombre: nombre.value });
            items.value.push(data);
            avisar('Provincia creada.');
        }
        ordenar();
        dialogo.value = false;
    } catch (e) {
        if (e.response?.status === 422) {
            errores.value = e.response.data.errors ?? {};
        } else {
            avisar('No se pudo guardar. Probá de nuevo.', 'error');
        }
    } finally {
        guardando.value = false;
    }
}

async function borrar() {
    borrando.value = true;

    try {
        await axios.delete(`${props.url}/${aBorrar.value.id}`);
        items.value = items.value.filter((p) => p.id !== aBorrar.value.id);
        avisar('Provincia borrada.');
    } catch (e) {
        avisar(e.response?.data?.message ?? 'No se pudo borrar. Probá de nuevo.', 'error');
    } finally {
        borrando.value = false;
        aBorrar.value = null;
    }
}
</script>

<template>
    <div>
        <div class="d-flex flex-wrap align-center ga-4 mb-6">
            <div class="flex-grow-1">
                <h1 class="text-h5 font-weight-bold">Provincias</h1>
                <p class="text-body-2 text-medium-emphasis">Catálogo que se usa en tutores, veterinarios y clínicas.</p>
            </div>
            <v-btn color="primary" prepend-icon="mdi-plus" @click="abrirAlta">Nueva provincia</v-btn>
        </div>

        <v-card elevation="1">
            <v-card-text>
                <v-text-field
                    v-model="buscar"
                    label="Buscar"
                    prepend-inner-icon="mdi-magnify"
                    density="compact"
                    clearable
                    hide-details
                    class="mb-2"
                    style="max-width: 360px"
                ></v-text-field>
            </v-card-text>

            <v-data-table
                :headers="encabezados"
                :items="items"
                :search="buscar"
                :items-per-page="10"
                no-data-text="No hay provincias cargadas."
                hover
            >
                <template v-slot:item.acciones="{ item }">
                    <v-btn icon="mdi-pencil-outline" variant="text" size="small" :aria-label="`Editar ${item.nombre}`"
                           @click="abrirEdicion(item)"></v-btn>
                    <v-btn icon="mdi-delete-outline" variant="text" size="small" color="error" :aria-label="`Borrar ${item.nombre}`"
                           @click="aBorrar = item"></v-btn>
                </template>
            </v-data-table>
        </v-card>

        <!-- Alta y edición -->
        <v-dialog v-model="dialogo" max-width="480">
            <v-card :title="titulo">
                <form @submit.prevent="guardar">
                    <v-card-text>
                        <v-text-field
                            v-model="nombre"
                            label="Nombre"
                            maxlength="60"
                            counter
                            autofocus
                            :error-messages="errores.nombre ?? []"
                        ></v-text-field>
                    </v-card-text>
                    <v-card-actions class="px-6 pb-4">
                        <v-spacer></v-spacer>
                        <v-btn variant="text" @click="dialogo = false">Cancelar</v-btn>
                        <v-btn type="submit" color="primary" variant="flat" :loading="guardando">Guardar</v-btn>
                    </v-card-actions>
                </form>
            </v-card>
        </v-dialog>

        <!-- Confirmación de borrado -->
        <v-dialog :model-value="aBorrar !== null" max-width="420" @update:model-value="aBorrar = null">
            <v-card v-if="aBorrar" title="Borrar provincia">
                <v-card-text>¿Seguro que querés borrar <strong>{{ aBorrar.nombre }}</strong>?</v-card-text>
                <v-card-actions class="px-6 pb-4">
                    <v-spacer></v-spacer>
                    <v-btn variant="text" @click="aBorrar = null">Cancelar</v-btn>
                    <v-btn color="error" variant="flat" :loading="borrando" @click="borrar">Borrar</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-snackbar v-model="aviso.visible" :color="aviso.color" timeout="4000">{{ aviso.texto }}</v-snackbar>
    </div>
</template>
