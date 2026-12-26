<template>
    <div class="panel h-full flex flex-col overflow-hidden">
        <div class="px-4 sm:px-5 pt-4" :class="{ 'pb-4 border-b border-theme': !hasPartner }">
            <h3 class="text-lg font-semibold text-surface">{{ hasPartner ? 'Movimentações recentes' : 'Suas movimentações' }}</h3>
            <p class="text-sm text-secondary">{{ hasPartner ? 'Suas, do parceiro ou de vocês' : 'Últimas movimentações' }}</p>
        </div>

        <!-- Abas para Transações Recentes -->
        <div v-if="hasPartner" class="px-4 sm:px-5 border-b border-theme flex gap-4 overflow-x-auto" role="group" aria-label="De quem são as movimentações">
            <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                class="tab-btn"
                :aria-pressed="activeRecentTab === tab.id"
                @click="$emit('set-recent-tab', tab.id)"
            >
                <ion-icon :name="tab.icon" class="w-4 h-4 pointer-events-none" aria-hidden="true"></ion-icon>
                {{ tab.label }}
            </button>
        </div>

        <div v-if="transactions.length === 0" class="empty-state flex-1 justify-center">
            <ion-icon name="receipt-outline" aria-hidden="true"></ion-icon>
            <h4 class="text-sm font-semibold text-surface">Nenhuma transação encontrada</h4>
            <p class="text-sm">
                <span v-if="activeRecentTab === 'individual'">Você ainda não tem transações recentes.</span>
                <span v-else-if="activeRecentTab === 'partner'">Seu parceiro ainda não tem transações recentes.</span>
                <span v-else>Nenhuma transação recente encontrada.</span>
            </p>
        </div>
        <div v-else class="flex-1 flex flex-col">
            <button
                v-for="transaction in transactions"
                :key="transaction.id"
                v-memo="[transaction.id, transaction.status, transaction.amount, transaction.description, transaction.date, transaction.category_icon, transaction.category_color, isLoading]"
                type="button"
                @click="$emit('open-transaction', transaction)"
                :disabled="isLoading"
                class="panel-row focus-ring flex-1 w-full flex items-center gap-3 px-4 sm:px-5 py-3 min-h-[44px] text-left disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <CategoryIcon
                    :icon="transaction.category_icon"
                    :color="transaction.category_color"
                    size="sm"
                />
                <span class="flex-1 min-w-0">
                    <span class="block font-medium text-surface truncate">{{ transaction.description }}</span>
                    <span class="block text-sm text-secondary truncate">{{ transaction.category }} · {{ formatDate(transaction.date) }}<template v-if="!transaction.is_own_transaction"> · Por {{ transaction.created_by_name }}</template></span>
                </span>
                <span class="flex flex-col items-end gap-1 flex-shrink-0">
                    <span class="font-semibold tabular-nums whitespace-nowrap" :class="transaction.amount > 0 ? 'text-income' : 'text-expense'">
                        {{ transaction.amount > 0 ? '+' : '−' }}{{ formatCurrency(Math.abs(transaction.amount)) }}
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs whitespace-nowrap" :class="getStatusClass(transaction.status)">
                        {{ transaction.status_label }}
                    </span>
                </span>
            </button>
        </div>

        <div class="p-4 border-t border-theme">
            <Link :href="route('transactions.index')" class="btn-secondary w-full">
                Ver todas as transações
            </Link>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import CategoryIcon from '@/Components/CategoryIcon.vue'
import { formatCurrency, formatDate } from '@/utils/formatters'
import { getStatusClass } from '@/utils/transactionStatus'

defineProps({
    transactions: {
        type: Array,
        required: true,
    },
    activeRecentTab: {
        type: String,
        required: true,
    },
    hasPartner: {
        type: Boolean,
        default: false,
    },
    isLoading: {
        type: Boolean,
        default: false,
    },
})

defineEmits(['set-recent-tab', 'open-transaction'])

const tabs = [
    { id: 'individual', label: 'Suas', icon: 'person-outline' },
    { id: 'partner', label: 'Parceiro', icon: 'people-outline' },
    { id: 'unified', label: 'Todas', icon: 'layers-outline' },
]
</script>
