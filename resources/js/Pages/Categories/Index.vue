<script setup>
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import CategoryIcon from '@/Components/CategoryIcon.vue';
import CategoryBadges from '@/Components/CategoryBadges.vue';

const props = defineProps({
    categories: {
        type: Object,
        required: true,
    },
    canCreate: {
        type: Boolean,
        default: false,
    },
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard') },
    { label: 'Categorias' },
];

const sections = computed(() => [
    {
        type: 'income',
        title: 'Receitas',
        icon: 'trending-up-outline',
        iconClass: 'text-income',
        items: props.categories.income,
        empty: 'Nenhuma categoria de receita',
    },
    {
        type: 'expense',
        title: 'Despesas',
        icon: 'trending-down-outline',
        iconClass: 'text-expense',
        items: props.categories.expense,
        empty: 'Nenhuma categoria de despesa',
    },
]);

const showDeleteModal = ref(false);
const categoryToDelete = ref(null);
const isSending = ref(false);

const sendingOptions = {
    preserveScroll: true,
    onStart: () => { isSending.value = true; },
    onFinish: () => { isSending.value = false; },
};

const deleteCategory = (category) => {
    categoryToDelete.value = category;
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    if (categoryToDelete.value) {
        router.delete(route('categories.destroy', categoryToDelete.value.id), {
            ...sendingOptions,
            onSuccess: () => {
                window.showToast('Categoria excluída com sucesso!', 'success');
            },
            onError: (errors) => {
                if (errors.http_error) return; // app.js já avisou
                window.showToast('Erro ao excluir categoria', 'error');
            },
        });
    }
    showDeleteModal.value = false;
};

const toggleCategory = (category) => {
    const message = category.is_active ? 'Categoria desativada com sucesso!' : 'Categoria reativada com sucesso!';

    router.patch(route('categories.toggle', category.id), {}, {
        ...sendingOptions,
        onSuccess: () => window.showToast(message, 'success'),
    });
};
</script>

<template>
    <AppLayout title="Categorias">
        <PageContainer>
            <PageHeader
                title="Categorias"
                subtitle="Organizem as receitas e despesas de vocês"
                :breadcrumbs="breadcrumbItems"
            >
                <template v-if="canCreate" #actions>
                    <Link :href="route('categories.create')" class="btn-primary w-full sm:w-auto">
                        <ion-icon name="add-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                        Nova categoria
                    </Link>
                </template>
            </PageHeader>

            <p class="sr-only" role="status">{{ isSending ? 'Salvando...' : '' }}</p>

            <div class="panel overflow-hidden" :aria-busy="isSending">
                <section
                    v-for="section in sections"
                    :key="section.type"
                    class="border-t border-theme first:border-t-0"
                    :aria-labelledby="`categories-${section.type}`"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-theme px-4 py-4 sm:px-5">
                        <h2 :id="`categories-${section.type}`" class="flex items-center gap-2 text-lg font-semibold text-surface">
                            <ion-icon :name="section.icon" class="h-5 w-5" :class="section.iconClass" aria-hidden="true"></ion-icon>
                            {{ section.title }}
                        </h2>
                        <span class="text-sm text-secondary">
                            {{ section.items.length }} {{ section.items.length === 1 ? 'categoria' : 'categorias' }}
                        </span>
                    </div>

                    <ul v-if="section.items.length > 0">
                        <li
                            v-for="category in section.items"
                            :key="category.id"
                            class="panel-row flex flex-col gap-2 px-4 py-3 sm:px-5 md:flex-row md:items-center md:gap-4"
                        >
                            <Link
                                :href="route('categories.show', category.id)"
                                class="focus-ring flex min-h-[44px] min-w-0 flex-1 items-center gap-3 rounded-md"
                            >
                                <CategoryIcon :icon="category.icon" :color="category.color" size="sm" />
                                <span class="min-w-0">
                                    <span
                                        class="block break-words text-[15px] font-semibold"
                                        :class="category.is_active ? 'text-surface' : 'text-secondary'"
                                    >
                                        {{ category.name }}
                                    </span>
                                    <span v-if="category.description" class="block break-words text-sm text-secondary">
                                        {{ category.description }}
                                    </span>
                                </span>
                            </Link>

                            <div class="flex flex-wrap items-center justify-between gap-2 pl-12 md:flex-nowrap md:pl-0">
                                <CategoryBadges
                                    class="md:w-56 md:justify-end"
                                    :is-custom="category.is_custom"
                                    :partner-name="category.partner_name"
                                    :is-active="category.is_active"
                                />
                                <div class="ml-auto flex justify-end gap-1 md:w-32">
                                    <template v-if="category.can_edit">
                                        <Link
                                            :href="route('categories.edit', category.id)"
                                            class="icon-btn"
                                            :aria-label="`Editar ${category.name}`"
                                            title="Editar"
                                        >
                                            <ion-icon name="create-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                                        </Link>
                                        <button
                                            type="button"
                                            class="icon-btn"
                                            :disabled="isSending"
                                            :aria-label="`${category.is_active ? 'Desativar' : 'Reativar'} ${category.name}`"
                                            :title="category.is_active ? 'Desativar' : 'Reativar'"
                                            @click="toggleCategory(category)"
                                        >
                                            <ion-icon :name="category.is_active ? 'pause-outline' : 'play-outline'" class="h-5 w-5" aria-hidden="true"></ion-icon>
                                        </button>
                                        <button
                                            type="button"
                                            class="icon-btn icon-btn--danger"
                                            :disabled="isSending"
                                            :aria-label="`Excluir ${category.name}`"
                                            title="Excluir"
                                            @click="deleteCategory(category)"
                                        >
                                            <ion-icon name="trash-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <div v-else class="empty-state">
                        <ion-icon name="pricetag-outline" aria-hidden="true"></ion-icon>
                        <h3 class="text-base font-semibold text-surface">{{ section.empty }}</h3>
                        <Link v-if="canCreate" :href="route('categories.create')" class="btn-secondary mt-2">
                            <ion-icon name="add-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                            Criar categoria
                        </Link>
                    </div>
                </section>
            </div>
        </PageContainer>

        <ConfirmationModal :show="showDeleteModal" @close="showDeleteModal = false">
            <template #title>
                Excluir categoria
            </template>
            <template #content>
                <template v-if="categoryToDelete">
                    Tem certeza que deseja excluir a categoria "{{ categoryToDelete.name }}"? Esta ação não pode ser desfeita.
                </template>
            </template>
            <template #footer>
                <button type="button" class="btn-secondary mr-3" @click="showDeleteModal = false">
                    Cancelar
                </button>
                <button type="button" class="btn-danger" :disabled="isSending" @click="confirmDelete">
                    Excluir
                </button>
            </template>
        </ConfirmationModal>
    </AppLayout>
</template>
