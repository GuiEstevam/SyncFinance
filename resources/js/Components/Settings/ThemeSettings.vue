<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';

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
            <h3 class="text-lg font-medium text-surface mb-4">
                Aparência
            </h3>
            <p class="text-sm text-secondary mb-6">
                Personalize a aparência do sistema
            </p>

            <!-- Tema (Claro/Escuro) -->
            <div class="mb-8">
                <InputLabel value="Tema" class="mb-4" />
                <div class="grid grid-cols-2 gap-4">
                    <button
                        v-for="theme in themes"
                        :key="theme.value"
                        type="button"
                        :disabled="form.processing"
                        @click="updateTheme(theme.value)"
                        class="p-4 border-2 rounded-lg transition-colors text-center disabled:opacity-50 disabled:cursor-not-allowed"
                        :class="currentTheme === theme.value 
                            ? 'border-[var(--primary)] bg-[var(--primary-light)]' 
                            : 'border-[var(--border)] enabled:hover:border-[var(--primary)]'"
                    >
                        <ion-icon :name="theme.icon" class="w-8 h-8 mx-auto mb-2"></ion-icon>
                        <div class="font-medium text-surface">{{ theme.label }}</div>
                    </button>
                </div>
            </div>

            <!-- Esquema de Cores -->
            <div>
                <InputLabel value="Esquema de Cores" class="mb-4" />
                <div class="grid grid-cols-3 gap-2 sm:gap-4">
                    <button
                        v-for="scheme in colorSchemes"
                        :key="scheme.value"
                        type="button"
                        @click="updateColorScheme(scheme.value)"
                        class="p-4 border-2 rounded-lg transition-colors text-center"
                        :class="currentColorScheme === scheme.value 
                            ? 'border-[var(--primary)] bg-[var(--primary-light)]' 
                            : 'border-[var(--border)] hover:border-[var(--primary)]'"
                    >
                        <ion-icon :name="scheme.icon" class="w-8 h-8 mx-auto mb-2"></ion-icon>
                        <div class="font-medium text-surface">{{ scheme.label }}</div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
