<template>
    <section
        v-if="pendingForApproval && pendingForApproval.length > 0"
        class="panel p-4 sm:p-5"
        aria-labelledby="pending-approval-title"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h2 id="pending-approval-title" class="text-lg font-semibold text-surface">Pendências para alinhar</h2>
                <p class="text-sm text-secondary">Aguardando aprovação ou correção</p>
            </div>
            <Link :href="route('transactions.index')" class="btn-secondary">
                Revisar e alinhar
            </Link>
        </div>
        <div class="grid gap-3 grid-cols-[repeat(auto-fit,minmax(min(100%,18rem),1fr))]">
            <button
                v-for="transaction in pendingForApproval"
                :key="transaction.id"
                type="button"
                @click="$emit('open-transaction', transaction)"
                :disabled="isLoading"
                class="pending-approval-card focus-ring w-full flex items-center gap-3 px-4 py-3 min-h-[44px] text-left disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <CategoryIcon
                    :icon="transaction.category_icon"
                    :color="transaction.category_color"
                    size="sm"
                />
                <span class="flex-1 min-w-0">
                    <span class="block font-semibold truncate">{{ transaction.description }}</span>
                    <span class="block text-xs font-medium truncate">{{ situation(transaction) }}</span>
                </span>
                <span class="flex-shrink-0 font-semibold tabular-nums whitespace-nowrap">
                    {{ transaction.amount > 0 ? '+' : '−' }}{{ formatCurrency(Math.abs(transaction.amount)) }}
                </span>
            </button>
        </div>
    </section>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import CategoryIcon from '@/Components/CategoryIcon.vue'
import { formatCurrency, formatDate } from '@/utils/formatters'

const situation = (transaction) => {
    if (transaction.status !== 'under_review') {
        return `${transaction.created_by_name} lançou em ${formatDate(transaction.date)}`
    }
    return transaction.is_own_transaction
        ? `${transaction.reviewed_by_name} pediu revisão`
        : 'Você pediu revisão'
}

defineProps({
    pendingForApproval: {
        type: Array,
        default: () => [],
    },
    isLoading: {
        type: Boolean,
        default: false,
    },
    hasPartner: {
        type: Boolean,
        default: false,
    },
})

defineEmits(['open-transaction'])
</script>
