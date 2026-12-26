<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    items: {
        type: Array,
        required: true,
        default: () => [],
    },
});
</script>

<template>
    <nav class="breadcrumb" aria-label="Caminho">
        <ol class="flex flex-wrap items-center">
            <li v-for="(item, index) in items" :key="index" class="flex items-center min-w-0">
                <span v-if="index === items.length - 1" aria-current="page">{{ item.label }}</span>
                <template v-else>
                    <Link v-if="item.url" :href="item.url">{{ item.label }}</Link>
                    <span v-else>{{ item.label }}</span>
                    <span class="separator" aria-hidden="true">/</span>
                </template>
            </li>
        </ol>
    </nav>
</template>
