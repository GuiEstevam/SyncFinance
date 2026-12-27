<script setup>
import Breadcrumb from './Breadcrumb.vue';

defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    /** Mesmo formato do Breadcrumb: [{ label, url? }] */
    breadcrumbs: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <header class="page-header">
        <Breadcrumb v-if="breadcrumbs.length" :items="breadcrumbs" />
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-bold text-surface break-words">{{ title }}</h1>
                <p v-if="subtitle" class="mt-1 text-sm text-secondary">{{ subtitle }}</p>
            </div>
            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-3">
                <slot name="actions" />
            </div>
        </div>
    </header>
</template>
