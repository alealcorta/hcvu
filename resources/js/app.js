import './bootstrap';
import { createApp } from 'vue';
import { createVuetify } from 'vuetify';
import * as components from 'vuetify/components';
import * as directives from 'vuetify/directives';
import { es } from 'vuetify/locale';
import 'vuetify/styles';
import '@mdi/font/css/materialdesignicons.css';
import '@fontsource-variable/inter';
import '../css/app.css';

const app = createApp({});

// Registra los componentes .vue de todos los módulos
const componentes = import.meta.glob('../../Modules/*/resources/js/components/*.vue', { eager: true });
for (const [ruta, modulo] of Object.entries(componentes)) {
    const nombre = ruta.split('/').pop().replace('.vue', '');
    app.component(nombre, modulo.default);
}

app.use(createVuetify({
    components,
    directives,
    locale: { locale: 'es', messages: { es } },

    // Tema del sistema. Siempre claro: sin esto Vuetify copia el modo oscuro de Windows/macOS.
    theme: {
        defaultTheme: 'hcvu',
        themes: {
            hcvu: {
                dark: false,
                colors: {
                    primary: '#0F766E',     // verde azulado (color principal)
                    secondary: '#134E4A',
                    accent: '#F59E0B',
                    background: '#F4F7F6',
                    surface: '#FFFFFF',
                    error: '#DC2626',
                    warning: '#D97706',
                    info: '#0284C7',
                    success: '#16A34A',
                },
            },
        },
    },

    // Valores por defecto para que todos los formularios del sistema se vean iguales
    defaults: {
        VTextField: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VTextarea: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VSelect: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VAutocomplete: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VCheckbox: { color: 'primary' },
        VBtn: { rounded: 'lg', class: 'text-none font-weight-semibold' },
        VCard: { rounded: 'xl' },
        VAlert: { rounded: 'lg' },
    },
}));
app.mount('#app');
