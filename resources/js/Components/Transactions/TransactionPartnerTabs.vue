<template>
    <div class="flex gap-1 sm:gap-6 overflow-x-auto border-b border-theme" role="group" aria-label="De quem são as transações">
        <button
            v-for="tab in tabs"
            :key="tab.id"
            type="button"
            class="tab-btn"
            :aria-pressed="activeTab === tab.id"
            @click="$emit('change', tab.id)"
        >
            <ion-icon :name="tab.icon" class="w-4 h-4" aria-hidden="true"></ion-icon>
            {{ tab.label }}
            <span class="ml-1 px-2 py-0.5 text-xs bg-[var(--gray-100)] text-secondary rounded-full">
                {{ counts[tab.id] }}
            </span>
        </button>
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
    { id: 'unified', label: 'Todas', icon: 'layers-outline' },
    { id: 'individual', label: 'Suas', icon: 'person-outline' },
    { id: 'partner', label: 'Parceiro', icon: 'people-outline' },
];
</script>
