<template>
    <div class="bg-surface rounded-xl shadow-sm border border-theme fade-in">
        <div class="p-4 sm:p-6 border-b border-theme">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-surface">{{ hasPartner ? 'Metas de vocês' : 'Suas metas' }}</h3>
                    <p class="text-sm text-secondary">{{ hasPartner ? 'Em andamento' : 'Suas metas ativas' }}</p>
                </div>
                <Link
                    v-if="goals && goals.length > 0"
                    :href="route('goals.index')"
                    class="text-sm text-primary hover:text-primary-dark font-medium"
                >
                    Ver todas
                </Link>
            </div>
        </div>
        <div class="p-4 sm:p-6">
            <div v-if="!goals || goals.length === 0" class="text-center py-8">
                <ion-icon name="bookmark-outline" class="w-12 h-12 mx-auto text-secondary opacity-50" aria-hidden="true"></ion-icon>
                <h3 class="mt-3 text-sm font-medium text-surface">{{ hasPartner ? 'Nenhuma meta criada ainda' : 'Nenhuma meta criada ainda' }}</h3>
                <p class="mt-1 text-sm text-secondary">
                    {{ hasPartner ? 'Criem metas juntos para acompanhar o progresso.' : 'Crie metas para acompanhar o progresso.' }}
                </p>
                <Link
                    :href="route('goals.index', { create: 1 })"
                    class="mt-4 btn-primary text-sm inline-flex items-center gap-2"
                >
                    <ion-icon name="add-outline" class="w-4 h-4" aria-hidden="true"></ion-icon>
                    Criar meta
                </Link>
            </div>
            <div v-else class="space-y-4">
                <div
                    v-for="goal in goals"
                    :key="goal.id"
                    v-memo="[goal.id, goal.current_amount, goal.target_amount, goal.progress, goal.color, goal.icon]"
                    class="p-4 min-h-[44px] rounded-lg transition-colors hover:shadow-sm goal-item-bg flex flex-col"
                >
                    <div class="flex items-start space-x-3 mb-3">
                        <div
                            class="w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0 goal-icon-container"
                            :style="{ '--goal-color': goal.color }"
                        >
                            <ion-icon v-if="goalIconName(goal.icon)" :name="goalIconName(goal.icon)" class="w-6 h-6 goal-icon" :style="{ color: goal.color }"></ion-icon>
                            <span v-else-if="goal.icon" class="text-xl">{{ goal.icon }}</span>
                            <ion-icon v-else name="bookmark-outline" class="w-6 h-6 goal-icon" :style="{ color: goal.color }"></ion-icon>
                        </div>
                        <div class="flex-1 min-w-0">
                            <button
                                @click="$emit('open-goal', goal)"
                                class="font-medium text-surface hover:text-primary text-left w-full"
                            >
                                {{ goal.name }}
                            </button>
                            <div class="flex items-center justify-between mt-1">
                                <p class="text-sm text-secondary">
                                    {{ formatCurrency(goal.current_amount) }} / {{ formatCurrency(goal.target_amount) }}
                                </p>
                                <p v-if="goal.target_date" class="text-xs text-secondary">
                                    {{ formatDate(goal.target_date) }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <GoalProgress
                        :current-amount="Number(goal.current_amount)"
                        :target-amount="Number(goal.target_amount)"
                        :show-details="false"
                        size="sm"
                    />
                    <div v-if="goal.progress.upcoming && !goal.progress.achieved" class="mt-2 text-xs text-warning">
                        <ion-icon name="warning-outline" class="w-4 h-4 inline-block mr-1 warning-icon"></ion-icon> Meta próxima do prazo
                    </div>
                    <div v-else-if="goal.progress.eta_months !== null && goal.progress.eta_months > 0 && !goal.progress.achieved" class="mt-2 text-xs text-secondary">
                        <ion-icon name="calendar-outline" class="w-4 h-4 inline-block mr-1" aria-hidden="true"></ion-icon>
                        Previsão: {{ goal.progress.eta_months }} {{ goal.progress.eta_months === 1 ? 'mês' : 'meses' }}
                    </div>
                    <div v-else-if="!goal.progress.achieved && goal.progress.remaining > 0" class="mt-2 text-xs text-secondary">
                        Precisamos de mais dados para estimar
                    </div>
                </div>
            </div>
            <div v-if="goals && goals.length > 0 && goalStatistics && goalStatistics.active > goals.length" class="mt-4 pt-4 border-t border-theme">
                <Link :href="route('goals.index')" class="w-full btn-primary text-sm block text-center">
                    Ver Todas as Metas ({{ goalStatistics.active }})
                </Link>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import GoalProgress from '@/Components/GoalProgress.vue'
import { formatCurrency, formatDate } from '@/utils/formatters'
import { goalIconName } from '@/utils/iconHelper'

const props = defineProps({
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
</script>
