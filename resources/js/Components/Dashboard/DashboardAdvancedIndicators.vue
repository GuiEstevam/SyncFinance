<template>
    <div class="panel">
        <div v-if="!compact" class="p-4 sm:px-5 border-b border-theme">
            <h3 class="text-lg font-semibold text-surface">{{ hasPartner ? 'Indicadores de vocês' : 'Seus indicadores' }}</h3>
            <p class="text-sm text-secondary">{{ hasPartner ? 'Crescimento e tendências de vocês' : 'Crescimento e tendências' }}</p>
        </div>
        <dl class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-[var(--border)]">
            <div v-for="item in indicators" :key="item.label" class="p-4 sm:px-5">
                <dt class="text-sm font-medium text-secondary">{{ item.label }}</dt>
                <dd class="stat-value" :class="item.good ? 'text-success' : 'text-error'">
                    {{ item.value >= 0 ? '+' : '' }}{{ formatNumber(item.value, 1) }}%
                </dd>
                <dd class="text-xs text-secondary">{{ item.hint }}</dd>
            </div>
        </dl>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { formatNumber } from '@/utils/formatters'

const props = defineProps({
    activeTabData: {
        type: Object,
        required: true,
    },
    hasPartner: {
        type: Boolean,
        default: false,
    },
    /** Quando true, oculta o cabeçalho do card (usado dentro da seção "Números do período") */
    compact: {
        type: Boolean,
        default: false,
    },
})

const indicators = computed(() => {
    const growth = props.activeTabData.monthly_growth ?? 0
    const income = props.activeTabData.income_trend ?? 0
    const expense = props.activeTabData.expense_trend ?? 0

    return [
        { label: 'Crescimento mensal', value: growth, good: growth >= 0, hint: 'vs mês anterior' },
        { label: 'Tendência das receitas', value: income, good: income >= 0, hint: 'últimos 3 meses' },
        // Despesa caindo é boa notícia
        { label: 'Tendência das despesas', value: expense, good: expense <= 0, hint: 'últimos 3 meses' },
    ]
})
</script>
