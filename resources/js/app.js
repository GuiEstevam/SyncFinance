import './bootstrap';
import '../css/app.css';
import '../css/toast.css'; // Sistema de toast global
import './themeManager'; // Importar o sistema de temas
import './toast'; // Importar o sistema de toast

// Importar Ionicons localmente
import { addIcons } from 'ionicons';
import * as allIcons from 'ionicons/icons';
import { defineCustomElements } from 'ionicons/loader';

// Registrar todos os ícones disponíveis ANTES de definir os custom elements
// Isso carrega os ícones em memória ao invés de fazer requisições HTTP
addIcons(allIcons);

// Definir custom elements do Ionicons após registrar os ícones
defineCustomElements(window);

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
