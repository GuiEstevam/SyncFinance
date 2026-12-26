<template>
    <!-- Variante pills: título + linha inteira, acima dos cards de indicadores -->
    <div v-if="variant === 'pills'" class="w-full">
        <h3 class="text-lg font-semibold text-surface mb-3">Ações Rápidas</h3>
        <div class="flex flex-wrap items-stretch gap-2 sm:gap-3 w-full">
            <button
                type="button"
                @click="$emit('create-income')"
                class="quick-action-pill quick-action-pill-success flex-1 min-w-0 inline-flex items-center justify-center gap-2 px-4 py-3 min-h-[44px] rounded-full text-sm font-medium transition-all hover:shadow-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-[var(--background)] focus:ring-[var(--success)]"
            >
                <ion-icon name="add-circle-outline" class="w-5 h-5 flex-shrink-0"></ion-icon>
                <span>Nova Receita</span>
            </button>
            <button
                type="button"
                @click="$emit('create-expense')"
                class="quick-action-pill quick-action-pill-error flex-1 min-w-0 inline-flex items-center justify-center gap-2 px-4 py-3 min-h-[44px] rounded-full text-sm font-medium transition-all hover:shadow-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-[var(--background)] focus:ring-[var(--error)]"
            >
                <ion-icon name="remove-circle-outline" class="w-5 h-5 flex-shrink-0"></ion-icon>
                <span>Nova Despesa</span>
            </button>
            <Link
                :href="route('transactions.index')"
                class="quick-action-pill quick-action-pill-info flex-1 min-w-0 inline-flex items-center justify-center gap-2 px-4 py-3 min-h-[44px] rounded-full text-sm font-medium transition-all hover:shadow-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-[var(--background)] focus:ring-[var(--info)]"
            >
                <ion-icon name="bar-chart-outline" class="w-5 h-5 flex-shrink-0"></ion-icon>
                <span>Relatórios</span>
            </Link>
        </div>
    </div>

    <!-- Variante cards: layout original em card -->
    <div v-else class="bg-surface rounded-xl shadow-sm border border-theme fade-in">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-surface mb-4">Ações Rápidas</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <button @click="$emit('create-income')" class="quick-action-card quick-action-success flex items-center justify-center p-6 rounded-xl transition-all group hover:shadow-xl hover:scale-105 border-2">
                    <div class="text-center">
                        <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-3 transition-colors shadow-lg quick-action-icon-success">
                            <ion-icon name="add-circle-outline" class="w-8 h-8"></ion-icon>
                        </div>
                        <p class="font-bold text-lg quick-action-title-success">Nova Receita</p>
                        <p class="text-xs mt-1 quick-action-subtitle">Adicionar entrada</p>
                    </div>
                </button>
                <button @click="$emit('create-expense')" class="quick-action-card quick-action-error flex items-center justify-center p-6 rounded-xl transition-all group hover:shadow-xl hover:scale-105 border-2">
                    <div class="text-center">
                        <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-3 transition-colors shadow-lg quick-action-icon-error">
                            <ion-icon name="remove-circle-outline" class="w-8 h-8"></ion-icon>
                        </div>
                        <p class="font-bold text-lg quick-action-title-error">Nova Despesa</p>
                        <p class="text-xs mt-1 quick-action-subtitle">Registrar saída</p>
                    </div>
                </button>
                <Link :href="route('transactions.index')" class="quick-action-card quick-action-info flex items-center justify-center p-6 rounded-xl transition-all group hover:shadow-xl hover:scale-105 border-2">
                    <div class="text-center">
                        <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-3 transition-colors shadow-lg quick-action-icon-info">
                            <ion-icon name="bar-chart-outline" class="w-8 h-8"></ion-icon>
                        </div>
                        <p class="font-bold text-lg quick-action-title-info">Relatórios</p>
                        <p class="text-xs mt-1 quick-action-subtitle">Ver análises</p>
                    </div>
                </Link>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
    /** 'pills' = compacto acima dos indicadores; omitir = cards grandes */
    variant: {
        type: String,
        default: 'cards',
        validator: (v) => ['pills', 'cards'].includes(v),
    },
})

defineEmits(['create-income', 'create-expense'])
</script>
