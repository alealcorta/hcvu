<script setup>
// Alta de una consulta en la historia clínica de una mascota, o corrección de una consulta.
//
// - La vista Blade le pasa la mascota, las clínicas donde atiende el veterinario y la URL donde guardar (prop "url").
// - Corrección: viene "corrige" con la versión que se corrige ({ id, fecha, datos }). El formulario arranca
//   con sus datos y al guardar se carga una consulta nueva que la reemplaza; la anterior queda en la historia.
// - Guardar: POST {url} → 201 con la consulta creada y "historia_url", adonde se vuelve (ahí se ve el aviso).
//   El servidor la guarda en una transacción.
// - 422 con "errors": validación, se muestra bajo cada campo.
// - 422 con "message" y sin "errors": la base rechazó la carga (por ejemplo, el lugar de atención).
// Una consulta guardada no se edita: si hay un error se carga una corrección.
import { ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    url: { type: String, required: true },
    mascota: { type: Object, required: true },
    clinicas: { type: Array, default: () => [] },
    historiaUrl: { type: String, required: true },
    corrige: { type: Object, default: null },
});

// "2026-12-14T10:30" en la hora local, para el campo datetime-local
const ahoraLocal = () => {
    const d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 16);
};

// v-select toma null como "sin elegir": la atención particular usa su propio valor y viaja como null
const PARTICULAR = 'particular';
const lugares = [...props.clinicas.map((c) => ({ title: c.nombre, value: c.id })), { title: 'Atención particular', value: PARTICULAR }];

const vacio = () => ({
    fecha_atencion: ahoraLocal(),
    // Si atiende en una sola clínica, se propone esa
    clinica_id: props.clinicas.length === 1 ? props.clinicas[0].id : PARTICULAR,
    motivo: '',
    anamnesis: '',
    peso_kg: '',
    temperatura_c: '',
    frecuencia_cardiaca: '',
    frecuencia_respiratoria: '',
    examen_fisico: '',
    diagnostico: '',
    indicaciones: '',
});

// Al corregir: los datos de la versión anterior (los null se muestran como campos vacíos)
const inicial = () => {
    if (!props.corrige) return vacio();
    const datos = Object.fromEntries(Object.entries(props.corrige.datos).map(([k, v]) => [k, v ?? '']));
    // Si ya no atiende en esa clínica, se propone el lugar como en un alta
    if (!lugares.some((l) => l.value === datos.clinica_id)) datos.clinica_id = vacio().clinica_id;
    return datos;
};

const form = ref(inicial());
const errores = ref({});
const errorGeneral = ref('');
const guardando = ref(false);

const aviso = ref({ visible: false, texto: '', color: 'success' });
const avisar = (texto, color = 'success') => (aviso.value = { visible: true, texto, color });

// Los campos vacíos viajan como null para que Laravel los guarde como NULL
const datos = () => Object.fromEntries(
    Object.entries(form.value).map(([k, v]) => [k, v === '' || v === PARTICULAR ? null : v]),
);

async function guardar() {
    guardando.value = true;
    errores.value = {};
    errorGeneral.value = '';

    try {
        const { data } = await axios.post(props.url, datos());
        window.location.href = data.historia_url;   // el botón sigue cargando hasta que cambia la página
    } catch (e) {
        guardando.value = false;
        if (e.response?.status === 422 && e.response.data.errors) {
            errores.value = e.response.data.errors;
        } else if (e.response?.status === 422) {
            errorGeneral.value = e.response.data.message;
        } else if (e.response?.status === 403) {
            errorGeneral.value = props.corrige
                ? 'No podés corregir esta consulta: solo la corrige quien la cargó, y si no fue anulada ni corregida antes.'
                : 'No tenés permiso para cargar consultas en esta mascota.';
        } else {
            avisar('No se pudo guardar. Probá de nuevo.', 'error');
        }
    }
}

const error = (campo) => errores.value[campo] ?? [];
</script>

