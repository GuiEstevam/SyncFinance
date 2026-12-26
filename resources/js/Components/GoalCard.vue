<script setup>
import { computed } from 'vue';
import { formatCurrency, formatDate } from '@/utils/formatters';
import { goalIconName } from '@/utils/iconHelper';
import GoalProgress from '@/Components/GoalProgress.vue';

const props = defineProps({
    goal: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['show', 'edit']);

const handleShow = (event) => {
    emit('show', props.goal);
};

const handleEdit = (event) => {
    event?.stopPropagation?.();
    emit('edit', props.goal);
};

const statusClasses = computed(() => {
    const classes = {
        active: 'bg-green-100 text-green-700 border-2 border-green-300 dark:bg-green-900/30 dark:text-green-400 dark:border-green-600',
        paused: 'bg-yellow-100 text-yellow-700 border-2 border-yellow-300 dark:bg-yellow-900/30 dark:text-yellow-400 dark:border-yellow-600',
        completed: 'bg-blue-100 text-blue-700 border-2 border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-600',
        cancelled: 'bg-gray-100 text-gray-700 border-2 border-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600',
    };
    return classes[props.goal.status] || classes.active;
});

const statusText = computed(() => {
    const texts = {
        active: 'Ativa',
        paused: 'Pausada',
        completed: 'Concluída',
        cancelled: 'Cancelada',
    };
    return texts[props.goal.status] || 'Ativa';
});

const priorityClasses = computed(() => {
    const classes = {
        high: 'bg-red-100 text-red-700 border-2 border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-600',
        medium: 'bg-yellow-100 text-yellow-700 border-2 border-yellow-300 dark:bg-yellow-900/30 dark:text-yellow-400 dark:border-yellow-600',
        low: 'bg-gray-100 text-gray-700 border-2 border-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600',
    };
    return classes[props.goal.priority] || classes.medium;
});

const priorityText = computed(() => {
    const texts = {
        high: 'Alta',
        medium: 'Média',
        low: 'Baixa',
    };
    return texts[props.goal.priority] || 'Média';
});

const isUpcoming = computed(() => {
    return props.goal.progress?.upcoming || false;
});

const isOverdue = computed(() => {
    return props.goal.progress?.overdue || false;
});

const isAchieved = computed(() => {
    return props.goal.progress?.achieved || false;
});
</script>

<template>
    <div 
        @click="handleShow"
        class="goal-card bg-surface border border-theme rounded-lg p-6 hover:shadow-md transition-shadow duration-200 cursor-pointer"
    >
        <div class="flex items-start justify-between mb-4">
            <div class="flex items-center space-x-3 flex-1">
                <div
                    class="w-14 h-14 rounded-full flex items-center justify-center flex-shrink-0 goal-icon-container"
                    :style="{ '--goal-color': goal.color }"
                >
                    <ion-icon v-if="goalIconName(goal.icon)" :name="goalIconName(goal.icon)" class="w-7 h-7 goal-icon" :style="{ color: goal.color }"></ion-icon>
                    <span v-else-if="goal.icon" class="text-2xl">{{ goal.icon }}</span>
                    <ion-icon v-else name="bookmark-outline" class="w-7 h-7 goal-icon" :style="{ color: goal.color }"></ion-icon>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-lg font-semibold text-surface hover:text-primary transition-colors">
                        {{ goal.name }}
                    </h3>
                    <p v-if="goal.description" class="text-sm text-secondary mt-1 line-clamp-2">
                        {{ goal.description }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Progresso -->
        <div class="mb-4">
            <GoalProgress
                :current-amount="Number(goal.current_amount)"
                :target-amount="Number(goal.target_amount)"
                :show-details="true"
                size="md"
            />
        </div>

        <!-- Informações -->
        <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
                <p class="text-xs text-secondary mb-1">Valor Alvo</p>
                <p class="text-sm font-semibold text-surface">
                    {{ formatCurrency(goal.target_amount) }}
                </p>
            </div>
            <div>
                <p class="text-xs text-secondary mb-1">Atual</p>
                <p class="text-sm font-semibold text-surface">
                    {{ formatCurrency(goal.current_amount) }}
                </p>
            </div>
        </div>

        <!-- Status e Prioridade -->
        <div class="flex items-center gap-2 flex-wrap mb-4">
            <span
                class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap"
                :class="statusClasses"
                :title="statusText"
            >
                <ion-icon 
                    name="checkmark-circle-outline" 
                    class="w-4 h-4 mr-1.5"
                ></ion-icon>
                <span>{{ statusText }}</span>
            </span>
            <span
                class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap"
                :class="priorityClasses"
                :title="priorityText"
            >
                <ion-icon 
                    name="flag-outline" 
                    class="w-4 h-4 mr-1.5"
                ></ion-icon>
                <span>{{ priorityText }}</span>
            </span>
        </div>

        <!-- Data Alvo -->
        <div v-if="goal.target_date" class="mb-4">
            <p class="text-xs text-secondary mb-1">Data Alvo</p>
            <p class="text-sm text-surface">
                {{ formatDate(goal.target_date) }}
            </p>
            <div v-if="(isOverdue || isUpcoming) && !isAchieved" class="mt-2 px-3 py-2 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 rounded-lg">
                <p class="text-xs text-yellow-700 dark:text-yellow-400 font-medium flex items-center gap-1.5">
                    <ion-icon name="warning" class="w-4 h-4 flex-shrink-0"></ion-icon>
                    <span>{{ isOverdue ? 'Prazo vencido' : 'Meta próxima do prazo' }}</span>
                </p>
            </div>
        </div>

        <!-- Previsão (ETA) -->
        <div v-if="!isAchieved && goal.progress?.remaining > 0" class="mb-4">
            <p v-if="goal.progress?.eta_months != null && goal.progress.eta_months > 0" class="text-xs text-secondary flex items-center gap-1.5">
                <ion-icon name="calendar-outline" class="w-4 h-4" aria-hidden="true"></ion-icon>
                Previsão: {{ goal.progress.eta_months }} {{ goal.progress.eta_months === 1 ? 'mês' : 'meses' }}
            </p>
            <p v-else class="text-xs text-secondary">
                Precisamos de mais dados para estimar
            </p>
        </div>

        <!-- Ações -->
        <div class="flex items-center justify-end pt-4 border-t border-theme" @click.stop>
            <button
                v-if="goal.status === 'active'"
                @click="handleEdit"
                type="button"
                class="px-4 py-2 text-sm btn-action-secondary transition-colors"
            >
                Editar
            </button>
        </div>
    </div>
</template>
