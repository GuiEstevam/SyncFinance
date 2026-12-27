<script setup>
import { computed } from 'vue';
import { formatCurrency, formatDate } from '@/utils/formatters';
import { goalBadges, goalPercentage, isGoalOpen, priorityText } from '@/utils/goalStatus';
import GoalProgress from '@/Components/GoalProgress.vue';

const props = defineProps({
    goal: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['show', 'edit']);

const badges = computed(() => goalBadges(props.goal));
const percentage = computed(() => goalPercentage(props.goal));
const stopped = computed(() => ['paused', 'cancelled'].includes(props.goal.status));

// Só meta ativa recebe contribuição, então só ela tem previsão
const eta = computed(() => {
    const progress = props.goal.progress;
    if (!progress || progress.achieved || !(progress.remaining > 0) || props.goal.status !== 'active') return '';
    if (!(progress.eta_months > 0)) return 'Precisamos de mais dados para estimar';
    return `Previsão: ${progress.eta_months} ${progress.eta_months === 1 ? 'mês' : 'meses'}`;
});
</script>

<template>
    <article class="panel goal-card relative flex flex-col p-4 sm:p-5" :class="{ 'goal-card--stopped': stopped }">
        <div class="grid grid-cols-[3.5rem_minmax(0,1fr)_auto] items-center gap-3">
            <GoalProgress :goal="goal" />
            <div class="min-w-0">
                <h2 class="text-base font-semibold text-surface break-words">
                    <!-- O botão do nome cobre o card inteiro -->
                    <button type="button" class="goal-card-open text-left" @click="emit('show', goal)">
                        {{ goal.name }}
                    </button>
                </h2>
                <p class="text-sm text-secondary tabular-nums">
                    <span class="font-semibold text-surface">{{ formatCurrency(goal.current_amount) }}</span>
                    de {{ formatCurrency(goal.target_amount) }}
                </p>
            </div>
            <strong class="text-xl font-bold text-surface tabular-nums">{{ percentage }}%</strong>
        </div>

        <p v-if="goal.progress?.remaining > 0" class="mt-3 text-sm text-secondary">
            Faltam {{ formatCurrency(goal.progress.remaining) }} para atingir a meta
        </p>

        <p v-if="goal.description" class="mt-3 text-sm text-secondary line-clamp-2 break-words">
            {{ goal.description }}
        </p>

        <ul class="mt-3 flex flex-wrap gap-2">
            <li
                v-for="badge in badges"
                :key="badge.key"
                class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs"
                :class="badge.class"
            >
                <ion-icon :name="badge.icon" class="h-4 w-4" aria-hidden="true"></ion-icon>
                {{ badge.text }}
            </li>
        </ul>

        <div class="mt-auto pt-3">
            <dl class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
                <div v-if="goal.target_date" class="flex gap-1.5">
                    <dt class="text-secondary">Prazo</dt>
                    <dd class="font-medium text-surface tabular-nums">{{ formatDate(goal.target_date) }}</dd>
                </div>
                <div class="flex items-center gap-1.5 text-secondary">
                    <dt class="sr-only">Prioridade</dt>
                    <dd class="inline-flex items-center gap-1">
                        <ion-icon name="flag-outline" class="h-4 w-4" aria-hidden="true"></ion-icon>
                        {{ priorityText(goal.priority) }}
                    </dd>
                </div>
            </dl>
            <p v-if="eta" class="mt-1 text-xs text-secondary">{{ eta }}</p>

            <div v-if="isGoalOpen(goal)" class="mt-3 flex justify-end border-t border-theme pt-3">
                <button
                    type="button"
                    class="btn-secondary relative z-10"
                    :aria-label="`Editar meta ${goal.name}`"
                    @click="emit('edit', goal)"
                >
                    <ion-icon name="create-outline" class="h-4 w-4" aria-hidden="true"></ion-icon>
                    Editar
                </button>
            </div>
        </div>
    </article>
</template>
