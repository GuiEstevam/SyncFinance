import axios from 'axios';
import { usePage } from '@inertiajs/vue3';
import themeManager from '@/themeManager.js';

// Preferência da conta: "modo-esquema" (ex.: "dark-azul"). Valores antigos podem ter só o modo
// ("dark"); os demais ("feminine", padrão da coluna) significam que a pessoa ainda não escolheu.
const PREFERENCE = /^(light|dark)(?:-(marca|rosa|azul))?$/;

let appliedUserId = null;

/** Aplica o tema da conta quando a pessoa entra. Nas demais visitas, vale o que está na tela. */
export function applyAccountTheme(user) {
    const userId = user?.id ?? null;
    if (userId === appliedUserId) return;
    appliedUserId = userId;

    const [, theme, colorScheme] = String(user?.theme_preference ?? '').match(PREFERENCE) ?? [];
    if (theme) themeManager.setTheme(theme);
    if (colorScheme) themeManager.setColorScheme(colorScheme);
}

const isSame = (a, b) => a.theme === b.theme && a.colorScheme === b.colorScheme;

let saved = null;
let saving = null;

// Um envio por vez: escolhas feitas durante um envio vão no seguinte, sempre a mais recente.
async function save() {
    try {
        while (!isSame(themeManager.getCurrentTheme(), saved)) {
            const wanted = themeManager.getCurrentTheme();
            await axios.patch(route('settings.update-theme'), {
                theme: wanted.theme,
                color_scheme: wanted.colorScheme,
            });
            saved = wanted;
        }
        return true;
    } catch (error) {
        // Não gravou: a tela volta ao último tema salvo
        themeManager.setTheme(saved.theme);
        themeManager.setColorScheme(saved.colorScheme);
        window.showToast(
            error.response?.status === 429
                ? 'Muitas tentativas. Aguarde um momento e tente novamente.'
                : 'Não foi possível salvar o tema. Tente novamente.',
            'error',
        );
        return false;
    } finally {
        saving = null;
    }
}

/**
 * Troca o tema na hora e grava na conta de quem está logado.
 * @param {{theme?: string, colorScheme?: string}} change
 * @returns {Promise<boolean>} false se não foi possível gravar
 */
export function changeAccountTheme({ theme, colorScheme }) {
    if (!saving) saved = themeManager.getCurrentTheme();

    if (theme) themeManager.setTheme(theme);
    if (colorScheme) themeManager.setColorScheme(colorScheme);

    if (!usePage().props.auth?.user) return Promise.resolve(true);

    saving ??= save();
    return saving;
}
