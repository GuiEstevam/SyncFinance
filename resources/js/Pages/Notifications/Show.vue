<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { notificationLink } from '@/utils/notificationLink';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    notification: Object,
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard'), icon: 'home' },
    { label: 'Notificações', url: route('notifications.index'), icon: 'notifications' },
    { label: 'Detalhe', url: '#', icon: 'information-circle' },
];

const formatDate = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const goToLink = () => {
    const link = notificationLink(props.notification);
    if (link) router.visit(link);
};
</script>

<template>
    <AppLayout title="Notificação">
        <Head :title="notification?.title ?? 'Notificação'" />

        <div class="py-8">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <Breadcrumb :items="breadcrumbItems" />

                <div class="mt-8 bg-surface rounded-lg border border-theme shadow-sm p-6">
                    <h1 class="text-xl font-bold text-surface">
                        {{ notification?.title }}
                    </h1>
                    <p class="mt-2 text-secondary">
                        {{ notification?.message }}
                    </p>
                    <p class="mt-4 text-sm text-secondary">
                        {{ formatDate(notification?.created_at) }}
                    </p>
                    <div class="mt-6 flex gap-3">
                        <PrimaryButton
                            v-if="notificationLink(notification)"
                            type="button"
                            @click="goToLink"
                        >
                            Ir para o conteúdo
                        </PrimaryButton>
                        <Link
                            :href="route('notifications.index')"
                            class="inline-flex items-center px-4 py-2 border border-theme rounded-md text-sm font-medium text-surface hover:bg-gray-50 dark:hover:bg-gray-700"
                        >
                            Voltar à lista
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
