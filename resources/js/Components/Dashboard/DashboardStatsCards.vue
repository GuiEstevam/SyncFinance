<template>
    <div class="panel stat-panel">
        <div>
            <p class="text-sm font-medium text-secondary">{{ balanceLabel }}</p>
            <p class="stat-hero text-surface">{{ formatCurrency(activeTabData.real_balance) }}</p>
        </div>
        <div>
            <p class="text-sm font-medium text-secondary">Projetado</p>
            <p class="stat-value text-surface">{{ formatCurrency(activeTabData.projected_balance) }}</p>
        </div>
        <div>
            <p class="text-sm font-medium text-secondary">Receitas</p>
            <p class="stat-value text-income">+{{ formatCurrency(activeTabData.approved_income) }}</p>
        </div>
        <div>
            <p class="text-sm font-medium text-secondary">Despesas</p>
            <p class="stat-value text-expense">−{{ formatCurrency(activeTabData.approved_expenses) }}</p>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'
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
    hasPartner: {
        type: Boolean,
        default: false,
    },
})

const balanceLabel = computed(() => {
    if (!props.hasPartner) return 'Seu saldo'
    if (props.activeTab === 'partner') return 'Saldo do parceiro'
    if (props.activeTab === 'unified') return 'Saldo de vocês'
    return 'Seu saldo'
})
</script>
