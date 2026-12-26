<template>
    <div class="dashboard-card">
        <div class="dashboard-card-header">
            <h3 class="text-lg font-semibold text-surface">{{ hasPartner ? 'Saúde financeira de vocês' : 'Sua saúde financeira' }}</h3>
            <p class="text-sm text-secondary">Visão geral do período</p>
        </div>
        <div class="dashboard-card-body">
            <div
                class="flex items-center gap-4 p-4 rounded-lg border"
                :class="statusClasses"
            >
                <div class="flex-shrink-0 w-12 h-12 rounded-full flex items-center justify-center" :class="iconBgClasses">
                    <ion-icon :name="statusIcon" class="w-6 h-6" :class="iconColorClasses"></ion-icon>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-surface">{{ health.label }}</p>
                    <p class="text-sm text-secondary">{{ health.message }}</p>
                </div>
            </div>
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
    hasPartner: {
        type: Boolean,
        default: false,
    },
})

const statusClasses = computed(() => {
    switch (props.health.status) {
        case 'stable':
            return 'border-success/40 bg-success/5'
        case 'attention':
            return 'border-warning/40 bg-warning/5'
        case 'off_track':
            return 'border-error/40 bg-error/5'
        default:
            return 'border-theme bg-surface'
    }
})

const iconBgClasses = computed(() => {
    switch (props.health.status) {
        case 'stable':
            return 'bg-success/20'
        case 'attention':
            return 'bg-warning/20'
        case 'off_track':
            return 'bg-error/20'
        default:
            return 'bg-surface'
    }
})

const iconColorClasses = computed(() => {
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
