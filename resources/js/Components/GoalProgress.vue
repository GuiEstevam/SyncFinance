<script setup>
import { computed } from 'vue';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
    currentAmount: {
        type: Number,
        required: true,
    },
    targetAmount: {
        type: Number,
        required: true,
    },
    showDetails: {
        type: Boolean,
        default: true,
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    },
});

const progressPercentage = computed(() => {
    if (props.targetAmount <= 0) {
        return 0;
    }
    return Math.min(100, (props.currentAmount / props.targetAmount) * 100);
});

const remainingAmount = computed(() => {
    return Math.max(0, props.targetAmount - props.currentAmount);
});

const heightClasses = {
    sm: 'h-2',
    md: 'h-3',
    lg: 'h-4',
};
</script>

<template>
    <div class="goal-progress">
        <div v-if="showDetails" class="flex items-center justify-between mb-2">
            <div class="flex items-center space-x-2">
                <span class="text-sm font-medium text-surface">
                    Progresso
                </span>
                <span class="text-sm font-bold" :class="progressPercentage >= 100 ? 'text-success' : 'text-primary'">
                    {{ Math.round(progressPercentage) }}%
                </span>
            </div>
            <div class="text-sm text-secondary">
                {{ formatCurrency(currentAmount) }} / {{ formatCurrency(targetAmount) }}
            </div>
        </div>

        <div class="w-full bg-gray-200 rounded-full overflow-hidden" :class="heightClasses[size]">
            <div
                class="transition-all duration-500 rounded-full"
                :class="[
                    heightClasses[size],
                    progressPercentage >= 100 
                        ? 'bg-success' 
                        : progressPercentage >= 75 
                        ? 'bg-primary' 
                        : progressPercentage >= 50 
                        ? 'bg-warning' 
                        : 'bg-error'
                ]"
                :style="{ width: `${progressPercentage}%` }"
            ></div>
        </div>

        <div v-if="showDetails && remainingAmount > 0" class="mt-2 text-xs text-secondary">
            Faltam {{ formatCurrency(remainingAmount) }} para atingir a meta
        </div>
    </div>
</template>
