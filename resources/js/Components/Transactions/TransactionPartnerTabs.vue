<template>
    <div class="border-b border-theme">
        <nav class="-mb-px flex space-x-8">
            <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                :class="[
                    activeTab === tab.id
                        ? 'border-primary text-primary'
                        : 'border-transparent text-secondary hover:text-surface hover:border-theme',
                    'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm',
                ]"
                @click="$emit('change', tab.id)"
            >
                <ion-icon :name="tab.icon" class="w-4 h-4 inline-block mr-1"></ion-icon>
                {{ tab.label }}
                <span class="ml-1 px-2 py-0.5 text-xs bg-gray-100 text-secondary rounded-full">
                    {{ counts[tab.id] }}
                </span>
            </button>
        </nav>
    </div>
</template>

<script setup>
defineProps({
    activeTab: {
        type: String,
        required: true,
    },
    counts: {
        type: Object,
        required: true,
    },
});

defineEmits(['change']);

const tabs = [
    { id: 'individual', label: 'Suas', icon: 'person' },
    { id: 'partner', label: 'Parceiro', icon: 'people' },
    { id: 'unified', label: 'Todas', icon: 'bar-chart' },
];
</script>
