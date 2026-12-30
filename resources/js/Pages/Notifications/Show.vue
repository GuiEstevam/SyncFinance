<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { notificationLink, notificationTypeLabel } from '@/utils/notificationLink';
import { formatDateTime } from '@/utils/formatters';

const props = defineProps({
    notification: Object,
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard') },
    { label: 'Notificações', url: route('notifications.index') },
    { label: 'Detalhe' },
];

const subtitle = computed(() => [
    notificationTypeLabel(props.notification?.type),
    formatDateTime(props.notification?.created_at),
].filter(Boolean).join(' · '));

const link = computed(() => notificationLink(props.notification));
</script>

<template>
    <AppLayout title="Notificação">
        <Head :title="notification?.title ?? 'Notificação'">
            <meta name="description" content="Detalhe de um aviso." />
        </Head>

        <PageContainer>
            <div class="mx-auto max-w-3xl space-y-6">
                <PageHeader
                    :title="notification?.title ?? 'Notificação'"
                    :subtitle="subtitle"
                    :breadcrumbs="breadcrumbItems"
                />

                <div class="panel p-4 sm:p-6">
                    <p class="text-surface break-words">{{ notification?.message }}</p>
                    <div class="mt-6 flex flex-col sm:flex-row gap-3">
                        <PrimaryButton v-if="link" type="button" @click="router.visit(link)">
                            Ir para o conteúdo
                        </PrimaryButton>
                        <Link :href="route('notifications.index')" class="btn-secondary">
                            Voltar à lista
                        </Link>
                    </div>
                </div>
            </div>
        </PageContainer>
    </AppLayout>
</template>
