<template>
    <div
        v-if="transactions.data.length > 0 && transactions.links?.length"
        class="border-t border-theme p-4"
    >
        <div class="flex flex-col gap-4" role="navigation" aria-label="Paginação">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <label for="per-page" class="text-sm font-medium text-secondary">Itens por página:</label>
                    <select
                        id="per-page"
                        :value="perPage"
                        class="input-theme min-h-[44px] text-sm py-1.5 pl-3 pr-8"
                        @change="$emit('per-page-change', Number($event.target.value))"
                    >
                        <option :value="10">10</option>
                        <option :value="20">20</option>
                        <option :value="50">50</option>
                        <option :value="100">100</option>
                    </select>
                </div>
                <p class="text-sm text-surface">
                    Mostrando <span class="font-semibold">{{ transactions.from }}</span>
                    até <span class="font-semibold">{{ transactions.to }}</span>
                    de <span class="font-semibold">{{ transactions.total }}</span> resultados
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 sm:hidden">
                <Link
                    v-if="transactions.prev_page_url"
                    :href="transactions.prev_page_url"
                    class="btn-secondary inline-flex items-center justify-center px-4 py-2 text-sm"
                >
                    <ion-icon name="chevron-back-outline" class="w-4 h-4 mr-1"></ion-icon>
                    Anterior
                </Link>
                <span v-else class="btn-secondary opacity-50 cursor-not-allowed inline-flex items-center justify-center px-4 py-2 text-sm">
                    <ion-icon name="chevron-back-outline" class="w-4 h-4 mr-1"></ion-icon>
                    Anterior
                </span>

                <span class="text-sm font-medium text-surface">
                    Página {{ transactions.current_page }} de {{ transactions.last_page }}
                </span>

                <Link
                    v-if="transactions.next_page_url"
                    :href="transactions.next_page_url"
                    class="btn-secondary inline-flex items-center justify-center px-4 py-2 text-sm"
                >
                    Próximo
                    <ion-icon name="chevron-forward-outline" class="w-4 h-4 ml-1"></ion-icon>
                </Link>
                <span v-else class="btn-secondary opacity-50 cursor-not-allowed inline-flex items-center justify-center px-4 py-2 text-sm">
                    Próximo
                    <ion-icon name="chevron-forward-outline" class="w-4 h-4 ml-1"></ion-icon>
                </span>
            </div>

            <div class="hidden sm:flex sm:items-center sm:justify-center">
                <div class="flex flex-wrap items-center justify-center gap-1">
                    <Link
                        v-if="transactions.current_page > 1"
                        :href="buildPageUrl(1)"
                        class="pagination-nav-btn"
                        title="Primeira página"
                    >
                        <ion-icon name="chevron-back-outline" class="w-4 h-4"></ion-icon>
                        <ion-icon name="chevron-back-outline" class="w-4 h-4 -ml-2"></ion-icon>
                    </Link>

                    <Link
                        v-if="transactions.prev_page_url"
                        :href="transactions.prev_page_url"
                        class="pagination-nav-btn"
                        title="Página anterior"
                    >
                        <ion-icon name="chevron-back-outline" class="w-4 h-4"></ion-icon>
                    </Link>
                    <span v-else class="pagination-nav-btn pagination-nav-btn--disabled" title="Página anterior">
                        <ion-icon name="chevron-back-outline" class="w-4 h-4"></ion-icon>
                    </span>

                    <template v-for="link in links" :key="link.label">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="pagination-page-btn"
                            :class="link.active ? 'pagination-page-btn--active' : ''"
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="pagination-page-btn pagination-page-btn--disabled"
                            v-html="link.label"
                        />
                    </template>

                    <Link
                        v-if="transactions.next_page_url"
                        :href="transactions.next_page_url"
                        class="pagination-nav-btn"
                        title="Próxima página"
                    >
                        <ion-icon name="chevron-forward-outline" class="w-4 h-4"></ion-icon>
                    </Link>
                    <span v-else class="pagination-nav-btn pagination-nav-btn--disabled" title="Próxima página">
                        <ion-icon name="chevron-forward-outline" class="w-4 h-4"></ion-icon>
                    </span>

                    <Link
                        v-if="transactions.current_page < transactions.last_page"
                        :href="buildPageUrl(transactions.last_page)"
                        class="pagination-nav-btn"
                        title="Última página"
                    >
                        <ion-icon name="chevron-forward-outline" class="w-4 h-4"></ion-icon>
                        <ion-icon name="chevron-forward-outline" class="w-4 h-4 -ml-2"></ion-icon>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    transactions: {
        type: Object,
        required: true,
    },
    links: {
        type: Array,
        default: () => [],
    },
    perPage: {
        type: Number,
        default: 10,
    },
    buildPageUrl: {
        type: Function,
        required: true,
    },
});

defineEmits(['per-page-change']);
</script>

<style scoped>
.pagination-nav-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.5rem 0.625rem;
    font-size: 0.875rem;
    font-weight: 500;
    border-radius: 0.5rem;
    border: 1px solid var(--border);
    background-color: var(--surface);
    color: var(--text-secondary);
    transition: background-color 0.2s ease;
}

.pagination-nav-btn:hover,
.pagination-page-btn:not(.pagination-page-btn--active):hover {
    background-color: var(--gray-50);
    color: var(--text);
}

.pagination-nav-btn:focus-visible,
.pagination-page-btn:focus-visible {
    outline: 2px solid var(--primary);
    outline-offset: 2px;
}

.pagination-nav-btn--disabled {
    background-color: var(--gray-100);
    cursor: not-allowed;
    opacity: 0.5;
}

.pagination-page-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 2.5rem;
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    font-weight: 500;
    border-radius: 0.5rem;
    border: 1px solid var(--border);
    background-color: var(--surface);
    color: var(--text-secondary);
    transition: background-color 0.2s ease;
}

.pagination-page-btn--active {
    border-color: var(--primary);
    background-color: var(--primary);
    color: var(--surface);
    font-weight: 600;
}

.pagination-page-btn--disabled {
    background-color: var(--gray-100);
    cursor: not-allowed;
}
</style>
