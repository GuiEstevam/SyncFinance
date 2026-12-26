<template>
    <div
        v-if="activeTabData.total_pending_transactions > 0"
        class="pending-indicator-subtle bg-surface rounded-xl border border-theme py-4 px-5 flex items-center justify-between gap-4"
    >
        <div class="flex items-center space-x-3 min-w-0">
            <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 pending-indicator-dot">
                <ion-icon name="time-outline" class="w-4 h-4 text-pending"></ion-icon>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-medium text-surface">
                    <span v-if="activeTab === 'individual'">{{ activeTabData.total_pending_transactions }} transação(ões) pendente(s)</span>
                    <span v-else-if="activeTab === 'partner'">{{ activeTabData.total_pending_transactions }} pendente(s) do parceiro</span>
                    <span v-else>{{ activeTabData.total_pending_transactions }} pendente(s)</span>
                </p>
                <p class="text-xs text-secondary mt-0.5">
                    +{{ formatCurrency(activeTabData.pending_income) }} / -{{ formatCurrency(activeTabData.pending_expenses) }}
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3 flex-shrink-0">
            <p class="text-sm font-semibold text-surface tabular-nums">
                {{ formatCurrency(activeTabData.pending_balance) }}
            </p>
            <Link
                :href="route('transactions.index', { status: 'pending' })"
                class="text-xs font-medium text-primary hover:text-primary-dark hover:underline"
            >
                Gerenciar
            </Link>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { formatCurrency } from '@/utils/formatters'

const props = defineProps({
    activeTabData: {
        type: Object,
        required: true,
    },
    activeTab: {
        type: String,
        required: true,
    },
})
</script>
