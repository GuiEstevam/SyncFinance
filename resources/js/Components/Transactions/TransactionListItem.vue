<template>
    <div class="tx-row panel-row">
        <CategoryIcon
            :icon="transaction.category?.icon"
            :color="transaction.category?.color"
            size="sm"
        />
        <div class="min-w-0">
            <h3 class="font-medium text-surface truncate">{{ transaction.description }}</h3>
            <p class="text-sm text-secondary truncate">
                {{ transaction.category?.name }} · {{ formatDate(transaction.date) }}<template v-if="transaction.created_by.id !== userId"> · Por {{ transaction.created_by.name }}</template>
            </p>
        </div>

        <span
            class="tx-row__status inline-flex items-center px-2.5 py-0.5 rounded-full text-xs whitespace-nowrap"
            :class="getStatusClass(transaction.status)"
        >
            {{ getStatusText(transaction.status) }}
            <ion-icon
                v-if="hasPartner && isAutoApproved(transaction)"
                name="flash-outline"
                class="w-3.5 h-3.5 ml-1"
                title="Aprovada automaticamente"
            ></ion-icon>
        </span>

        <p
            class="tx-row__amount font-semibold tabular-nums whitespace-nowrap"
            :class="transaction.type === 'income' ? 'text-income' : 'text-expense'"
        >
            {{ transaction.type === 'income' ? '+' : '−' }}{{ formatCurrency(transaction.amount) }}
        </p>

        <div class="tx-row__actions">
            <button
                v-if="canApprove"
                type="button"
                class="icon-btn icon-btn--success"
                title="Aprovar"
                :aria-label="`Aprovar ${transaction.description}`"
                @click="$emit('approve', transaction.id)"
            >
                <ion-icon name="checkmark-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            </button>

            <button
                v-if="canRequestReview"
                type="button"
                class="icon-btn icon-btn--danger"
                title="Solicitar revisão"
                :aria-label="`Solicitar revisão de ${transaction.description}`"
                @click="$emit('request-review', transaction.id)"
            >
                <ion-icon name="alert-circle-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            </button>

            <button
                type="button"
                class="icon-btn"
                title="Ver detalhes"
                :aria-label="`Ver detalhes de ${transaction.description}`"
                :disabled="loading"
                @click="$emit('show', transaction)"
            >
                <ion-icon name="eye-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            </button>

            <button
                v-if="canEdit"
                type="button"
                class="icon-btn"
                title="Editar"
                :aria-label="`Editar ${transaction.description}`"
                @click="$emit('edit', transaction)"
            >
                <ion-icon name="pencil-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            </button>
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

const canEdit = computed(() => canEditTransaction(props.transaction, props.userId, props.hasPartner));
const canApprove = computed(() =>
    canApproveTransaction(props.transaction, props.userId, props.hasPartner)
);
const canRequestReview = computed(() =>
    canRequestReviewTransaction(props.transaction, props.userId, props.hasPartner)
);
</script>
