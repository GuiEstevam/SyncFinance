<script setup>
import { computed } from 'vue';
import { outlineIconName } from '@/utils/iconHelper';
import { goalPercentage } from '@/utils/goalStatus';

/**
 * Anel de progresso da meta (GoalCard.md): cheio é o que foi guardado, vazado é o que falta.
 * Meta concluída tem o anel cheio, mesmo sem atingir o valor; pausada ou cancelada, contorno tracejado.
 * O número fica por conta de quem usa e sempre reflete o valor guardado.
 */
const props = defineProps({
    goal: {
        type: Object,
        required: true,
    },
    size: {
        type: String,
        default: 'md', // md, lg
    },
});

const percentage = computed(() => goalPercentage(props.goal));
const completed = computed(() => props.goal.status === 'completed');
const filled = computed(() => (completed.value ? 100 : percentage.value));
const stopped = computed(() => ['paused', 'cancelled'].includes(props.goal.status));
</script>

<template>
    <span
        class="relative block shrink-0"
        :class="size === 'lg' ? 'h-16 w-16 sm:h-24 sm:w-24' : 'h-14 w-14'"
        role="img"
        :aria-label="`${completed ? 'Concluída, ' : ''}${percentage}% guardado`"
    >
        <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90" fill="none" stroke="var(--primary)" aria-hidden="true">
            <circle cx="50" cy="50" r="47" stroke-width="2" pathLength="100" :stroke-dasharray="stopped ? '3 2' : undefined" />
            <circle cx="50" cy="50" r="33" stroke-width="2" pathLength="100" :stroke-dasharray="stopped ? '3 2' : undefined" />
            <circle
                v-if="filled > 0"
                cx="50"
                cy="50"
                r="40"
                stroke-width="14"
                pathLength="100"
                :stroke-dasharray="`${filled} 100`"
            />
        </svg>
        <span class="goal-ring-icon absolute inset-0 flex items-center justify-center" :style="{ '--goal': goal.color }" aria-hidden="true">
            <ion-icon :name="outlineIconName(goal.icon) || 'bookmark-outline'" :class="size === 'lg' ? 'h-7 w-7' : 'h-5 w-5'"></ion-icon>
        </span>
    </span>
</template>
