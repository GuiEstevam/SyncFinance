<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';

defineProps({
    policy: String,
});
</script>

<template>
    <Head title="Política de Privacidade" />

    <div class="min-h-screen flex flex-col items-center px-4 py-6 sm:py-10 bg-background">
        <AuthenticationCardLogo />

        <main class="panel w-full max-w-3xl mt-6 p-5 sm:p-8 overflow-x-auto break-words">
            <div class="prose prose-theme max-w-none" v-html="policy" />
        </main>
    </div>
</template>
