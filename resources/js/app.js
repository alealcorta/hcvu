import './bootstrap';
import { createApp } from 'vue';
import { createVuetify } from 'vuetify';
import * as components from 'vuetify/components';
import * as directives from 'vuetify/directives';
import { es } from 'vuetify/locale';
import 'vuetify/styles';
import '@mdi/font/css/materialdesignicons.css';

const app = createApp({});

// Registra los componentes .vue de todos los módulos
const componentes = import.meta.glob('../../Modules/*/resources/js/components/*.vue', { eager: true });
for (const [ruta, modulo] of Object.entries(componentes)) {
    const nombre = ruta.split('/').pop().replace('.vue', '');
    app.component(nombre, modulo.default);
}

app.use(createVuetify({ components, directives, locale: { locale: 'es', messages: { es } } }));
app.mount('#app');
