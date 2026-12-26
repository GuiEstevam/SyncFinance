<template>
    <div class="dashboard-card">
        <div class="dashboard-card-header">
            <h3 class="text-lg font-semibold text-surface">{{ hasPartner ? 'Visão de futuro de vocês' : 'Sua visão de futuro' }}</h3>
            <p class="text-sm text-secondary">{{ hasPartner ? 'Progresso nas metas de vocês' : 'Progresso nas suas metas' }}</p>
        </div>
        <div v-if="stats && stats.active > 0" class="dashboard-card-body space-y-4">
            <div class="flex items-center justify-between">
                <span class="text-sm text-secondary">Total guardado</span>
                <span class="font-semibold text-surface">{{ formatCurrency(stats.total_current) }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-sm text-secondary">Objetivo total</span>
                <span class="font-medium text-surface">{{ formatCurrency(stats.total_target) }}</span>
            </div>
            <div>
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-secondary">Progresso médio</span>
                    <span class="font-medium text-surface">{{ stats.total_progress }}%</span>
                </div>
                <div class="w-full h-2 rounded-full bg-theme overflow-hidden">
                    <div
                        class="h-full rounded-full bg-primary transition-all duration-500"
                        :style="{ width: Math.min(stats.total_progress, 100) + '%' }"
                    ></div>
                </div>
            </div>
            <p class="text-sm text-secondary">
                {{ predictionText }}
            </p>
        </div>
        <div v-else class="dashboard-card-body">
            <p class="text-sm text-secondary mb-4">
                {{ hasPartner ? 'Criem metas juntos para acompanhar o progresso.' : 'Crie metas para acompanhar o progresso.' }}
            </p>
            <Link :href="route('goals.index', { create: 1 })" class="btn-primary text-sm inline-flex items-center gap-2">
                <ion-icon name="add-outline" class="w-4 h-4" aria-hidden="true"></ion-icon>
                {{ hasPartner ? 'Criar meta' : 'Criar meta' }}
            </Link>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { formatCurrency } from '@/utils/formatters'

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_progress: 0,
            total_current: 0,
            total_target: 0,
            active: 0,
            upcoming: 0,
        }),
    },
    hasPartner: {
        type: Boolean,
        default: false,
    },
})

const predictionText = computed(() => {
    const p = props.stats.total_progress
    const active = props.stats.active || 0
    const upcoming = props.stats.upcoming || 0

    if (p >= 100) {
        return props.hasPartner ? 'Todas as metas ativas foram alcançadas!' : 'Todas as metas ativas foram alcançadas!'
    }
    if (p >= 75) {
        return props.hasPartner ? 'Quase lá! Continuem no ritmo.' : 'Quase lá! Continue no ritmo.'
    }
    if (upcoming > 0) {
        return props.hasPartner
            ? `${upcoming} meta(s) próxima(s) do prazo. Vale acompanhar.`
            : `${upcoming} meta(s) próxima(s) do prazo. Vale acompanhar.`
    }
    if (active > 0) {
        return props.hasPartner
            ? `${active} meta(s) em andamento. Mantenham o foco!`
            : `${active} meta(s) em andamento. Mantenha o foco!`
    }
    return props.hasPartner ? 'Criem metas para acompanhar o progresso.' : 'Crie metas para acompanhar o progresso.'
})
</script>
