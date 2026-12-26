<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { notificationLink } from '@/utils/notificationLink';
import axios from 'axios';

const props = defineProps({
    unreadCount: {
        type: Number,
        default: 0,
    },
    isOpen: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'mark-read']);

const notifications = ref([]);
const loading = ref(false);

const fetchRecent = () => {
    if (!props.isOpen) return;
    loading.value = true;
    axios.get(route('notifications.recent'), { params: { limit: 10 } })
        .then(({ data }) => {
            notifications.value = data.notifications || [];
        })
        .catch(() => {
            notifications.value = [];
        })
        .finally(() => {
            loading.value = false;
        });
};

watch(() => props.isOpen, (open) => {
    if (open) fetchRecent();
});

const markAsRead = (notificationId) => {
    axios.patch(route('notifications.mark-read', notificationId))
        .then(() => {
            emit('mark-read');
            notifications.value = notifications.value.filter(n => n.id !== notificationId);
        })
        .catch(() => {});
};

const formatDate = (dateStr) => {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    const now = new Date();
    const diffMs = now - d;
    const diffMins = Math.floor(diffMs / 60000);
    if (diffMins < 1) return 'Agora';
    if (diffMins < 60) return `${diffMins} min atrás`;
    const diffHours = Math.floor(diffMins / 60);
    if (diffHours < 24) return `${diffHours}h atrás`;
    const diffDays = Math.floor(diffHours / 24);
    if (diffDays < 7) return `${diffDays}d atrás`;
    return d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
};
</script>

<template>
    <div
        v-show="isOpen"
        class="absolute right-0 mt-2 w-96 max-h-[80vh] bg-surface rounded-md shadow-lg border border-theme z-[99999] overflow-hidden flex flex-col"
    >
        <div class="px-4 py-3 border-b border-theme flex justify-between items-center">
            <span class="text-sm font-medium text-surface">Notificações</span>
            <Link
                :href="route('notifications.index')"
                class="text-xs text-primary hover:underline"
                @click="emit('close')"
            >
                Ver todas
            </Link>
        </div>
        <div class="overflow-y-auto flex-1 min-h-0">
            <div v-if="loading" class="p-4 text-center text-secondary text-sm">
                Carregando...
            </div>
            <div v-else-if="!notifications.length" class="p-4 text-center text-secondary text-sm">
                Nenhuma notificação nova
            </div>
            <template v-else>
                <button
                    v-for="n in notifications"
                    :key="n.id"
                    type="button"
                    class="w-full text-left px-4 py-3 hover:bg-gray-100 dark:hover:bg-gray-700 border-b border-theme last:border-b-0 transition"
                    @click="markAsRead(n.id); emit('close'); router.visit(notificationLink(n) || route('notifications.index'))"
                >
                    <p class="text-sm font-medium text-surface truncate">{{ n.title }}</p>
                    <p class="text-xs text-secondary mt-0.5 line-clamp-2">{{ n.message }}</p>
                    <p class="text-xs text-secondary mt-1">{{ formatDate(n.created_at) }}</p>
                </button>
            </template>
        </div>
    </div>
</template>
