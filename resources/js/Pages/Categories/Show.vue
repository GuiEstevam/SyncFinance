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
    category: {
        type: Object,
        required: true,
    },
});

const breadcrumbItems = computed(() => [
    { label: 'Início', url: route('dashboard') },
    { label: 'Categorias', url: route('categories.index') },
    { label: props.category.name },
]);

const showDeleteModal = ref(false);
const isSending = ref(false);

const sendingOptions = {
    onStart: () => { isSending.value = true; },
    onFinish: () => { isSending.value = false; },
};

const confirmDelete = () => {
    router.delete(route('categories.destroy', props.category.id), {
        ...sendingOptions,
        onSuccess: () => {
            window.showToast('Categoria excluída com sucesso!', 'success');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao excluir categoria', 'error');
        },
    });
    showDeleteModal.value = false;
};

const toggleCategory = () => {
    const message = props.category.is_active ? 'Categoria desativada com sucesso!' : 'Categoria reativada com sucesso!';

    router.patch(route('categories.toggle', props.category.id), {}, {
        ...sendingOptions,
        onSuccess: () => window.showToast(message, 'success'),
    });
};
</script>

<template>
    <AppLayout :title="`Categoria: ${category.name}`">
        <PageContainer>
            <div class="mx-auto max-w-3xl space-y-6">
                <PageHeader
                    :title="category.name"
                    subtitle="Detalhes da categoria"
                    :breadcrumbs="breadcrumbItems"
                >
                    <template #actions>
                        <Link :href="route('categories.index')" class="btn-secondary">
                            Voltar
                        </Link>
                        <!-- Só quem criou altera: a padrão e a do parceiro não têm ações -->
                        <Link v-if="category.can_edit" :href="route('categories.edit', category.id)" class="btn-primary">
                            <ion-icon name="create-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                            Editar
                        </Link>
                    </template>
                </PageHeader>

                <div class="panel">
                    <div class="flex items-center gap-4 p-4 sm:p-5">
                        <CategoryIcon :icon="category.icon" :color="category.color" size="xl" />
                        <CategoryBadges :is-custom="category.is_custom" :partner-name="category.partner_name" :is-active="category.is_active" />
                    </div>

                    <dl class="grid grid-cols-1 gap-4 border-t border-theme p-4 sm:grid-cols-3 sm:p-5">
                        <div>
                            <dt class="text-sm font-medium text-secondary">Tipo</dt>
                            <dd class="mt-1 flex items-center gap-2 text-base font-semibold text-surface">
                                <ion-icon
                                    :name="category.type === 'income' ? 'trending-up-outline' : 'trending-down-outline'"
                                    class="h-5 w-5"
                                    :class="category.type === 'income' ? 'text-income' : 'text-expense'"
                                    aria-hidden="true"
                                ></ion-icon>
                                {{ category.type === 'income' ? 'Receita' : 'Despesa' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-secondary">Situação</dt>
                            <dd class="mt-1 text-base font-semibold text-surface">
                                {{ category.is_active ? 'Ativa' : 'Desativada' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-secondary">Origem</dt>
                            <dd class="mt-1 text-base font-semibold text-surface">
                                {{ category.partner_name ? `De ${category.partner_name}` : category.is_custom ? 'Própria' : 'Padrão' }}
                            </dd>
                        </div>
                        <div class="sm:col-span-3">
                            <dt class="text-sm font-medium text-secondary">Descrição</dt>
                            <dd class="mt-1 whitespace-pre-line break-words text-base text-surface">
                                {{ category.description || 'Sem descrição.' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="border-t border-theme p-4 sm:p-5">
                        <div v-if="category.can_edit" class="flex flex-col gap-3 sm:flex-row sm:justify-between" :aria-busy="isSending">
                            <button type="button" class="btn-secondary" :disabled="isSending" @click="toggleCategory">
                                <ion-icon :name="category.is_active ? 'pause-outline' : 'play-outline'" class="h-5 w-5" aria-hidden="true"></ion-icon>
                                {{ category.is_active ? 'Desativar' : 'Reativar' }}
                            </button>
                            <button type="button" class="btn-danger" :disabled="isSending" @click="showDeleteModal = true">
                                <ion-icon name="trash-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                                Excluir categoria
                            </button>
                        </div>
                        <p v-else-if="category.partner_name" class="text-sm text-secondary">
                            Categoria de {{ category.partner_name }}: você pode usá-la nas suas transações, mas só quem criou pode editar, desativar ou excluir.
                        </p>
                        <p v-else class="text-sm text-secondary">
                            Categoria padrão do aplicativo: não pode ser editada, desativada nem excluída.
                        </p>
                    </div>
                </div>
            </div>
        </PageContainer>

        <ConfirmationModal :show="showDeleteModal" @close="showDeleteModal = false">
            <template #title>
                Excluir categoria
            </template>
            <template #content>
                Tem certeza que deseja excluir a categoria "{{ category.name }}"? Esta ação não pode ser desfeita.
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
