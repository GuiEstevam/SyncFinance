<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { notificationLink } from '@/utils/notificationLink';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    notifications: Object,
    unreadCount: Number,
    filter: String,
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard'), icon: 'home' },
    { label: 'Notificações', url: '#', icon: 'notifications' },
];

const currentFilter = ref(props.filter || 'all');
const loadingMarkAll = ref(false);
const loadingId = ref(null);

const typeLabels = {
    transaction_created: 'Nova transação',
    transaction_approved: 'Transação aprovada',
    transaction_rejected: 'Transação recusada',
    transaction_corrected: 'Transação corrigida',
    transaction_review_requested: 'Revisão solicitada',
    comment_created: 'Novo comentário',
    goal_upcoming: 'Meta próxima do prazo',
    goal_achieved: 'Meta atingida',
};

const applyFilter = (filter) => {
    currentFilter.value = filter;
    router.get(route('notifications.index'), { filter }, { preserveState: true });
};

const markAsRead = (notificationId, thenNavigateTo = null) => {
    loadingId.value = notificationId;
    // A rota responde em JSON, que o router do Inertia não aceita
    axios.patch(route('notifications.mark-read', notificationId))
        .then(() => (thenNavigateTo ? router.visit(thenNavigateTo) : router.reload()))
        .catch(() => window.showToast('Erro ao marcar a notificação como lida.', 'error'))
        .finally(() => { loadingId.value = null; });
};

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
            if (typeof window !== 'undefined' && window.showToast) {
                window.showToast('Todas as notificações foram marcadas como lidas.', 'success');
            }
            router.reload();
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            if (typeof window !== 'undefined' && window.showToast) {
                window.showToast('Erro ao marcar notificações como lidas.', 'error');
            }
        },
        onFinish: () => { loadingMarkAll.value = false; },
    });
};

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

const notificationsList = computed(() => props.notifications?.data ?? []);
const hasNotifications = computed(() => notificationsList.value.length > 0);
const paginator = computed(() => props.notifications);
</script>

<template>
    <AppLayout title="Notificações">
        <Head title="Notificações" />

        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <Breadcrumb :items="breadcrumbItems" />

                <div class="mt-8">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                        <div>
                            <h1 class="text-3xl font-bold text-surface">
                                Notificações
                            </h1>
                            <p class="mt-1 text-sm text-secondary">
                                {{ unreadCount > 0 ? `${unreadCount} não lida(s)` : 'Todas lidas' }}
                            </p>
                        </div>
                        <PrimaryButton
                            v-if="unreadCount > 0"
                            type="button"
                            :disabled="loadingMarkAll"
                            @click="markAllAsRead"
                        >
                            <span v-if="loadingMarkAll" class="inline-flex items-center">
                                <svg class="animate-spin -ml-1 mr-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Salvando...
                            </span>
                            <span v-else>Marcar todas como lidas</span>
                        </PrimaryButton>
                    </div>

                    <!-- Filtros -->
                    <div class="mt-6 flex gap-2 border-b border-theme">
                        <button
                            type="button"
                            :class="[
                                'px-4 py-2 text-sm font-medium rounded-t transition',
                                currentFilter === 'all'
                                    ? 'bg-primary text-white'
                                    : 'text-surface hover:bg-gray-100 dark:hover:bg-gray-700'
                            ]"
                            @click="applyFilter('all')"
                        >
                            Todas
                        </button>
                        <button
                            type="button"
                            :class="[
                                'px-4 py-2 text-sm font-medium rounded-t transition',
                                currentFilter === 'unread'
                                    ? 'bg-primary text-white'
                                    : 'text-surface hover:bg-gray-100 dark:hover:bg-gray-700'
                            ]"
                            @click="applyFilter('unread')"
                        >
                            Não lidas
                        </button>
                    </div>

                    <!-- Lista -->
                    <div class="mt-4 bg-surface rounded-lg border border-theme shadow-sm overflow-hidden">
                        <div v-if="!hasNotifications" class="p-12 text-center text-secondary">
                            <ion-icon name="notifications-outline" class="w-12 h-12 mx-auto mb-4 opacity-50"></ion-icon>
                            <p>Nenhuma notificação.</p>
                        </div>
                        <ul v-else class="divide-y divide-theme">
                            <li
                                v-for="n in notificationsList"
                                :key="n.id"
                                :class="[
                                    'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 p-4 transition',
                                    n.read_at ? 'bg-surface' : 'bg-gray-50 dark:bg-gray-800/50'
                                ]"
                            >
                                <div
                                    :class="['flex-1 min-w-0', loadingId === n.id ? 'opacity-70 pointer-events-none' : 'cursor-pointer']"
                                    @click="handleNotificationClick(n)"
                                >
                                    <p class="text-sm font-medium text-surface truncate">
                                        {{ n.title }}
                                    </p>
                                    <p class="text-xs text-secondary mt-0.5 line-clamp-2">
                                        {{ n.message }}
                                    </p>
                                    <p class="text-xs text-secondary mt-1">
                                        {{ formatDate(n.created_at) }}
                                        <span v-if="n.type" class="ml-2">· {{ typeLabels[n.type] || n.type }}</span>
                                    </p>
                                </div>
                                <button
                                    v-if="!n.read_at"
                                    type="button"
                                    :disabled="loadingId === n.id"
                                    class="text-xs text-primary hover:underline flex-shrink-0 disabled:opacity-50"
                                    @click.prevent="markAsRead(n.id)"
                                >
                                    {{ loadingId === n.id ? 'Salvando...' : 'Marcar como lida' }}
                                </button>
                            </li>
                        </ul>

                        <!-- Paginação -->
                        <div
                            v-if="paginator && paginator.last_page > 1"
                            class="px-4 py-3 border-t border-theme flex items-center justify-between"
                        >
                            <p class="text-sm text-secondary">
                                Página {{ paginator.current_page }} de {{ paginator.last_page }}
                            </p>
                            <div class="flex gap-2">
                                <Link
                                    v-if="paginator.prev_page_url"
                                    :href="paginator.prev_page_url"
                                    class="px-3 py-1 text-sm text-primary hover:underline"
                                >
                                    Anterior
                                </Link>
                                <Link
                                    v-if="paginator.next_page_url"
                                    :href="paginator.next_page_url"
                                    class="px-3 py-1 text-sm text-primary hover:underline"
                                >
                                    Próxima
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
