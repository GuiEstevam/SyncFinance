<script setup>
import { Head, router } from '@inertiajs/vue3';
import UnifiedNavbar from '@/Components/UnifiedNavbar.vue';
import Banner from '@/Components/Banner.vue';

defineProps({
    title: String,
});

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div>
        <Head :title="title" />

        <Banner />

        <div class="min-h-screen">
            <!-- Navbar Unificada -->
            <UnifiedNavbar 
                :can-login="true" 
                :can-register="true" 
                :user="$page.props.auth.user"
                :unread-notifications-count="$page.props.unreadNotificationsCount ?? 0"
            />

            <!-- Page Heading -->
            <header v-if="$slots.header" class="bg-surface shadow border-b border-theme">
                <div class="max-w-screen-2xl mx-auto py-4 sm:py-6 px-4 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>

        <!-- Container Global de Toasts -->
        <div id="toast-container" class="global-toast-container"></div>
    </div>
</template>
