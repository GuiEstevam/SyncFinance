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

const INITIAL_ICONS_COUNT = 6;

const iconCategories = [
    {
        name: 'Financeiro',
        icons: [
            { value: 'ion-cash', label: 'Dinheiro' },
            { value: 'ion-card', label: 'Cartão' },
            { value: 'ion-business', label: 'Banco' },
            { value: 'ion-bar-chart', label: 'Gráfico' },
            { value: 'ion-trending-up', label: 'Crescimento' },
            { value: 'ion-trending-down', label: 'Queda' },
            { value: 'ion-wallet-outline', label: 'Carteira' },
            { value: 'ion-receipt-outline', label: 'Recibo' },
            { value: 'ion-calculator-outline', label: 'Calculadora' },
        ]
    },
    {
        name: 'Casa & Vida',
        icons: [
            { value: 'ion-home', label: 'Casa' },
            { value: 'ion-car-sport', label: 'Carro' },
            { value: 'ion-restaurant-outline', label: 'Comida' },
            { value: 'ion-bag-handle', label: 'Compras' },
            { value: 'ion-shirt-outline', label: 'Roupas' },
            { value: 'ion-medical-outline', label: 'Saúde' },
            { value: 'ion-bed-outline', label: 'Dormitório' },
            { value: 'ion-bicycle-outline', label: 'Transporte' },
            { value: 'ion-fitness-outline', label: 'Fitness' },
        ]
    },
    {
        name: 'Lazer & Entretenimento',
        icons: [
            { value: 'ion-film-outline', label: 'Cinema' },
            { value: 'ion-airplane-outline', label: 'Viagem' },
            { value: 'ion-game-controller-outline', label: 'Games' },
            { value: 'ion-library-outline', label: 'Livros' },
            { value: 'ion-musical-notes-outline', label: 'Música' },
            { value: 'ion-barbell-outline', label: 'Esporte' },
            { value: 'ion-wine-outline', label: 'Bebida' },
            { value: 'ion-camera-outline', label: 'Fotografia' },
            { value: 'ion-ticket-outline', label: 'Ingressos' },
        ]
    },
    {
        name: 'Serviços',
        icons: [
            { value: 'ion-bulb', label: 'Energia' },
            { value: 'ion-call-outline', label: 'Telefone' },
            { value: 'ion-globe-outline', label: 'Internet' },
            { value: 'ion-water-outline', label: 'Água' },
            { value: 'ion-flame-outline', label: 'Gás' },
            { value: 'ion-sparkles-outline', label: 'Limpeza' },
            { value: 'ion-construct-outline', label: 'Manutenção' },
            { value: 'ion-shield-outline', label: 'Segurança' },
            { value: 'ion-school-outline', label: 'Educação' },
        ]
    },
    {
        name: 'Emojis (Personalização)',
        icons: [
            { value: '💰', label: 'Dinheiro' },
            { value: '💳', label: 'Cartão' },
            { value: '🏦', label: 'Banco' },
            { value: '📊', label: 'Gráfico' },
            { value: '📈', label: 'Crescimento' },
            { value: '📉', label: 'Queda' },
            { value: '🏠', label: 'Casa' },
            { value: '🚗', label: 'Carro' },
            { value: '🍕', label: 'Comida' },
            { value: '🛒', label: 'Compras' },
            { value: '👕', label: 'Roupas' },
            { value: '💊', label: 'Saúde' },
            { value: '🎬', label: 'Cinema' },
            { value: '✈️', label: 'Viagem' },
            { value: '🎮', label: 'Games' },
            { value: '📚', label: 'Livros' },
            { value: '🎵', label: 'Música' },
            { value: '🏋️', label: 'Esporte' },
            { value: '💡', label: 'Energia' },
            { value: '📱', label: 'Telefone' },
            { value: '🌐', label: 'Internet' },
            { value: '🚰', label: 'Água' },
            { value: '🔥', label: 'Gás' },
            { value: '🧹', label: 'Limpeza' },
        ]
    }
];

const expandedCategories = ref({});

const selectedIcon = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value)
});

