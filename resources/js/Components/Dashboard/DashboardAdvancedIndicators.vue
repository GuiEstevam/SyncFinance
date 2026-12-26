<template>
    <div class="bg-surface rounded-xl shadow-sm border border-theme fade-in">
        <div v-if="!compact" class="p-4 sm:p-6 border-b border-theme">
            <h3 class="text-lg font-semibold text-surface">{{ hasPartner ? 'Indicadores de vocês' : 'Seus indicadores' }}</h3>
            <p class="text-sm text-secondary">{{ hasPartner ? 'Crescimento e tendências de vocês' : 'Crescimento e tendências' }}</p>
        </div>
        <div class="p-4 sm:p-6" :class="{ 'pt-4': compact }">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
                <!-- Crescimento Mensal -->
                <div class="text-center">
                    <div class="advanced-indicator-icon advanced-indicator-icon-info">
                        <ion-icon name="trending-up-outline"></ion-icon>
                    </div>
                    <h4 class="font-semibold text-surface">Crescimento Mensal</h4>
                    <p class="text-2xl font-bold" :class="(activeTabData.monthly_growth ?? 0) >= 0 ? 'text-success' : 'text-error'">
                        {{ (activeTabData.monthly_growth ?? 0) >= 0 ? '+' : '' }}{{ ((activeTabData.monthly_growth ?? 0)).toFixed(1) }}%
                    </p>
                    <p class="text-sm text-secondary">vs mês anterior</p>
                </div>

                <!-- Tendência de Receitas -->
                <div class="text-center">
                    <div class="advanced-indicator-icon advanced-indicator-icon-success">
                        <ion-icon name="arrow-up-circle-outline"></ion-icon>
                    </div>
                    <h4 class="font-semibold text-surface">Tendência Receitas</h4>
                    <p class="text-2xl font-bold" :class="(activeTabData.income_trend ?? 0) >= 0 ? 'text-success' : 'text-error'">
                        {{ (activeTabData.income_trend ?? 0) >= 0 ? '+' : '' }}{{ ((activeTabData.income_trend ?? 0)).toFixed(1) }}%
                    </p>
                    <p class="text-sm text-secondary">últimos 3 meses</p>
                </div>

                <!-- Tendência de Despesas -->
                <div class="text-center">
                    <div class="advanced-indicator-icon advanced-indicator-icon-error">
                        <ion-icon name="arrow-down-circle-outline"></ion-icon>
                    </div>
                    <h4 class="font-semibold text-surface">Tendência Despesas</h4>
                    <p class="text-2xl font-bold" :class="(activeTabData.expense_trend ?? 0) <= 0 ? 'text-success' : 'text-error'">
                        {{ (activeTabData.expense_trend ?? 0) >= 0 ? '+' : '' }}{{ ((activeTabData.expense_trend ?? 0)).toFixed(1) }}%
                    </p>
                    <p class="text-sm text-secondary">últimos 3 meses</p>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
defineProps({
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
</script>
