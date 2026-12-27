<script setup>
import { Link } from '@inertiajs/vue3';
import SyncFinanceLogo from '@/Components/SyncFinanceLogo.vue';
</script>

<template>
    <Link :href="'/'" class="inline-flex rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary">
        <SyncFinanceLogo size="large" />
    </Link>
</template>
