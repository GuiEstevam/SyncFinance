<template>
    <nav
        class="dashboard-bottom-bar fixed bottom-0 left-0 right-0 md:hidden z-[9999] bg-surface border-t border-theme shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.1)]"
        role="navigation"
        aria-label="Ações rápidas"
    >
        <div class="flex items-stretch justify-around gap-1 sm:gap-2 py-3 dashboard-bottom-bar-inner">
            <button
                type="button"
                @click="$emit('create-income')"
                class="dashboard-bottom-bar__item flex-1 min-w-0 flex flex-col items-center justify-center gap-1 py-2 px-3 min-h-[44px] rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-[var(--background)] focus:ring-[var(--success)] quick-action-pill-success"
                aria-label="Nova receita"
            >
                <ion-icon name="add-circle-outline" class="w-6 h-6 flex-shrink-0" aria-hidden="true"></ion-icon>
                <span class="text-xs font-medium">Receita</span>
            </button>
            <button
                type="button"
                @click="$emit('create-expense')"
                class="dashboard-bottom-bar__item flex-1 min-w-0 flex flex-col items-center justify-center gap-1 py-2 px-3 min-h-[44px] rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-[var(--background)] focus:ring-[var(--error)] quick-action-pill-error"
                aria-label="Nova despesa"
            >
                <ion-icon name="remove-circle-outline" class="w-6 h-6 flex-shrink-0" aria-hidden="true"></ion-icon>
                <span class="text-xs font-medium">Despesa</span>
            </button>
            <Link
                :href="route('transactions.index')"
                class="dashboard-bottom-bar__item flex-1 min-w-0 flex flex-col items-center justify-center gap-1 py-2 px-3 min-h-[44px] rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-[var(--background)] focus:ring-[var(--info)] quick-action-pill-info"
                aria-label="Ver transações"
            >
                <ion-icon name="list-outline" class="w-6 h-6 flex-shrink-0" aria-hidden="true"></ion-icon>
                <span class="text-xs font-medium">Transações</span>
            </Link>
        </div>
    </nav>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineEmits(['create-income', 'create-expense'])
</script>
