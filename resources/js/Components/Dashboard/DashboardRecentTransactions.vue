<template>
    <div class="dashboard-recent-transactions bg-surface rounded-xl shadow-sm border border-theme fade-in">
        <div class="p-4 sm:p-6 border-b border-theme">
            <h3 class="text-lg font-semibold text-surface">{{ hasPartner ? 'Movimentações recentes' : 'Suas movimentações' }}</h3>
            <p class="text-sm text-secondary">{{ hasPartner ? 'Suas, do parceiro ou de vocês' : 'Últimas movimentações' }}</p>
        </div>

        <!-- Abas para Transações Recentes -->
        <div v-if="hasPartner" class="px-4 sm:px-6 border-b border-theme overflow-x-auto overflow-y-hidden scroll-smooth">
            <nav class="-mb-px flex space-x-4 sm:space-x-6 min-w-max">
                <button
                    type="button"
                    @click="$emit('set-recent-tab', 'individual')"
                    :class="[
                        activeRecentTab === 'individual'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-secondary hover:text-surface hover:border-theme',
                        'whitespace-nowrap py-1.5 px-1 border-b-2 font-medium text-sm cursor-pointer'
                    ]"
                >
                    <ion-icon name="person-outline" class="recent-tab-icon mr-1 pointer-events-none" :class="activeRecentTab === 'individual' ? 'tab-icon-active' : 'tab-icon-inactive'" aria-hidden="false"></ion-icon> Suas
                </button>
                <button
                    type="button"
                    @click="$emit('set-recent-tab', 'partner')"
                    :class="[
                        activeRecentTab === 'partner'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-secondary hover:text-surface hover:border-theme',
                        'whitespace-nowrap py-1.5 px-1 border-b-2 font-medium text-sm cursor-pointer'
                    ]"
                >
                    <ion-icon name="people-outline" class="recent-tab-icon mr-1 pointer-events-none" :class="activeRecentTab === 'partner' ? 'tab-icon-active' : 'tab-icon-inactive'" aria-hidden="false"></ion-icon> Parceiro
                </button>
                <button
                    type="button"
                    @click="$emit('set-recent-tab', 'unified')"
                    :class="[
                        activeRecentTab === 'unified'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-secondary hover:text-surface hover:border-theme',
                        'whitespace-nowrap py-1.5 px-1 border-b-2 font-medium text-sm cursor-pointer'
                    ]"
                >
                    <ion-icon name="layers-outline" class="recent-tab-icon mr-1 pointer-events-none" :class="activeRecentTab === 'unified' ? 'tab-icon-active' : 'tab-icon-inactive'" aria-hidden="false"></ion-icon> Todas
                </button>
            </nav>
        </div>

        <div class="p-4 sm:p-6">
            <div v-if="transactions.length === 0" class="text-center py-8">
                <svg class="mx-auto h-12 w-12 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-surface">Nenhuma transação encontrada</h3>
                <p class="mt-1 text-sm text-secondary">
                    <span v-if="activeRecentTab === 'individual'">Você ainda não tem transações recentes.</span>
                    <span v-else-if="activeRecentTab === 'partner'">Seu parceiro ainda não tem transações recentes.</span>
                    <span v-else>Nenhuma transação recente encontrada.</span>
                </p>
            </div>
            <div v-else class="space-y-4">
                <button
                    v-for="transaction in transactions"
                    :key="transaction.id"
                    v-memo="[transaction.id, transaction.status, transaction.amount, transaction.description, transaction.date, transaction.category_icon, transaction.category_color]"
                    @click="$emit('open-transaction', transaction)"
                    :disabled="isLoading"
                    class="w-full flex items-center justify-between p-4 min-h-[44px] rounded-lg transition-colors hover:shadow-sm transaction-item-bg text-left disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <div class="flex items-center space-x-3 flex-1">
                        <CategoryIcon
                            :icon="transaction.category_icon"
                            :color="transaction.category_color"
                            size="sm"
                        />
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-surface">{{ transaction.description }}</p>
                            <p class="text-sm text-secondary">{{ transaction.category }} • {{ formatDate(transaction.date) }}</p>
                            <div class="flex items-center space-x-2 mt-1 flex-wrap gap-1">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
                                      :class="{
                                        'badge-success': transaction.status === 'approved',
                                        'badge-warning': transaction.status === 'pending',
                                        'badge-error': transaction.status === 'rejected'
                                      }">
                                    {{ transaction.status_label }}
                                </span>
                                <span v-if="!transaction.is_own_transaction" class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium badge-info">
                                    {{ transaction.created_by_name }}
                                </span>
                            </div>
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
                    Ver Todas as Transações
                </Link>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import CategoryIcon from '@/Components/CategoryIcon.vue'
import { formatCurrency, formatDate } from '@/utils/formatters'

const props = defineProps({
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
</script>