const selectIcon = (icon) => {
    selectedIcon.value = icon;
};

const toggleCategory = (categoryName) => {
    expandedCategories.value[categoryName] = !expandedCategories.value[categoryName];
};

const isCategoryExpanded = (categoryName) => {
    return expandedCategories.value[categoryName] || false;
};

const getVisibleIcons = (category) => {
    if (isCategoryExpanded(category.name)) {
        return category.icons;
    }
    return category.icons.slice(0, INITIAL_ICONS_COUNT);
};

const hasMoreIcons = (category) => {
    return category.icons.length > INITIAL_ICONS_COUNT;
};

const getIconLabel = (iconValue) => {
    for (const category of iconCategories) {
        const icon = category.icons.find(i => i.value === iconValue);
        if (icon) return icon.label;
    }
    return 'Ícone selecionado';
};
</script>

<template>
    <div class="icon-selector">
        <!-- Selected Icon Preview -->
        <div v-if="selectedIcon" class="mb-4 p-3 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-lg border-2 border-primary">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-primary-light rounded-lg flex items-center justify-center flex-shrink-0">
                    <ion-icon v-if="selectedIcon && selectedIcon.startsWith('ion-')" :name="selectedIcon.replace('ion-', '')" class="w-6 h-6 text-primary"></ion-icon>
                    <span v-else class="text-2xl">{{ selectedIcon || '' }}</span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-surface">{{ getIconLabel(selectedIcon) }}</p>
                    <p class="text-xs text-secondary">Clique em outro ícone para alterar</p>
                </div>
            </div>
        </div>

        <!-- Icon Categories -->
        <div class="space-y-3">
            <div v-for="category in iconCategories" :key="category.name" class="icon-category">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-xs font-semibold text-secondary uppercase tracking-wide">{{ category.name }}</h4>
                    <button
                        v-if="hasMoreIcons(category)"
                        @click="toggleCategory(category.name)"
                        type="button"
                        class="text-xs font-medium text-primary hover:text-primary/80 transition-colors flex items-center gap-1"
                    >
                        <ion-icon :name="isCategoryExpanded(category.name) ? 'chevron-up-outline' : 'chevron-down-outline'" class="w-3 h-3"></ion-icon>
                        {{ isCategoryExpanded(category.name) ? 'Ver menos' : 'Ver mais' }}
                    </button>
                </div>
                <div class="grid grid-cols-6 gap-2">
                    <button
                        v-for="icon in getVisibleIcons(category)"
                        :key="icon.value"
                        type="button"
                        @click="selectIcon(icon.value)"
                        :class="[
                            'icon-option',
                            selectedIcon === icon.value ? 'icon-selected' : 'icon-unselected'
                        ]"
                        :title="icon.label"
                    >
                        <ion-icon v-if="icon.value.startsWith('ion-')" :name="icon.value.replace('ion-', '')" class="w-5 h-5"></ion-icon>
                        <span v-else class="text-xl">{{ icon.value }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- No Icon Option -->
        <div class="mt-4 pt-3 border-t border-theme">
            <button
                type="button"
                @click="selectIcon('')"
                :class="[
                    'w-full py-2 px-3 rounded-lg border-2 border-dashed transition-all duration-200 text-sm',
                    selectedIcon === '' 
                        ? 'border-primary bg-primary-light text-primary font-semibold' 
                        : 'border-theme bg-surface text-secondary hover:border-primary hover:bg-gray-50 dark:hover:bg-gray-800 font-medium'
                ]"
            >
                <span>Sem ícone</span>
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
    @apply w-10 h-10 rounded-lg border-2 flex items-center justify-center transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2;
}

.icon-selected {
    border-color: var(--primary);
    background-color: var(--primary-light);
    box-shadow: 0 0 0 2px var(--primary-light);
    transform: scale(1.05);
}

.icon-unselected {
    border-color: var(--border);
    background-color: var(--surface);
}

.icon-unselected:hover {
    border-color: var(--primary);
    background-color: var(--gray-50);
    transform: scale(1.05);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}
</style>
