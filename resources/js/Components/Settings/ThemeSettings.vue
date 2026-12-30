<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import themeManager from '@/themeManager.js';
import { changeAccountTheme } from '@/utils/accountTheme';

const currentTheme = ref(themeManager.getCurrentTheme().theme);
const currentColorScheme = ref(themeManager.getCurrentTheme().colorScheme);
const saving = ref(false);

// O ThemeSelector do navbar também troca o tema: os botões acompanham
const syncTheme = (event) => {
    currentTheme.value = event.detail.theme;
    currentColorScheme.value = event.detail.colorScheme;
};

onMounted(() => window.addEventListener('themeChanged', syncTheme));
onUnmounted(() => window.removeEventListener('themeChanged', syncTheme));

const themes = [
    { value: 'light', label: 'Claro', icon: 'sunny-outline' },
    { value: 'dark', label: 'Escuro', icon: 'moon-outline' },
];

const colorSchemes = [
    { value: 'marca', label: 'Ameixa', icon: 'contrast-outline' },
    { value: 'rosa', label: 'Rosa', icon: 'flower-outline' },
    { value: 'azul', label: 'Azul', icon: 'water-outline' },
];

const update = async (change) => {
    saving.value = true;
    const saved = await changeAccountTheme(change);
    saving.value = false;
    if (saved) window.showToast('Tema atualizado com sucesso!', 'success');
};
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
                        :disabled="saving"
                        :aria-pressed="currentTheme === theme.value"
                        @click="update({ theme: theme.value })"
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
                        :disabled="saving"
                        @click="update({ colorScheme: scheme.value })"
                        class="focus-ring relative rounded-[var(--radius-md)] border-2 p-4 text-center text-surface transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        :class="currentColorScheme === scheme.value
                            ? 'border-[var(--primary)] bg-[var(--primary-light)]'
                            : 'border-[var(--border-strong)] enabled:hover:border-[var(--primary)]'"
                    >
                        <!-- A marca mostra a escolha sem depender só da cor -->
                        <ion-icon v-if="currentColorScheme === scheme.value" name="checkmark-circle" class="absolute right-2 top-2 h-4 w-4" aria-hidden="true"></ion-icon>
                        <ion-icon :name="scheme.icon" class="mx-auto mb-2 h-8 w-8" aria-hidden="true"></ion-icon>
                        <span class="block text-sm font-semibold">{{ scheme.label }}</span>
                    </button>
                </div>
            </fieldset>

        <p v-if="saving" role="status" class="text-sm text-secondary">Salvando...</p>
    </div>
</template>
