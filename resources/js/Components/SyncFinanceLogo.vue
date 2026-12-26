<template>
    <img 
        :src="logoPath" 
        alt="SyncFinance - Soluções colaborativas" 
        class="syncfinance-logo"
        :class="sizeClass"
        @error="handleImageError"
    />
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    size: {
        type: String,
        default: 'medium',
        validator: (value) => ['small', 'medium', 'large'].includes(value)
    }
});

const currentTheme = ref('light');
const currentColorScheme = ref('rosa');

const updateTheme = () => {
    const html = document.documentElement;
    const theme = html.getAttribute('data-theme') || 'light';
    // Converter 'dark' para 'escuro' para corresponder aos nomes dos arquivos
    currentTheme.value = theme === 'dark' ? 'escuro' : 'claro';
    currentColorScheme.value = html.getAttribute('data-color-scheme') || 'rosa';
};

const logoPath = computed(() => {
    // Construir caminho com base no contexto atual
    const filename = `syncfinance-${currentColorScheme.value}-${currentTheme.value}.png`;
    
    // Tentar caminho relativo primeiro (funciona na maioria dos casos)
    // Se não funcionar, o handler de erro tentará caminho absoluto
    return `/images/logo/${filename}`;
});

const sizeClass = computed(() => {
    const sizes = {
        small: 'h-16 w-auto',
        medium: 'h-24 w-auto',
        large: 'h-32 w-auto'
    };
    return sizes[props.size] || sizes.medium;
});

const handleThemeChange = () => {
    updateTheme();
};

const handleImageError = (event) => {
    console.error('Erro ao carregar logo:', logoPath.value);
    console.error('Tema atual:', currentTheme.value, 'Esquema de cor:', currentColorScheme.value);
    // Tentar caminho alternativo com caminho absoluto
    const altPath = `${window.location.origin}/images/logo/syncfinance-${currentColorScheme.value}-${currentTheme.value}.png`;
    const currentSrc = event.target.src;
    if (!currentSrc.includes(altPath)) {
        event.target.src = altPath;
    }
};

onMounted(() => {
    updateTheme();
    window.addEventListener('themeChanged', handleThemeChange);
});

onUnmounted(() => {
    window.removeEventListener('themeChanged', handleThemeChange);
});
</script>

<style scoped>
.syncfinance-logo {
    object-fit: contain;
    transition: opacity 0.2s ease;
}
</style>