<template>
    <div>
        <v-btn :href="historiaUrl" variant="text" prepend-icon="mdi-arrow-left" class="mb-2 px-0">Volver a la historia</v-btn>

        <div class="mb-6">
            <h1 class="text-h5 font-weight-bold">{{ corrige ? `Corregir la consulta del ${corrige.fecha}` : 'Nueva consulta' }}</h1>
            <p class="text-body-2 text-medium-emphasis">
                {{ mascota.nombre }} · {{ mascota.codigo }} · {{ mascota.especie }}, {{ mascota.raza }}
                <template v-if="mascota.tutor"> · Tutor: {{ mascota.tutor }}</template>
            </p>
        </div>

        <v-alert v-if="corrige" type="warning" variant="tonal" class="mb-4">
            Se carga una versión nueva con todos los datos de la consulta. La versión anterior no se borra:
            queda en la historia como versión anterior.
        </v-alert>

        <v-alert v-if="mascota.fallecida" type="info" variant="tonal" class="mb-4">
            La mascota está registrada como fallecida: la fecha de atención no puede ser posterior al fallecimiento.
        </v-alert>

        <v-alert v-if="errorGeneral" type="error" variant="tonal" closable class="mb-4" @click:close="errorGeneral = ''">
            {{ errorGeneral }}
        </v-alert>

        <form @submit.prevent="guardar">
            <v-card elevation="1" class="mb-4" title="Atención">
                <v-card-text>
                    <v-row>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.fecha_atencion" type="datetime-local" label="Fecha y hora de atención"
                                          :max="ahoraLocal()" :error-messages="error('fecha_atencion')"></v-text-field>
                        </v-col>
                        <v-col cols="12" md="8">
                            <v-select v-model="form.clinica_id" :items="lugares" label="Lugar de atención"
                                      :error-messages="error('clinica_id')"></v-select>
                        </v-col>
                        <v-col cols="12">
                            <v-text-field v-model="form.motivo" label="Motivo de la consulta" maxlength="255" counter
                                          autofocus :error-messages="error('motivo')"></v-text-field>
                        </v-col>
                        <v-col cols="12">
                            <v-textarea v-model="form.anamnesis" label="Anamnesis" rows="3" auto-grow
                                        :error-messages="error('anamnesis')"></v-textarea>
                        </v-col>
                    </v-row>
                </v-card-text>
            </v-card>

            <v-card elevation="1" class="mb-4" title="Examen">
                <v-card-text>
                    <v-row>
                        <v-col cols="6" md="3">
                            <v-text-field v-model="form.peso_kg" type="number" step="0.01" min="0" label="Peso" suffix="kg"
                                          :error-messages="error('peso_kg')"></v-text-field>
                        </v-col>
                        <v-col cols="6" md="3">
                            <v-text-field v-model="form.temperatura_c" type="number" step="0.1" min="30" max="45"
                                          label="Temperatura" suffix="°C" :error-messages="error('temperatura_c')"></v-text-field>
                        </v-col>
                        <v-col cols="6" md="3">
                            <v-text-field v-model="form.frecuencia_cardiaca" type="number" step="1" min="1" max="400"
                                          label="Frecuencia cardíaca" suffix="lpm"
                                          :error-messages="error('frecuencia_cardiaca')"></v-text-field>
                        </v-col>
                        <v-col cols="6" md="3">
                            <v-text-field v-model="form.frecuencia_respiratoria" type="number" step="1" min="1" max="200"
                                          label="Frecuencia respiratoria" suffix="rpm"
                                          :error-messages="error('frecuencia_respiratoria')"></v-text-field>
                        </v-col>
                        <v-col cols="12">
                            <v-textarea v-model="form.examen_fisico" label="Examen físico" rows="3" auto-grow
                                        :error-messages="error('examen_fisico')"></v-textarea>
                        </v-col>
                    </v-row>
                </v-card-text>
            </v-card>

            <v-card elevation="1" class="mb-4" title="Diagnóstico e indicaciones">
                <v-card-text>
                    <v-textarea v-model="form.diagnostico" label="Diagnóstico" rows="2" auto-grow
                                :error-messages="error('diagnostico')"></v-textarea>
                    <v-textarea v-model="form.indicaciones" label="Indicaciones" rows="2" auto-grow
                                :error-messages="error('indicaciones')"></v-textarea>
                </v-card-text>
            </v-card>

            <div class="d-flex align-center ga-4">
                <p class="text-body-2 text-medium-emphasis flex-grow-1">
                    Una vez guardada, la consulta no se edita: si hay un error se carga una corrección
                    (hasta 7 días después de la atención) o se anula.
                </p>
                <v-btn type="submit" color="primary" variant="flat" size="large" prepend-icon="mdi-content-save-outline"
                       :loading="guardando">{{ corrige ? 'Guardar corrección' : 'Guardar consulta' }}</v-btn>
            </div>
        </form>

        <v-snackbar v-model="aviso.visible" :color="aviso.color" timeout="4000">{{ aviso.texto }}</v-snackbar>
    </div>
</template>
