<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '#3B82F6',
    },
    label: {
        type: String,
        default: 'Cor',
    },
    required: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const INITIAL_COLORS_COUNT = 4;

const colorPalettes = [
    {
        name: 'Azuis',
        colors: [
            { value: '#2563EB', name: 'Azul Vibrante' }, // blue-600 mais saturado
            { value: '#1D4ED8', name: 'Azul Profundo' },
            { value: '#0EA5E9', name: 'Azul Céu' }, // sky-500
            { value: '#06B6D4', name: 'Ciano' }, // cyan-500
            { value: '#0284C7', name: 'Azul Celeste' },
            { value: '#0369A1', name: 'Azul Oceano' },
        ]
    },
    {
        name: 'Verdes',
        colors: [
            { value: '#16A34A', name: 'Verde Vibrante' }, // green-600 mais saturado
            { value: '#15803D', name: 'Verde Floresta' },
            { value: '#84CC16', name: 'Lima' }, // lime-500
            { value: '#22C55E', name: 'Verde Limão' }, // green-500
            { value: '#10B981', name: 'Verde Esmeralda' }, // emerald-500
            { value: '#059669', name: 'Verde Jade' }, // emerald-600
        ]
    },
    {
        name: 'Rosa & Roxo',
        colors: [
            { value: '#EC4899', name: 'Rosa Vibrante' }, // pink-500
            { value: '#DB2777', name: 'Rosa Intenso' }, // pink-600
            { value: '#A855F7', name: 'Roxo Vibrante' }, // purple-500 mais saturado
            { value: '#9333EA', name: 'Roxo Profundo' }, // purple-600
            { value: '#8B5CF6', name: 'Roxo Royal' }, // violet-500
            { value: '#7C3AED', name: 'Roxo Imperial' }, // violet-600
        ]
    },
    {
        name: 'Laranja & Amarelo',
        colors: [
            { value: '#F59E0B', name: 'Amarelo Ouro' }, // amber-500
            { value: '#D97706', name: 'Laranja Dourado' }, // amber-600
            { value: '#F97316', name: 'Laranja Vibrante' }, // orange-500
            { value: '#EA580C', name: 'Laranja Intenso' }, // orange-600
            { value: '#EAB308', name: 'Amarelo Sol' }, // yellow-500
            { value: '#CA8A04', name: 'Amarelo Limão' }, // yellow-600
        ]
    },
    {
        name: 'Vermelhos',
        colors: [
            { value: '#EF4444', name: 'Vermelho Vibrante' }, // red-500
            { value: '#DC2626', name: 'Vermelho Intenso' }, // red-600
            { value: '#F87171', name: 'Vermelho Claro' }, // red-400
            { value: '#B91C1C', name: 'Vermelho Profundo' }, // red-700
            { value: '#991B1B', name: 'Vermelho Escuro' }, // red-800
            { value: '#BE123C', name: 'Vermelho Rosa' }, // rose-700
        ]
    },
    {
        name: 'Cinzas',
        colors: [
            { value: '#4B5563', name: 'Cinza Médio' }, // gray-600
            { value: '#374151', name: 'Cinza Escuro' }, // gray-700
            { value: '#1F2937', name: 'Cinza Profundo' }, // gray-800
            { value: '#111827', name: 'Preto' }, // gray-900
            { value: '#6B7280', name: 'Cinza Neutro' }, // gray-500
            { value: '#9CA3AF', name: 'Cinza Claro' }, // gray-400
        ]
    }
];

const expandedPalettes = ref({});

const selectedColor = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value)
});

const selectColor = (color) => {
    selectedColor.value = color;
};

const getColorName = (colorValue) => {
    for (const palette of colorPalettes) {
        const color = palette.colors.find(c => c.value === colorValue);
        if (color) return color.name;
    }
    return 'Cor personalizada';
};

const togglePalette = (paletteName) => {
    expandedPalettes.value[paletteName] = !expandedPalettes.value[paletteName];
};

const isPaletteExpanded = (paletteName) => {
    return expandedPalettes.value[paletteName] || false;
};

const getVisibleColors = (palette) => {
    if (isPaletteExpanded(palette.name)) {
        return palette.colors;
    }
    return palette.colors.slice(0, INITIAL_COLORS_COUNT);
};

