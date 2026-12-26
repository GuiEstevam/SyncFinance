<template>
    <div class="flex flex-wrap gap-3" role="group" aria-label="Atalhos">
        <button type="button" class="quick-action-pill quick-action-pill-primary focus-ring" @click="$emit('create')">
            <ion-icon name="swap-vertical-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            Nova transação
        </button>
        <Link :href="route('transactions.index')" class="quick-action-pill quick-action-pill-info focus-ring">
            <ion-icon name="bar-chart-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            Relatórios
        </Link>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineEmits(['create'])
</script>
