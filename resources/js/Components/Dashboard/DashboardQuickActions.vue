<template>
    <div class="flex flex-wrap gap-3" role="group" aria-label="Atalhos">
        <button type="button" class="quick-action-pill quick-action-pill-income focus-ring" @click="$emit('create-income')">
            <ion-icon name="arrow-down-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            Nova receita
        </button>
        <button type="button" class="quick-action-pill quick-action-pill-expense focus-ring" @click="$emit('create-expense')">
            <ion-icon name="arrow-up-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            Nova despesa
        </button>
        <Link :href="route('transactions.index')" class="quick-action-pill quick-action-pill-info focus-ring">
            <ion-icon name="bar-chart-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            Relatórios
        </Link>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineEmits(['create-income', 'create-expense'])
</script>
