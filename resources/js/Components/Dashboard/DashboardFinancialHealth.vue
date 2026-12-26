<template>
    <div class="panel h-full p-4 sm:p-5 flex items-start gap-3">
        <ion-icon :name="statusIcon" class="w-6 h-6 flex-shrink-0" :class="iconColorClass" aria-hidden="true"></ion-icon>
        <div class="min-w-0">
            <p class="font-semibold text-surface">{{ health.label }}</p>
            <p class="text-sm text-secondary">{{ health.message }}</p>
            <p class="text-xs text-secondary mt-2">Visão geral do período</p>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
    health: {
        type: Object,
        required: true,
        default: () => ({
            status: 'stable',
            label: 'Estável',
            message: 'Receitas e despesas em equilíbrio.',
        }),
    },
})

const iconColorClass = computed(() => {
    switch (props.health.status) {
        case 'stable':
            return 'text-success'
        case 'attention':
            return 'text-warning'
        case 'off_track':
            return 'text-error'
        default:
            return 'text-secondary'
    }
})

const statusIcon = computed(() => {
    switch (props.health.status) {
        case 'stable':
            return 'checkmark-circle-outline'
        case 'attention':
            return 'warning-outline'
        case 'off_track':
            return 'alert-circle-outline'
        default:
            return 'information-circle-outline'
    }
})
</script>
