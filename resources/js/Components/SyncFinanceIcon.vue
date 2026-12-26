<template>
    <div class="syncfinance-icon-container" :class="sizeClass">
        <img 
            :src="logoPath" 
            alt="SyncFinance" 
            class="syncfinance-icon"
            @error="handleImageError"
        />
    </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    size: {
        type: String,
        default: 'default',
        validator: (value) => ['small', 'default', 'large', 'xlarge'].includes(value)
    }
});

const currentTheme = ref('light');
const currentColorScheme = ref('rosa');

const updateTheme = () => {
    const html = document.documentElement;
    const theme = html.getAttribute('data-theme') || 'light';
    // Converter para formato dos arquivos: dark/light
    currentTheme.value = theme === 'dark' ? 'dark' : 'light';
    const colorScheme = html.getAttribute('data-color-scheme') || 'rosa';
    // Converter rosa/azul para pink/blue para corresponder aos nomes dos arquivos
    currentColorScheme.value = colorScheme === 'rosa' ? 'pink' : 'blue';
};

const logoPath = computed(() => {
    // Usar versão isolada do porquinho
    const iconFilename = `pig-${currentColorScheme.value}-${currentTheme.value}.png`;
    return `/images/logo/${iconFilename}`;
});

const sizeClass = computed(() => {
    const sizes = {
        small: 'icon-small',
        default: 'icon-default',
        large: 'icon-large',
        xlarge: 'icon-xlarge'
    };
    return sizes[props.size] || sizes.default;
});

const handleThemeChange = () => {
    updateTheme();
};

const handleImageError = (event) => {
    console.error('Erro ao carregar ícone:', logoPath.value);
    console.error('Tema atual:', currentTheme.value, 'Esquema de cor:', currentColorScheme.value);
    // Tentar caminho alternativo com caminho absoluto
    const altPath = `${window.location.origin}/images/logo/pig-${currentColorScheme.value}-${currentTheme.value}.png`;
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
.syncfinance-icon-container {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.icon-small {
    width: 2rem;
    height: 2rem;
}

.icon-default {
    width: 2.5rem;
    height: 2.5rem;
}

.icon-large {
    width: 4rem;
    height: 4rem;
}

.icon-xlarge {
    width: 6rem;
    height: 6rem;
}

.syncfinance-icon {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: opacity 0.2s ease;
}
</style>

