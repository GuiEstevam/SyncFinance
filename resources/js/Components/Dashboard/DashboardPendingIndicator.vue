<template>
    <div
        v-if="activeTabData.total_pending_transactions > 0"
        class="panel mt-4 py-3 px-5 flex flex-wrap items-center justify-between gap-3"
    >
        <div class="flex items-center gap-3 min-w-0">
            <ion-icon name="time-outline" class="w-5 h-5 text-pending flex-shrink-0" aria-hidden="true"></ion-icon>
            <div class="min-w-0">
                <p class="text-sm font-medium text-surface">
                    <span v-if="activeTab === 'individual'">{{ activeTabData.total_pending_transactions }} transação(ões) pendente(s)</span>
                    <span v-else-if="activeTab === 'partner'">{{ activeTabData.total_pending_transactions }} pendente(s) do parceiro</span>
                    <span v-else>{{ activeTabData.total_pending_transactions }} pendente(s)</span>
                </p>
                <p class="text-xs text-secondary mt-0.5 tabular-nums">
                    Receitas +{{ formatCurrency(activeTabData.pending_income) }} · Despesas −{{ formatCurrency(activeTabData.pending_expenses) }}
                </p>
            </div>
        </div>
        <div class="flex items-center gap-4 flex-shrink-0">
            <p class="text-sm font-semibold text-surface tabular-nums">
                {{ formatCurrency(activeTabData.pending_balance) }}
            </p>
            <Link
                :href="route('transactions.index', { status: 'pending' })"
                class="link-theme focus-ring inline-flex items-center min-h-[44px] text-sm"
            >
                Gerenciar
            </Link>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { formatCurrency } from '@/utils/formatters'

defineProps({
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
