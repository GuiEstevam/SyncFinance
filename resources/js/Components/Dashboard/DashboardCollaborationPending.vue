<template>
    <div
        v-if="pendingForApproval && pendingForApproval.length > 0"
        class="dashboard-card fade-in"
    >
        <div class="dashboard-card-header">
            <h3 class="text-lg font-semibold text-surface">Pendências para alinhar</h3>
            <p class="text-sm text-secondary">{{ hasPartner ? 'Aguardando aprovação de vocês' : 'Para revisar e alinhar' }}</p>
        </div>
        <div class="dashboard-card-body">
            <div class="space-y-4">
                <button
                    v-for="transaction in pendingForApproval"
                    :key="transaction.id"
                    type="button"
                    @click="$emit('open-transaction', transaction)"
                    :disabled="isLoading"
                    class="pending-approval-card w-full flex items-center justify-between p-4 min-h-[44px] rounded-lg transition-colors text-left disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <div class="flex items-center space-x-3 flex-1 min-w-0">
                        <CategoryIcon
                            :icon="transaction.category_icon"
                            :color="transaction.category_color"
                            size="sm"
                        />
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-surface">{{ transaction.description }}</p>
                            <p class="text-sm text-secondary">{{ transaction.category }} • {{ formatDate(transaction.date) }}</p>
                            <p class="text-xs text-pending font-medium">Por: {{ transaction.created_by_name }}</p>
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <p class="font-semibold" :class="transaction.amount > 0 ? 'text-success' : 'text-error'">
                            {{ transaction.amount > 0 ? '+' : '' }}{{ formatCurrency(Math.abs(transaction.amount)) }}
                        </p>
                    </div>
                </button>
            </div>
            <div class="mt-4 pt-4 border-t border-theme">
                <Link :href="route('transactions.index')" class="w-full btn-primary text-sm block text-center">
                    Revisar e alinhar
                </Link>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import CategoryIcon from '@/Components/CategoryIcon.vue'
import { formatCurrency, formatDate } from '@/utils/formatters'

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