const hasMoreColors = (palette) => {
    return palette.colors.length > INITIAL_COLORS_COUNT;
};
</script>

<template>
    <div class="color-selector">
        <!-- Selected Color Preview -->
        <div class="mb-4 p-3 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-lg border-2 border-primary">
            <div class="flex items-center gap-3">
                <div 
                    class="w-12 h-12 rounded-lg border-2 border-theme shadow-sm flex-shrink-0"
                    :style="{ backgroundColor: selectedColor }"
                ></div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-surface">{{ getColorName(selectedColor) }}</p>
                    <p class="text-xs text-secondary font-mono">{{ selectedColor }}</p>
                </div>
            </div>
        </div>

        <!-- Color Palettes -->
        <div class="space-y-3">
            <div v-for="palette in colorPalettes" :key="palette.name" class="color-palette">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-xs font-semibold text-secondary uppercase tracking-wide">{{ palette.name }}</h4>
                    <button
                        v-if="hasMoreColors(palette)"
                        @click="togglePalette(palette.name)"
                        type="button"
                        class="text-xs font-medium text-primary hover:text-primary/80 transition-colors flex items-center gap-1"
                    >
                        <ion-icon :name="isPaletteExpanded(palette.name) ? 'chevron-up-outline' : 'chevron-down-outline'" class="w-3 h-3"></ion-icon>
                        {{ isPaletteExpanded(palette.name) ? 'Ver menos' : 'Ver mais' }}
                    </button>
                </div>
                <div class="grid grid-cols-4 gap-2">
                    <button
                        v-for="color in getVisibleColors(palette)"
                        :key="color.value"
                        type="button"
                        @click="selectColor(color.value)"
                        :class="[
                            'color-option',
                            selectedColor === color.value ? 'color-selected' : 'color-unselected'
                        ]"
                        :style="{ backgroundColor: color.value }"
                        :title="color.name"
                    >
                        <ion-icon v-if="selectedColor === color.value" name="checkmark" class="color-checkmark"></ion-icon>
                    </button>
                </div>
            </div>
        </div>

        <!-- Custom Color Input -->
        <div class="mt-4 pt-3 border-t border-theme">
            <div class="flex items-center gap-2">
                <input
                    type="color"
                    :value="selectedColor"
                    @input="selectColor($event.target.value)"
                    class="w-10 h-10 rounded-lg border-2 border-theme cursor-pointer flex-shrink-0"
                    title="Selecione uma cor personalizada"
                />
                <input
                    type="text"
                    :value="selectedColor"
                    @input="selectColor($event.target.value)"
                    class="flex-1 px-2 py-1.5 text-xs border border-theme rounded-md bg-surface text-surface focus:ring-primary focus:border-primary font-mono"
                    placeholder="#000000"
                    pattern="^#[0-9A-Fa-f]{6}$"
                />
            </div>
            <p class="mt-1 text-xs text-secondary">Cor personalizada</p>
        </div>
    </div>
</template>

<style scoped>
.color-selector {
    @apply w-full;
}

.color-palette {
    @apply w-full;
}

.color-option {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 0.5rem;
    border: 2px solid rgba(0, 0, 0, 0.1);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15), 0 0 0 1px rgba(0, 0, 0, 0.05) inset;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    outline: none;
    position: relative;
    overflow: hidden;
}

.color-option::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: inherit;
    opacity: 1;
    filter: brightness(1) saturate(1.15);
}

.color-option:focus {
    outline: 2px solid var(--primary);
    outline-offset: 2px;
}

.color-selected {
    box-shadow: 0 0 0 3px var(--primary), 0 0 0 5px var(--primary-light), 0 4px 8px rgba(0, 0, 0, 0.2);
    transform: scale(1.1);
    border-color: rgba(255, 255, 255, 0.3);
    filter: brightness(1.05) saturate(1.25);
}

.color-unselected:hover {
    transform: scale(1.05);
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.2), 0 0 0 1px rgba(0, 0, 0, 0.1) inset;
    filter: brightness(1.1) saturate(1.2);
    border-color: rgba(255, 255, 255, 0.2);
}

.color-checkmark {
    color: #ffffff;
    width: 1rem;
    height: 1rem;
    filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.5));
    z-index: 10;
    position: relative;
}
</style>
