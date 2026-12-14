<script setup>
// Historia clínica de una mascota en una línea de tiempo (v-timeline + v-card).
//
// Recibe los datos ya armados por el servidor (Modules/HistoriaClinica/app/Services/ArmarHistoria.php).
// Sirve también para el portal del tutor: ahí las entradas vienen sin acciones.
// - "entradas": una por consulta, de la más reciente a la más vieja. Si fue corregida, muestra la
//   última versión y las anteriores se ven aparte. Las anuladas se muestran solo si se pide.
// - "urlNuevaConsulta": si viene, aparece el botón para cargar una consulta.
// - "acciones" de cada entrada: URL para corregir (página del formulario) y para anular
//   (POST { motivo, clinica_id } → 201 con "historia_url"; 422 con "errors" o "message"). null = no puede.
// - "lugares": clínicas desde donde el veterinario puede anular (o particular).
import { computed, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    mascota: { type: Object, required: true },
    entradas: { type: Array, default: () => [] },
    urlNuevaConsulta: { type: String, default: null },
    lugares: { type: Array, default: () => [] },
    aviso: { type: String, default: null },
});

const verAnuladas = ref(false);
const cantidadAnuladas = computed(() => props.entradas.filter((e) => e.anulada).length);
const visibles = computed(() => props.entradas.filter((e) => verAnuladas.value || !e.anulada));

// Versiones anteriores abiertas, por id de la entrada
const abiertas = ref({});

const avisoVisible = ref(Boolean(props.aviso));

// Anulación
const PARTICULAR = 'particular';   // v-select toma null como "sin elegir"
const opcionesLugar = [...props.lugares.map((c) => ({ title: c.nombre, value: c.id })), { title: 'Atención particular', value: PARTICULAR }];
const aAnular = ref(null);         // la entrada que se anula
const anulacion = ref({ motivo: '', clinica_id: PARTICULAR });
const erroresAnulacion = ref({});
const errorAnulacion = ref('');
const anulando = ref(false);

function abrirAnulacion(entrada) {
    aAnular.value = entrada;
    anulacion.value = { motivo: '', clinica_id: props.lugares.length === 1 ? props.lugares[0].id : PARTICULAR };
    erroresAnulacion.value = {};
    errorAnulacion.value = '';
}

async function anular() {
    anulando.value = true;
    erroresAnulacion.value = {};
    errorAnulacion.value = '';

    try {
        const { data } = await axios.post(aAnular.value.acciones.anular, {
            motivo: anulacion.value.motivo,
            clinica_id: anulacion.value.clinica_id === PARTICULAR ? null : anulacion.value.clinica_id,
        });
        window.location.href = data.historia_url;   // recarga la historia con el aviso
    } catch (e) {
        anulando.value = false;
        if (e.response?.status === 422 && e.response.data.errors) {
            erroresAnulacion.value = e.response.data.errors;
        } else {
            errorAnulacion.value = e.response?.data?.message ?? 'No se pudo anular. Probá de nuevo.';
        }
    }
}

const ESTADO_VACUNA = {
    corregida: { texto: 'Corregida', color: 'warning' },
    anulada: { texto: 'Anulada', color: 'error' },
};

// Secciones de texto de una consulta, en el orden en que se leen
const secciones = (c) => [
    ['Anamnesis', c.anamnesis],
    ['Examen físico', c.examen_fisico],
    ['Diagnóstico', c.diagnostico],
    ['Indicaciones', c.indicaciones],
].filter(([, texto]) => texto);

const color = (e) => (e.anulada ? 'grey' : e.corregida ? 'warning' : 'primary');
const icono = (e) => (e.anulada ? 'mdi-cancel' : e.corregida ? 'mdi-pencil' : 'mdi-stethoscope');
</script>

