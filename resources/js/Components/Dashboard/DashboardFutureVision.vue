<template>
    <div class="panel h-full overflow-hidden">
        <div v-if="stats && stats.active > 0" class="p-4 sm:p-5 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <span class="text-sm text-secondary">Total guardado</span>
                <span class="font-semibold text-surface tabular-nums">{{ formatCurrency(stats.total_current) }}</span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-sm text-secondary">Objetivo total</span>
                <span class="font-semibold text-surface tabular-nums">{{ formatCurrency(stats.total_target) }}</span>
            </div>
            <div>
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-secondary">Progresso médio</span>
                    <span class="font-semibold text-surface">{{ stats.total_progress }}%</span>
                </div>
                <div class="w-full h-2 rounded-full bg-[var(--gray-200)] overflow-hidden">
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
        <div v-else class="empty-state">
            <ion-icon name="flag-outline" aria-hidden="true"></ion-icon>
            <p class="text-sm">
                {{ hasPartner ? 'Criem metas juntos para acompanhar o progresso.' : 'Crie metas para acompanhar o progresso.' }}
            </p>
            <Link :href="route('goals.index', { create: 1 })" class="btn-secondary mt-2">
                <ion-icon name="add-outline" class="w-4 h-4" aria-hidden="true"></ion-icon>
                Criar meta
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
            overdue: 0,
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
    const overdue = props.stats.overdue || 0

    if (p >= 100) {
        return props.hasPartner ? 'Todas as metas ativas foram alcançadas!' : 'Todas as metas ativas foram alcançadas!'
    }
    if (p >= 75) {
        return props.hasPartner ? 'Quase lá! Continuem no ritmo.' : 'Quase lá! Continue no ritmo.'
    }
    if (overdue > 0) {
        return `${overdue} meta(s) com prazo vencido. Vale rever o prazo ou o valor.`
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
