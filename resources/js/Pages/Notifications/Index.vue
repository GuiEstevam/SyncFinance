<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { notificationLink, notificationTypeLabel } from '@/utils/notificationLink';
import { formatDateTime } from '@/utils/formatters';

const props = defineProps({
    notifications: Object,
    unreadCount: Number,
    filter: String,
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard') },
    { label: 'Notificações' },
];

const filters = [
    { id: 'all', label: 'Todas' },
    { id: 'unread', label: 'Não lidas' },
];

const isFiltering = ref(false);
const loadingMarkAll = ref(false);
const loadingId = ref(null);

const applyFilter = (filter) => {
    router.get(route('notifications.index'), { filter }, {
        preserveState: true,
        onStart: () => { isFiltering.value = true; },
        onFinish: () => { isFiltering.value = false; },
    });
};

const markAsRead = (notificationId, thenNavigateTo = null) => {
    loadingId.value = notificationId;
    // A rota responde em JSON, que o router do Inertia não aceita
    axios.patch(route('notifications.mark-read', notificationId))
        .then(() => (thenNavigateTo ? router.visit(thenNavigateTo) : router.reload()))
        .catch(() => window.showToast('Erro ao marcar a notificação como lida.', 'error'))
        .finally(() => { loadingId.value = null; });
};

// Aviso lido e sem destino não tem o que fazer no clique
const isActionable = (n) => !n.read_at || Boolean(notificationLink(n));

const handleNotificationClick = (n) => {
    const link = notificationLink(n);
    if (!n.read_at) {
        markAsRead(n.id, link || undefined);
    } else if (link) {
        router.visit(link);
    }
};

const markAllAsRead = () => {
    loadingMarkAll.value = true;
    router.patch(route('notifications.mark-all-read'), {}, {
        preserveScroll: true,
        onSuccess: () => {
            window.showToast('Todas as notificações foram marcadas como lidas.', 'success');
            router.reload();
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao marcar notificações como lidas.', 'error');
        },
        onFinish: () => { loadingMarkAll.value = false; },
    });
};

const notificationsList = computed(() => props.notifications?.data ?? []);
const paginator = computed(() => props.notifications);
</script>

<template>
    <AppLayout title="Notificações">
        <Head title="Notificações">
            <meta name="description" content="Avisos sobre transações, comentários e metas." />
        </Head>

        <PageContainer>
            <PageHeader
                title="Notificações"
                :subtitle="unreadCount > 0 ? `${unreadCount} ${unreadCount === 1 ? 'não lida' : 'não lidas'}` : 'Todas lidas'"
                :breadcrumbs="breadcrumbItems"
            >
                <template v-if="unreadCount > 0" #actions>
                    <PrimaryButton
                        type="button"
                        class="w-full sm:w-auto"
                        :disabled="loadingMarkAll"
                        @click="markAllAsRead"
                    >
                        {{ loadingMarkAll ? 'Salvando...' : 'Marcar todas como lidas' }}
                    </PrimaryButton>
                </template>
            </PageHeader>

            <div class="flex gap-4 border-b border-theme" role="group" aria-label="Filtrar notificações">
                <button
                    v-for="option in filters"
                    :key="option.id"
                    type="button"
                    class="tab-btn"
                    :aria-pressed="filter === option.id"
                    @click="applyFilter(option.id)"
                >
                    {{ option.label }}
                </button>
            </div>

            <p v-if="isFiltering" role="status" class="text-sm text-secondary">Carregando...</p>

            <div class="panel overflow-hidden" :aria-busy="isFiltering">
                <div v-if="notificationsList.length === 0" class="empty-state">
                    <ion-icon name="notifications-outline" aria-hidden="true"></ion-icon>
                    <h2 class="text-lg font-semibold text-surface">
                        {{ filter === 'unread' ? 'Nenhuma notificação não lida' : 'Nenhuma notificação' }}
                    </h2>
                    <p class="text-sm">Os avisos sobre transações e metas aparecem aqui.</p>
                </div>

                <ul v-else>
                    <li
                        v-for="n in notificationsList"
                        :key="n.id"
                        class="panel-row flex flex-col sm:flex-row sm:items-center gap-x-4"
                    >
                        <component
                            :is="isActionable(n) ? 'button' : 'div'"
                            :type="isActionable(n) ? 'button' : undefined"
                            :disabled="isActionable(n) ? loadingId !== null : undefined"
                            class="focus-ring flex flex-1 min-w-0 items-start gap-3 rounded-md p-4 text-left focus-visible:!-outline-offset-2"
                            @click="isActionable(n) && handleNotificationClick(n)"
                        >
                            <!-- Ponto e peso do título marcam a não lida além da cor -->
                            <span class="mt-1.5 h-2.5 w-2.5 flex-shrink-0 rounded-full" :class="{ 'bg-primary': !n.read_at }" aria-hidden="true"></span>
                            <span class="block min-w-0 break-words">
                                <span class="block text-sm text-surface" :class="n.read_at ? 'font-medium' : 'font-bold'">
                                    <span v-if="!n.read_at" class="sr-only">Não lida: </span>
                                    {{ n.title }}
                                </span>
                                <span class="mt-0.5 block text-sm text-secondary line-clamp-2">{{ n.message }}</span>
                                <span class="mt-1 block text-xs text-secondary tabular-nums">
                                    {{ formatDateTime(n.created_at) }}
                                    <template v-if="n.type">· {{ notificationTypeLabel(n.type) }}</template>
                                </span>
                            </span>
                        </component>
                        <button
                            v-if="!n.read_at"
                            type="button"
                            class="focus-ring link-theme mb-2 ml-9 min-h-[40px] self-start rounded-md text-sm disabled:opacity-50 sm:mb-0 sm:ml-0 sm:mr-4 sm:self-center"
                            :disabled="loadingId !== null"
                            :aria-label="`Marcar como lida: ${n.title}`"
                            @click="markAsRead(n.id)"
                        >
                            {{ loadingId === n.id ? 'Salvando...' : 'Marcar como lida' }}
                        </button>
                    </li>
                </ul>

                <nav
                    v-if="paginator && paginator.last_page > 1"
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-theme px-4 py-3"
                    aria-label="Paginação"
                >
                    <p class="text-sm text-secondary">
                        Página {{ paginator.current_page }} de {{ paginator.last_page }}
                    </p>
                    <div class="flex gap-2">
                        <Link v-if="paginator.prev_page_url" :href="paginator.prev_page_url" class="btn-secondary">
                            Anterior
                        </Link>
                        <Link v-if="paginator.next_page_url" :href="paginator.next_page_url" class="btn-secondary">
                            Próxima
                        </Link>
                    </div>
                </nav>
            </div>
        </PageContainer>
    </AppLayout>
</template>
