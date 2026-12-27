import './bootstrap';
import '../css/app.css';
import '../css/toast.css'; // Sistema de toast global
import './themeManager'; // Importar o sistema de temas
import './toast'; // Importar o sistema de toast

// Ionicons locais: os ícones são registrados ANTES de definir o custom element,
// para irem em memória em vez de requisições HTTP
import './icons';
import { defineCustomElement } from 'ionicons/components/ion-icon.js';

// O carregador sob demanda (ionicons/loader) quebra no build do Vite: nenhum ícone aparecia
defineCustomElement();

import { createApp, h, toRaw } from 'vue';
import { createInertiaApp, router, usePage } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { applyAccountTheme } from './utils/accountTheme';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// Exibe o flash `error` do backend em qualquer tela. Reloads parciais mantêm o
// mesmo objeto `flash`, por isso a comparação evita repetir o aviso.
let lastFlash = null;

function showFlashError(flash) {
    if (!flash || flash === lastFlash) return;
    lastFlash = flash;
    if (flash.error) window.showToast(flash.error, 'error');
}

router.on('success', (event) => {
    showFlashError(event.detail.page.props.flash);
    applyAccountTheme(event.detail.page.props.auth?.user);
});

// Gravação recusada (403, 419, 500...) chega como `errors.http_error` e dispara
// `error` em vez de `success`. Erros de validação comuns são ignorados aqui.
router.on('error', (event) => {
    const message = event.detail.errors.http_error;
    if (!message) return;
    // Marca o flash atual como exibido para um reload parcial não repetir o aviso.
    lastFlash = toRaw(usePage().props.flash);
    window.showToast(message, 'error');
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        applyAccountTheme(props.initialPage.props.auth?.user);

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);

        showFlashError(props.initialPage.props.flash);
    },
    progress: {
        color: 'var(--primary)',
    },
});
