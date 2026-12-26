<template>
    <div class="transaction-card">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center space-x-3 sm:space-x-4 flex-1 min-w-0">
                <CategoryIcon
                    :icon="transaction.category?.icon"
                    :color="transaction.category?.color"
                    size="md"
                />
                <div class="flex-1 min-w-0">
                    <h3 class="text-base sm:text-lg font-medium truncate">{{ transaction.description }}</h3>
                    <p class="text-xs sm:text-sm text-secondary truncate">
                        {{ transaction.category?.name }} • {{ formatDate(transaction.date) }}
                        <span
                            v-if="transaction.created_by.id !== userId"
                            class="ml-1 sm:ml-2 inline-flex items-center px-1.5 sm:px-2 py-0.5 rounded-full text-xs font-medium bg-info text-surface opacity-20 whitespace-nowrap"
                        >
                            {{ transaction.created_by.name }}
                        </span>
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-2 sm:gap-4 flex-shrink-0">
                <div class="text-left sm:text-right">
                    <p
                        class="text-base sm:text-lg font-semibold whitespace-nowrap"
                        :class="transaction.type === 'income' ? 'text-success' : 'text-error'"
                    >
                        {{ transaction.type === 'income' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
                    </p>
                    <span
                        class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-xs font-medium mt-1 whitespace-nowrap"
                        :class="getStatusClass(transaction.status)"
                    >
                        {{ getStatusText(transaction.status) }}
                        <ion-icon
                            v-if="isAutoApproved(transaction)"
                            name="flash-outline"
                            class="w-3.5 h-3.5 ml-1"
                            title="Aprovada automaticamente"
                        ></ion-icon>
                    </span>
                </div>

                <div class="flex space-x-1.5 sm:space-x-2 flex-shrink-0">
                    <button
                        type="button"
                        class="action-button edit"
                        title="Ver detalhes"
                        :disabled="loading"
                        @click="$emit('show', transaction)"
                    >
                        <ion-icon name="eye-outline" class="w-4 h-4"></ion-icon>
                    </button>

                    <button
                        v-if="canEdit"
                        type="button"
                        class="action-button edit"
                        title="Editar"
                        @click="$emit('edit', transaction)"
                    >
                        <ion-icon name="pencil-outline" class="w-4 h-4"></ion-icon>
                    </button>

                    <button
                        v-if="canApprove"
                        type="button"
                        class="action-button success"
                        title="Aprovar"
                        @click="$emit('approve', transaction.id)"
                    >
                        <ion-icon name="checkmark-outline" class="w-4 h-4"></ion-icon>
                    </button>

                    <button
                        v-if="canRequestReview"
                        type="button"
                        class="action-button danger"
                        title="Solicitar revisão"
                        @click="$emit('request-review', transaction.id)"
                    >
                        <ion-icon name="alert-circle-outline" class="w-4 h-4"></ion-icon>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import CategoryIcon from '@/Components/CategoryIcon.vue';
import { formatCurrency, formatDate } from '@/utils/formatters';
import {
    getStatusClass,
    getStatusText,
    canEditTransaction,
    canApproveTransaction,
    canRequestReviewTransaction,
    isAutoApproved,
} from '@/utils/transactionStatus';

const props = defineProps({
    transaction: {
        type: Object,
        required: true,
    },
    userId: {
        type: [Number, String],
        required: true,
    },
    hasPartner: {
        type: Boolean,
        default: false,
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['show', 'edit', 'approve', 'request-review']);

const canEdit = computed(() => canEditTransaction(props.transaction, props.userId));
const canApprove = computed(() =>
    canApproveTransaction(props.transaction, props.userId, props.hasPartner)
);
const canRequestReview = computed(() =>
    canRequestReviewTransaction(props.transaction, props.userId, props.hasPartner)
);
</script>

<style scoped>
.transaction-card {
    background-color: var(--surface);
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    padding: 0.75rem;
    transition: box-shadow 0.2s ease;
}

@media (min-width: 640px) {
    .transaction-card {
        padding: 1rem;
    }
}

.transaction-card:hover {
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
}

.action-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1.75rem;
    height: 1.75rem;
    min-width: 1.75rem;
    border-radius: 9999px;
    color: var(--text);
    transition: background-color 0.2s ease;
    flex-shrink: 0;
}

@media (min-width: 640px) {
    .action-button {
        width: 2rem;
        height: 2rem;
        min-width: 2rem;
    }
}

.action-button.edit {
    background-color: var(--info);
}

.action-button.edit:hover {
    opacity: 0.9;
}

.action-button.success {
    background-color: var(--success);
}

.action-button.success:hover {
    opacity: 0.9;
}

.action-button.danger {
    background-color: var(--error);
}

.action-button.danger:hover {
    opacity: 0.9;
}
</style>
