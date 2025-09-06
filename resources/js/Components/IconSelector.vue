<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    label: {
        type: String,
        default: 'Ícone',
    },
    required: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const iconCategories = [
    {
        name: 'Financeiro',
        icons: [
            { value: '💰', label: 'Dinheiro' },
            { value: '💳', label: 'Cartão' },
            { value: '🏦', label: 'Banco' },
            { value: '📊', label: 'Gráfico' },
            { value: '💎', label: 'Investimento' },
            { value: '📈', label: 'Crescimento' },
        ]
    },
    {
        name: 'Casa & Vida',
        icons: [
            { value: '🏠', label: 'Casa' },
            { value: '🚗', label: 'Carro' },
            { value: '🍕', label: 'Comida' },
            { value: '🛒', label: 'Compras' },
            { value: '👕', label: 'Roupas' },
            { value: '💊', label: 'Saúde' },
        ]
    },
    {
        name: 'Lazer & Entretenimento',
        icons: [
            { value: '🎬', label: 'Cinema' },
            { value: '✈️', label: 'Viagem' },
            { value: '🎮', label: 'Games' },
            { value: '📚', label: 'Livros' },
            { value: '🎵', label: 'Música' },
            { value: '🏋️', label: 'Esporte' },
        ]
    },
    {
        name: 'Serviços',
        icons: [
            { value: '💡', label: 'Energia' },
            { value: '📱', label: 'Telefone' },
            { value: '🌐', label: 'Internet' },
            { value: '🚰', label: 'Água' },
            { value: '🔥', label: 'Gás' },
            { value: '🧹', label: 'Limpeza' },
        ]
    }
];

const selectedIcon = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value)
});

const selectIcon = (icon) => {
    selectedIcon.value = icon;
};
</script>

<template>
    <div class="icon-selector">
        <label class="block text-sm font-medium text-gray-700 mb-3">
            {{ label }}
            <span v-if="required" class="text-red-500">*</span>
        </label>

        <!-- Selected Icon Preview -->
        <div v-if="selectedIcon" class="mb-4">
            <div class="inline-flex items-center space-x-3 p-3 bg-gray-50 rounded-lg border-2 border-indigo-200">
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center text-2xl">
                    {{ selectedIcon }}
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-900">Ícone selecionado</p>
                    <p class="text-xs text-gray-500">Clique em outro ícone para alterar</p>
                </div>
            </div>
        </div>

        <!-- Icon Categories -->
        <div class="space-y-4">
            <div v-for="category in iconCategories" :key="category.name" class="icon-category">
                <h4 class="text-sm font-semibold text-gray-800 mb-3">{{ category.name }}</h4>
                <div class="grid grid-cols-6 gap-3">
                    <button
                        v-for="icon in category.icons"
                        :key="icon.value"
                        type="button"
                        @click="selectIcon(icon.value)"
                        :class="[
                            'icon-option',
                            selectedIcon === icon.value ? 'icon-selected' : 'icon-unselected'
                        ]"
                        :title="icon.label"
                    >
                        <span class="text-2xl">{{ icon.value }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- No Icon Option -->
        <div class="mt-4 pt-4 border-t border-gray-200">
            <button
                type="button"
                @click="selectIcon('')"
                :class="[
                    'w-full py-3 px-4 rounded-lg border-2 border-dashed transition-all duration-200',
                    selectedIcon === '' 
                        ? 'border-indigo-300 bg-indigo-50 text-indigo-700' 
                        : 'border-gray-300 bg-white text-gray-600 hover:border-gray-400 hover:bg-gray-50'
                ]"
            >
                <span class="text-sm font-medium">Sem ícone</span>
            </button>
        </div>
    </div>
</template>

<style scoped>
.icon-selector {
    @apply w-full;
}

.icon-category {
    @apply w-full;
}

.icon-option {
    @apply w-12 h-12 rounded-lg border-2 flex items-center justify-center transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2;
}

.icon-selected {
    @apply border-indigo-500 bg-indigo-50 ring-2 ring-indigo-200;
}

.icon-unselected {
    @apply border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50;
}

/* Dark mode support */
[data-theme="dark"] .icon-selector label {
    @apply text-gray-300;
}

[data-theme="dark"] .icon-category h4 {
    @apply text-gray-200;
}

[data-theme="dark"] .icon-selected {
    @apply border-indigo-400 bg-indigo-900 ring-indigo-800;
}

[data-theme="dark"] .icon-unselected {
    @apply border-gray-600 bg-gray-700 hover:border-gray-500 hover:bg-gray-600;
}
</style>
