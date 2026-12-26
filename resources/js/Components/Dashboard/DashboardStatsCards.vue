<template>
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-5 stat-cards-grid">
        <!-- Saldo Real -->
        <article class="stat-card stat-card--primary">
            <div class="flex items-center gap-3 mb-3">
                <div class="stat-card-icon stat-card-icon-primary" aria-hidden="true">
                    <ion-icon name="checkmark-circle-outline"></ion-icon>
                </div>
                <p class="text-xs font-medium uppercase tracking-wide text-secondary">Saldo Real</p>
            </div>
            <p class="stat-card-value text-primary">{{ formatCurrency(activeTabData.real_balance) }}</p>
            <p class="text-xs text-secondary mt-1.5">
                <span v-if="activeTab === 'individual'">Suas transações aprovadas</span>
                <span v-else-if="activeTab === 'partner'">Transações do parceiro</span>
                <span v-else>De vocês dois</span>
            </p>
        </article>

        <!-- Saldo Projetado -->
        <article class="stat-card stat-card--info">
            <div class="flex items-center gap-3 mb-3">
                <div class="stat-card-icon stat-card-icon-info" aria-hidden="true">
                    <ion-icon name="trending-up-outline"></ion-icon>
                </div>
                <p class="text-xs font-medium uppercase tracking-wide text-secondary">Saldo Projetado</p>
            </div>
            <p class="stat-card-value text-info">{{ formatCurrency(activeTabData.projected_balance) }}</p>
            <p class="text-xs text-secondary mt-1.5">
                <span v-if="activeTab === 'individual'">+ suas pendentes</span>
                <span v-else-if="activeTab === 'partner'">+ pendentes do parceiro</span>
                <span v-else>+ pendentes de vocês</span>
            </p>
        </article>

        <!-- Receitas -->
        <article class="stat-card stat-card--success">
            <div class="flex items-center gap-3 mb-3">
                <div class="stat-card-icon stat-card-icon-success" aria-hidden="true">
                    <ion-icon name="cash-outline"></ion-icon>
                </div>
                <p class="text-xs font-medium uppercase tracking-wide text-secondary">Receitas</p>
            </div>
            <p class="stat-card-value text-success">{{ formatCurrency(activeTabData.approved_income) }}</p>
            <p class="text-xs text-secondary mt-1.5">
                <span v-if="activeTab === 'individual'">Suas receitas</span>
                <span v-else-if="activeTab === 'partner'">Receitas do parceiro</span>
                <span v-else>Receitas de vocês</span>
            </p>
        </article>

        <!-- Despesas -->
        <article class="stat-card stat-card--error">
            <div class="flex items-center gap-3 mb-3">
                <div class="stat-card-icon stat-card-icon-error" aria-hidden="true">
                    <ion-icon name="card-outline"></ion-icon>
                </div>
                <p class="text-xs font-medium uppercase tracking-wide text-secondary">Despesas</p>
            </div>
            <p class="stat-card-value text-error">{{ formatCurrency(activeTabData.approved_expenses) }}</p>
            <p class="text-xs text-secondary mt-1.5">
                <span v-if="activeTab === 'individual'">Suas despesas</span>
                <span v-else-if="activeTab === 'partner'">Despesas do parceiro</span>
                <span v-else>Despesas de vocês</span>
            </p>
        </article>
    </div>
</template>

<script setup>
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
