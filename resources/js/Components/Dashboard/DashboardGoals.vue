<template>
    <div class="panel h-full flex flex-col overflow-hidden">
        <div class="p-4 sm:px-5 border-b border-theme flex items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-semibold text-surface">{{ hasPartner ? 'Metas de vocês' : 'Suas metas' }}</h3>
                <p class="text-sm text-secondary">{{ hasPartner ? 'Em andamento' : 'Suas metas ativas' }}</p>
            </div>
            <Link
                v-if="goals && goals.length > 0"
                :href="route('goals.index')"
                class="link-theme focus-ring inline-flex items-center min-h-[44px] text-sm"
            >
                Ver todas
            </Link>
        </div>
        <div v-if="!goals || goals.length === 0" class="empty-state flex-1 justify-center">
            <ion-icon name="flag-outline" aria-hidden="true"></ion-icon>
            <h4 class="text-sm font-semibold text-surface">Nenhuma meta criada ainda</h4>
            <p class="text-sm">
                {{ hasPartner ? 'Criem metas juntos para acompanhar o progresso.' : 'Crie metas para acompanhar o progresso.' }}
            </p>
            <Link :href="route('goals.index', { create: 1 })" class="btn-primary mt-2">
                <ion-icon name="add-outline" class="w-4 h-4" aria-hidden="true"></ion-icon>
                Criar meta
            </Link>
        </div>
        <div v-else class="flex-1 flex flex-col">
            <button
                v-for="goal in goals"
                :key="goal.id"
                type="button"
                class="panel-row focus-ring flex-1 w-full grid grid-cols-[3.5rem_minmax(0,1fr)_auto] items-center gap-3 px-4 sm:px-5 py-4 text-left"
                @click="$emit('open-goal', goal)"
            >
                <span class="relative block w-14 h-14" aria-hidden="true">
                    <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90" fill="none" stroke="var(--primary)">
                        <circle cx="50" cy="50" r="47" stroke-width="2" />
                        <circle cx="50" cy="50" r="33" stroke-width="2" />
                        <circle
                            v-if="progressOf(goal) > 0"
                            cx="50"
                            cy="50"
                            r="40"
                            stroke-width="14"
                            pathLength="100"
                            :stroke-dasharray="`${progressOf(goal)} 100`"
                        />
                    </svg>
                    <span class="category-icon-container absolute inset-0 flex items-center justify-center" :style="{ '--cat': goal.color }">
                        <ion-icon v-if="goalIconName(goal.icon)" :name="goalIconName(goal.icon)" class="w-5 h-5"></ion-icon>
                        <span v-else-if="goal.icon" class="text-base leading-none">{{ goal.icon }}</span>
                        <ion-icon v-else name="bookmark-outline" class="w-5 h-5"></ion-icon>
                    </span>
                </span>
                <span class="min-w-0">
                    <span class="block font-semibold text-surface break-words">{{ goal.name }}</span>
                    <span class="block text-sm text-secondary">
                        {{ formatCurrency(goal.current_amount) }} de {{ formatCurrency(goal.target_amount) }}<template v-if="goal.target_date"> · até {{ formatDate(goal.target_date) }}</template>
                    </span>
                    <span v-if="(goal.progress.overdue || goal.progress.upcoming) && !goal.progress.achieved" class="block text-xs font-medium text-warning mt-1">
                        <ion-icon name="warning-outline" class="w-4 h-4 inline-block align-middle mr-1" aria-hidden="true"></ion-icon>{{ goal.progress.overdue ? 'Prazo vencido' : 'Meta próxima do prazo' }}
                    </span>
                    <span v-else-if="goal.progress.eta_months !== null && goal.progress.eta_months > 0 && !goal.progress.achieved" class="block text-xs text-secondary mt-1">
                        Previsão: {{ goal.progress.eta_months }} {{ goal.progress.eta_months === 1 ? 'mês' : 'meses' }}
                    </span>
                    <span v-else-if="!goal.progress.achieved && goal.progress.remaining > 0" class="block text-xs text-secondary mt-1">
                        Precisamos de mais dados para estimar
                    </span>
                </span>
                <span class="font-semibold text-surface tabular-nums" :class="isDone(goal) ? 'text-sm' : 'text-xl'">
                    {{ isDone(goal) ? 'Concluída' : `${Math.floor(progressOf(goal))}%` }}
                </span>
            </button>
        </div>
        <div v-if="goals && goals.length > 0 && goalStatistics && goalStatistics.active > goals.length" class="p-4 border-t border-theme">
            <Link :href="route('goals.index')" class="btn-secondary w-full">
                Ver todas as metas ({{ goalStatistics.active }})
            </Link>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { formatCurrency, formatDate } from '@/utils/formatters'
import { goalIconName } from '@/utils/iconHelper'

defineProps({
    goals: {
        type: Array,
        default: () => [],
    },
    goalStatistics: {
        type: Object,
        required: false,
    },
    hasPartner: {
        type: Boolean,
        default: false,
    },
})

defineEmits(['open-goal'])

const progressOf = (goal) => {
    const target = Number(goal.target_amount)
    if (target <= 0) return 0
    return Math.min(100, (Number(goal.current_amount) / target) * 100)
}

const isDone = (goal) => Boolean(goal.progress?.achieved) || progressOf(goal) >= 100
</script>
