<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    user: Object,
});

const form = useForm({
    theme: props.user.theme_preference || 'light',
});

const currentTheme = ref(form.theme);
const currentColorScheme = ref(window.themeManager?.getCurrentTheme()?.colorScheme || 'marca');

// O ThemeSelector do navbar também troca o tema: os botões acompanham
const syncTheme = (event) => {
    currentTheme.value = event.detail.theme;
    currentColorScheme.value = event.detail.colorScheme;
};

onUnmounted(() => window.removeEventListener('themeChanged', syncTheme));

onMounted(() => {
    window.addEventListener('themeChanged', syncTheme);
    if (window.themeManager) {
        const theme = window.themeManager.getCurrentTheme();
        currentTheme.value = theme.theme;
        currentColorScheme.value = theme.colorScheme;
    }
});

const themes = [
    { value: 'light', label: 'Claro', icon: 'sunny-outline' },
    { value: 'dark', label: 'Escuro', icon: 'moon-outline' },
];

const colorSchemes = [
    { value: 'marca', label: 'Ameixa', icon: 'contrast-outline' },
    { value: 'rosa', label: 'Rosa', icon: 'flower-outline' },
    { value: 'azul', label: 'Azul', icon: 'water-outline' },
];

const updateTheme = (theme) => {
    // Um envio por vez: o Inertia cancelaria o anterior sem chamar onError
    if (form.processing) return;

    if (window.themeManager) {
        const previousTheme = window.themeManager.getCurrentTheme().theme;
        window.themeManager.setTheme(theme);
        currentTheme.value = theme;
        form.theme = theme;
        
        // Salvar no backend
        form.patch(route('settings.update-theme'), {
            preserveScroll: true,
            onSuccess: () => {
                window.showToast('Tema atualizado com sucesso!', 'success');
            },
            onError: (errors) => {
                // Não gravou: desfaz a mudança que já estava na tela
                window.themeManager.setTheme(previousTheme);
                currentTheme.value = previousTheme;
                form.theme = previousTheme;
                if (errors.http_error) return; // app.js já avisou
                window.showToast('Erro ao atualizar tema', 'error');
            },
        });
    }
};

const updateColorScheme = (colorScheme) => {
    if (window.themeManager) {
        window.themeManager.setColorScheme(colorScheme);
        currentColorScheme.value = colorScheme;
    }
};

watch(() => props.user.theme_preference, (newTheme) => {
    if (newTheme && window.themeManager) {
        window.themeManager.setTheme(newTheme);
        currentTheme.value = newTheme;
    }
});
</script>

<template>
    <div class="space-y-6">
        <div>
            <h2 class="text-lg font-semibold text-surface">Aparência</h2>
            <p class="mt-1 text-sm text-secondary">
                Personalize a aparência do sistema
            </p>
        </div>

            <fieldset>
                <legend class="mb-3 text-[13px] font-semibold text-surface">Tema</legend>
                <div class="grid grid-cols-2 gap-3 sm:gap-4">
                    <button
                        v-for="theme in themes"
                        :key="theme.value"
                        type="button"
                        :disabled="form.processing"
                        :aria-pressed="currentTheme === theme.value"
                        @click="updateTheme(theme.value)"
                        class="focus-ring relative rounded-[var(--radius-md)] border-2 p-4 text-center text-surface transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        :class="currentTheme === theme.value
                            ? 'border-[var(--primary)] bg-[var(--primary-light)]'
                            : 'border-[var(--border-strong)] enabled:hover:border-[var(--primary)]'"
                    >
                        <!-- A marca mostra a escolha sem depender só da cor -->
                        <ion-icon v-if="currentTheme === theme.value" name="checkmark-circle" class="absolute right-2 top-2 h-4 w-4" aria-hidden="true"></ion-icon>
                        <ion-icon :name="theme.icon" class="mx-auto mb-2 h-8 w-8" aria-hidden="true"></ion-icon>
                        <span class="block text-sm font-semibold">{{ theme.label }}</span>
                    </button>
                </div>
            </fieldset>

            <fieldset>
                <legend class="mb-3 text-[13px] font-semibold text-surface">Esquema de cores</legend>
                <div class="grid grid-cols-3 gap-2 sm:gap-4">
                    <button
                        v-for="scheme in colorSchemes"
                        :key="scheme.value"
                        type="button"
                        :aria-pressed="currentColorScheme === scheme.value"
                        @click="updateColorScheme(scheme.value)"
                        class="focus-ring relative rounded-[var(--radius-md)] border-2 p-4 text-center text-surface transition-colors"
                        :class="currentColorScheme === scheme.value
                            ? 'border-[var(--primary)] bg-[var(--primary-light)]'
                            : 'border-[var(--border-strong)] hover:border-[var(--primary)]'"
                    >
                        <!-- A marca mostra a escolha sem depender só da cor -->
                        <ion-icon v-if="currentColorScheme === scheme.value" name="checkmark-circle" class="absolute right-2 top-2 h-4 w-4" aria-hidden="true"></ion-icon>
                        <ion-icon :name="scheme.icon" class="mx-auto mb-2 h-8 w-8" aria-hidden="true"></ion-icon>
                        <span class="block text-sm font-semibold">{{ scheme.label }}</span>
                    </button>
                </div>
            </fieldset>

        <p v-if="form.processing" role="status" class="text-sm text-secondary">Salvando...</p>
    </div>
</template>
