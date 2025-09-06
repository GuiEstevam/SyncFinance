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

const colorPalettes = [
    {
        name: 'Azuis',
        colors: [
            { value: '#3B82F6', name: 'Azul Principal' },
            { value: '#1D4ED8', name: 'Azul Escuro' },
            { value: '#0EA5E9', name: 'Azul Claro' },
            { value: '#06B6D4', name: 'Ciano' },
        ]
    },
    {
        name: 'Verdes',
        colors: [
            { value: '#10B981', name: 'Verde Principal' },
            { value: '#059669', name: 'Verde Escuro' },
            { value: '#84CC16', name: 'Lima' },
            { value: '#22C55E', name: 'Verde Claro' },
        ]
    },
    {
        name: 'Rosa & Roxo',
        colors: [
            { value: '#EC4899', name: 'Rosa Principal' },
            { value: '#DB2777', name: 'Rosa Escuro' },
            { value: '#8B5CF6', name: 'Roxo Principal' },
            { value: '#7C3AED', name: 'Roxo Escuro' },
        ]
    },
    {
        name: 'Laranja & Amarelo',
        colors: [
            { value: '#F59E0B', name: 'Amarelo Principal' },
            { value: '#D97706', name: 'Laranja' },
            { value: '#F97316', name: 'Laranja Claro' },
            { value: '#EAB308', name: 'Amarelo Claro' },
        ]
    },
    {
        name: 'Vermelhos',
        colors: [
            { value: '#EF4444', name: 'Vermelho Principal' },
            { value: '#DC2626', name: 'Vermelho Escuro' },
            { value: '#F87171', name: 'Vermelho Claro' },
            { value: '#B91C1C', name: 'Vermelho Intenso' },
        ]
    },
    {
        name: 'Cinzas',
        colors: [
            { value: '#6B7280', name: 'Cinza Principal' },
            { value: '#374151', name: 'Cinza Escuro' },
            { value: '#9CA3AF', name: 'Cinza Claro' },
            { value: '#111827', name: 'Preto' },
        ]
    }
];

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
</script>

<template>
    <div class="color-selector">
        <label class="block text-sm font-medium text-gray-700 mb-3">
            {{ label }}
            <span v-if="required" class="text-red-500">*</span>
        </label>

        <!-- Selected Color Preview -->
        <div class="mb-4">
            <div class="inline-flex items-center space-x-3 p-3 bg-gray-50 rounded-lg border-2 border-indigo-200">
                <div 
                    class="w-12 h-12 rounded-lg border-2 border-white shadow-sm"
                    :style="{ backgroundColor: selectedColor }"
                ></div>
                <div>
                    <p class="text-sm font-medium text-gray-900">{{ getColorName(selectedColor) }}</p>
                    <p class="text-xs text-gray-500 font-mono">{{ selectedColor }}</p>
                </div>
            </div>
        </div>

        <!-- Color Palettes -->
        <div class="space-y-4">
            <div v-for="palette in colorPalettes" :key="palette.name" class="color-palette">
                <h4 class="text-sm font-semibold text-gray-800 mb-3">{{ palette.name }}</h4>
                <div class="grid grid-cols-4 gap-3">
                    <button
                        v-for="color in palette.colors"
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
                        <span v-if="selectedColor === color.value" class="color-checkmark">✓</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Custom Color Input -->
        <div class="mt-4 pt-4 border-t border-gray-200">
            <label class="block text-sm font-medium text-gray-700 mb-2">Cor personalizada</label>
            <div class="flex items-center space-x-3">
                <input
                    type="color"
                    :value="selectedColor"
                    @input="selectColor($event.target.value)"
                    class="w-12 h-12 rounded-lg border-2 border-gray-300 cursor-pointer"
                />
                <input
                    type="text"
                    :value="selectedColor"
                    @input="selectColor($event.target.value)"
                    class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 font-mono text-sm"
                    placeholder="#000000"
                />
            </div>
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
    @apply w-12 h-12 rounded-lg border-2 border-white shadow-sm flex items-center justify-center transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500;
}

.color-selected {
    @apply ring-2 ring-indigo-500 ring-offset-2;
    transform: scale(1.05);
}

.color-unselected {
    @apply hover:scale-105;
}

.color-checkmark {
    @apply text-white font-bold text-lg drop-shadow-sm;
}

/* Dark mode support */
[data-theme="dark"] .color-selector label {
    @apply text-gray-300;
}

[data-theme="dark"] .color-palette h4 {
    @apply text-gray-200;
}

[data-theme="dark"] .color-option {
    @apply border-gray-600;
}
</style>