<template>
    <div>
        <div class="d-flex flex-wrap align-center ga-4 mb-6">
            <div class="flex-grow-1">
                <h1 class="text-h5 font-weight-bold">Historia clínica de {{ mascota.nombre }}</h1>
                <p class="text-body-2 text-medium-emphasis">
                    {{ mascota.codigo }} · {{ mascota.especie }}, {{ mascota.raza }}
                    <template v-if="mascota.tutor"> · Tutor: {{ mascota.tutor }}</template>
                </p>
            </div>
            <v-chip v-if="mascota.fallecida" color="grey-darken-1" variant="tonal" prepend-icon="mdi-flower-outline">Fallecida</v-chip>
            <v-chip v-if="mascota.dada_de_baja" color="error" variant="tonal">Dada de baja</v-chip>
            <v-btn v-if="urlNuevaConsulta" :href="urlNuevaConsulta" color="primary" prepend-icon="mdi-plus">Nueva consulta</v-btn>
        </div>

        <div v-if="cantidadAnuladas" class="d-flex justify-end mb-2">
            <v-switch v-model="verAnuladas" color="primary" density="compact" hide-details
                      :label="`Mostrar consultas anuladas (${cantidadAnuladas})`"></v-switch>
        </div>

        <v-card v-if="!visibles.length" elevation="1">
            <v-card-text class="text-center py-10 text-medium-emphasis">
                <v-icon icon="mdi-clipboard-text-outline" size="48" class="mb-2"></v-icon>
                <p>Todavía no hay consultas en la historia de {{ mascota.nombre }}.</p>
            </v-card-text>
        </v-card>

        <v-timeline v-else side="end" align="start" density="compact" truncate-line="both">
            <v-timeline-item v-for="e in visibles" :key="e.id" :dot-color="color(e)" :icon="icono(e)" size="small" fill-dot>
                <v-card elevation="1" class="w-100" :class="{ 'opacity-60': e.anulada }">
                    <v-card-item>
                        <template v-slot:prepend>
                            <div class="text-caption text-medium-emphasis mr-2" style="min-width: 7.5rem">
                                <div class="text-body-2 font-weight-semibold text-high-emphasis">{{ e.fecha }}</div>
                            </div>
                        </template>
                        <v-card-title class="text-wrap" :class="{ 'text-decoration-line-through': e.anulada }">{{ e.motivo }}</v-card-title>
                        <v-card-subtitle class="text-wrap">
                            {{ e.veterinario }} · {{ e.lugar }}
                        </v-card-subtitle>
                        <template v-slot:append>
                            <v-chip v-if="e.anulada" color="error" size="small" variant="tonal">Anulada</v-chip>
                            <v-chip v-else-if="e.corregida" color="warning" size="small" variant="tonal">Corregida</v-chip>
                        </template>
                    </v-card-item>

                    <v-card-text>
                        <v-alert v-if="e.anulada" type="error" variant="tonal" density="compact" class="mb-3">
                            Anulada el {{ e.anulada.fecha }} por {{ e.anulada.por }}: {{ e.anulada.motivo }}
                        </v-alert>

                        <div v-if="e.signos.length" class="d-flex flex-wrap ga-2 mb-3">
                            <v-chip v-for="s in e.signos" :key="s.etiqueta" size="small" variant="outlined">
                                <span class="text-medium-emphasis mr-1">{{ s.etiqueta }}</span> {{ s.valor }}
                            </v-chip>
                        </div>

                        <div v-for="[titulo, texto] in secciones(e)" :key="titulo" class="mb-2">
                            <div class="text-overline text-medium-emphasis" style="line-height: 1.6">{{ titulo }}</div>
                            <div class="text-body-2" style="white-space: pre-line">{{ texto }}</div>
                        </div>

                        <template v-if="e.alertas.length">
                            <div class="text-overline text-medium-emphasis" style="line-height: 1.6">Alertas</div>
                            <v-list density="compact" class="py-0 mb-2">
                                <v-list-item v-for="a in e.alertas" :key="a.id" class="px-0"
                                             :prepend-icon="a.resuelta ? 'mdi-check-circle-outline' : 'mdi-alert-outline'"
                                             :base-color="a.resuelta ? undefined : 'warning'"
                                             :title="`${a.tipo}: ${a.descripcion}`"
                                             :subtitle="a.resuelta ? `Resuelta: ${a.resuelta}` : undefined"></v-list-item>
                            </v-list>
                        </template>

                        <template v-if="e.tratamientos.length">
                            <div class="text-overline text-medium-emphasis" style="line-height: 1.6">Tratamientos</div>
                            <v-list density="compact" class="py-0 mb-2">
                                <v-list-item v-for="t in e.tratamientos" :key="t.id" class="px-0" prepend-icon="mdi-pill"
                                             :title="t.medicamento"
                                             :subtitle="[t.detalle, t.periodo, t.suspendido ? `Suspendido: ${t.suspendido}` : null].filter(Boolean).join(' · ')"></v-list-item>
                            </v-list>
                        </template>

                        <template v-if="e.vacunaciones.length">
                            <div class="text-overline text-medium-emphasis" style="line-height: 1.6">Vacunas</div>
                            <v-list density="compact" class="py-0 mb-2">
                                <v-list-item v-for="v in e.vacunaciones" :key="v.id" class="px-0" prepend-icon="mdi-needle"
                                             :title="v.vacuna"
                                             :subtitle="[
                                                 `${v.transcripta ? 'Transcripta, aplicada' : 'Aplicada'} el ${v.fecha_aplicacion}`,
                                                 v.lote ? `Lote ${v.lote}` : null,
                                                 v.proxima_dosis ? `Próxima dosis: ${v.proxima_dosis}` : null,
                                             ].filter(Boolean).join(' · ')">
                                    <template v-if="ESTADO_VACUNA[v.estado]" v-slot:append>
                                        <v-chip :color="ESTADO_VACUNA[v.estado].color" size="x-small" variant="tonal">
                                            {{ ESTADO_VACUNA[v.estado].texto }}
                                        </v-chip>
                                    </template>
                                </v-list-item>
                            </v-list>
                        </template>

                        <template v-if="e.adjuntos.length">
                            <div class="text-overline text-medium-emphasis" style="line-height: 1.6">Adjuntos</div>
                            <v-list density="compact" class="py-0 mb-2">
                                <v-list-item v-for="a in e.adjuntos" :key="a.id" class="px-0" prepend-icon="mdi-paperclip"
                                             :title="a.nombre" :subtitle="a.anulado ? 'Anulado' : a.descripcion"
                                             :class="{ 'text-decoration-line-through': a.anulado }"></v-list-item>
                            </v-list>
                        </template>

                        <template v-if="e.versiones_anteriores.length">
                            <v-btn variant="text" size="small" class="px-0"
                                   :prepend-icon="abiertas[e.id] ? 'mdi-chevron-up' : 'mdi-history'"
                                   @click="abiertas[e.id] = !abiertas[e.id]">
                                {{ abiertas[e.id] ? 'Ocultar' : 'Ver' }} versiones anteriores ({{ e.versiones_anteriores.length }})
                            </v-btn>
                            <v-expand-transition>
                                <div v-if="abiertas[e.id]">
                                    <v-sheet v-for="v in e.versiones_anteriores" :key="v.id" border rounded="lg" class="pa-3 mt-2">
                                        <div class="text-caption text-medium-emphasis mb-1">
                                            Versión cargada el {{ v.cargada }} · atención del {{ v.fecha }} · {{ v.lugar }}
                                        </div>
                                        <div class="text-body-2 font-weight-semibold mb-1">{{ v.motivo }}</div>
                                        <div v-if="v.signos.length" class="text-body-2 mb-1">
                                            {{ v.signos.map((s) => `${s.etiqueta} ${s.valor}`).join(' · ') }}
                                        </div>
                                        <div v-for="[titulo, texto] in secciones(v)" :key="titulo" class="text-body-2">
                                            <span class="text-medium-emphasis">{{ titulo }}:</span>
                                            <span style="white-space: pre-line">{{ texto }}</span>
                                        </div>
                                    </v-sheet>
                                </div>
                            </v-expand-transition>
                        </template>

                        <div class="text-caption text-medium-emphasis mt-2">Cargada el {{ e.cargada }}</div>
                    </v-card-text>

                    <v-card-actions v-if="e.acciones?.corregir || e.acciones?.anular" class="px-4 pt-0">
                        <v-spacer></v-spacer>
                        <v-btn v-if="e.acciones.corregir" :href="e.acciones.corregir" variant="text" size="small"
                               prepend-icon="mdi-pencil-outline">Corregir</v-btn>
                        <v-btn v-if="e.acciones.anular" variant="text" size="small" color="error"
                               prepend-icon="mdi-cancel" @click="abrirAnulacion(e)">Anular</v-btn>
                    </v-card-actions>
                </v-card>
            </v-timeline-item>
        </v-timeline>

        <!-- Anulación -->
        <v-dialog :model-value="aAnular !== null" max-width="520" @update:model-value="aAnular = null">
            <v-card v-if="aAnular" title="Anular consulta">
                <form @submit.prevent="anular">
                    <v-card-text>
                        <p class="text-body-2 mb-4">
                            Vas a anular la consulta del <strong>{{ aAnular.fecha }}</strong> ({{ aAnular.motivo }}).
                            No se borra: queda en la historia marcada como anulada, con el motivo.
                            <template v-if="aAnular.corregida"> Se anula con todas sus versiones.</template>
                            Una consulta anulada no se puede corregir.
                        </p>
                        <v-alert v-if="errorAnulacion" type="error" variant="tonal" density="compact" class="mb-4">
                            {{ errorAnulacion }}
                        </v-alert>
                        <v-text-field v-model="anulacion.motivo" label="Motivo de la anulación" maxlength="255" counter autofocus
                                      :error-messages="erroresAnulacion.motivo ?? []"></v-text-field>
                        <v-select v-model="anulacion.clinica_id" :items="opcionesLugar" label="Lugar desde donde anulás"
                                  :error-messages="erroresAnulacion.clinica_id ?? []"></v-select>
                    </v-card-text>
                    <v-card-actions class="px-6 pb-4">
                        <v-spacer></v-spacer>
                        <v-btn variant="text" @click="aAnular = null">Cancelar</v-btn>
                        <v-btn type="submit" color="error" variant="flat" :loading="anulando">Anular consulta</v-btn>
                    </v-card-actions>
                </form>
            </v-card>
        </v-dialog>

        <v-snackbar v-model="avisoVisible" color="success" timeout="4000">{{ aviso }}</v-snackbar>
    </div>
</template>
