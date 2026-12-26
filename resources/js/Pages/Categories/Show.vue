<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';

const props = defineProps({
    category: {
        type: Object,
        required: true,
    },
});

const breadcrumbItems = computed(() => [
    {
        label: 'Dashboard',
        url: route('dashboard'),
        icon: 'home'
    },
    {
        label: 'Categorias',
        url: route('categories.index'),
        icon: 'categories'
    },
    {
        label: props.category.name,
        url: '#',
        icon: null
    }
]);

const showDeleteModal = ref(false);

const deleteCategory = () => {
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    router.delete(route('categories.destroy', props.category.id), {
        onSuccess: () => {
            window.showToast('Categoria excluída com sucesso!', 'success');
        },
        onError: () => {
            window.showToast('Erro ao excluir categoria', 'error');
        }
    });
    showDeleteModal.value = false;
};

const toggleCategory = () => {
    router.patch(route('categories.toggle', props.category.id));
};
</script>

<template>
    <AppLayout :title="`Categoria: ${category.name}`">
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-semibold text-xl text-surface leading-tight">
                        {{ category.name }}
                    </h2>
                    <p class="text-sm text-secondary mt-1">
                        Detalhes da categoria
                    </p>
                </div>
                <div class="flex space-x-2">
                    <Link :href="route('categories.index')" class="btn-secondary">
                        Voltar
                    </Link>
                    <Link
                        v-if="category.is_custom"
                        :href="route('categories.edit', category.id)"
                        class="btn-primary"
                    >
                        Editar
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <!-- Breadcrumb Global -->
                <Breadcrumb :items="breadcrumbItems" />
                
                <div class="bg-surface overflow-hidden shadow-sm sm:rounded-lg border border-theme">
                    <div class="p-8">
                        <!-- Header da Categoria -->
                        <div class="mb-8">
                            <div class="flex items-start mb-6">
                                <div 
                                    class="w-24 h-24 rounded-xl mr-6 flex items-center justify-center flex-shrink-0 shadow-sm"
                                    :style="{ 
                                        backgroundColor: category.color + '20',
                                        border: `2px solid ${category.color}40`
                                    }"
                                >
                                    <span v-if="category.icon" class="flex items-center justify-center w-full h-full">
                                        <ion-icon v-if="category.icon.startsWith('ion-')" :name="category.icon.replace('ion-', '')" class="w-12 h-12" :style="{ color: category.color }"></ion-icon>
                                        <span v-else class="text-4xl">{{ category.icon }}</span>
                                    </span>
                                    <span v-else class="flex items-center justify-center w-full h-full text-secondary">
                                        <ion-icon :name="category.type === 'income' ? 'cash' : 'card'" class="w-12 h-12"></ion-icon>
                                    </span>
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-3xl font-bold text-surface mb-3">{{ category.name }}</h3>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span 
                                            :class="[
                                                'px-4 py-2 rounded-full text-sm font-semibold flex items-center',
                                                category.type === 'income' 
                                                    ? 'badge-success' 
                                                    : 'badge-error'
                                            ]"
                                        >
                                            <ion-icon :name="category.type === 'income' ? 'trending-up' : 'trending-down'" class="w-4 h-4 mr-2"></ion-icon>
                                            {{ category.type === 'income' ? 'Receita' : 'Despesa' }}
                                        </span>
                                        <span 
                                            :class="[
                                                'px-4 py-2 rounded-full text-sm font-semibold flex items-center',
                                                category.is_active 
                                                    ? 'badge-success' 
                                                    : 'badge-inactive'
                                            ]"
                                        >
                                            <ion-icon :name="category.is_active ? 'checkmark-circle' : 'close-circle'" class="w-4 h-4 mr-2"></ion-icon>
                                            {{ category.is_active ? 'Ativa' : 'Inativa' }}
                                        </span>
                                        <span 
                                            v-if="category.user_id"
                                            class="px-4 py-2 badge-info rounded-full text-sm font-semibold flex items-center"
                                        >
                                            <ion-icon name="person" class="w-4 h-4 mr-2"></ion-icon>
                                            Personalizada
                                        </span>
                                        <span 
                                            v-else
                                            class="px-4 py-2 badge-inactive rounded-full text-sm font-semibold flex items-center"
                                        >
                                            <ion-icon name="globe" class="w-4 h-4 mr-2"></ion-icon>
                                            Global
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="category.description" class="mb-6 p-6 bg-gray-50 rounded-xl">
                                    <h4 class="text-lg font-semibold text-surface mb-3 flex items-center">
                                    <ion-icon name="document-text" class="w-5 h-5 mr-2"></ion-icon>
                                    Descrição
                                </h4>
                                <p class="text-secondary leading-relaxed">{{ category.description }}</p>
                            </div>

                            <!-- Informações da Categoria -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                <div class="p-6 bg-gray-50 rounded-xl">
                                    <h4 class="text-lg font-semibold text-surface mb-3 flex items-center">
                                        <ion-icon name="color-palette" class="w-5 h-5 mr-2"></ion-icon>
                                        Aparência
                                    </h4>
                                    <div class="space-y-3">
                                        <div class="flex items-center">
                                            <span class="text-sm font-medium text-secondary w-20">Cor:</span>
                                            <div 
                                                class="w-8 h-8 rounded-full border-2 border-theme"
                                                :style="{ backgroundColor: category.color }"
                                            ></div>
                                            <span class="ml-2 text-sm text-surface">{{ category.color }}</span>
                                        </div>
                                        <div class="flex items-center">
                                            <span class="text-sm font-medium text-secondary w-20">Ícone:</span>
                                            <ion-icon v-if="category.icon && category.icon.startsWith('ion-')" :name="category.icon.replace('ion-', '')" class="w-6 h-6 ml-2 text-surface"></ion-icon>
                                            <ion-icon v-else-if="!category.icon" :name="category.type === 'income' ? 'cash' : 'card'" class="w-6 h-6 ml-2 text-surface"></ion-icon>
                                            <span v-else class="text-2xl ml-2">{{ category.icon }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-6 bg-gray-50 rounded-xl">
                                    <h4 class="text-lg font-semibold text-surface mb-3 flex items-center">
                                        <ion-icon name="stats-chart" class="w-5 h-5 mr-2"></ion-icon>
                                        Estatísticas
                                    </h4>
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-secondary">Tipo:</span>
                                            <span 
                                                :class="[
                                                    'px-3 py-1 rounded-full text-xs font-semibold',
                                                    category.type === 'income' 
                                                        ? 'badge-success' 
                                                        : 'badge-error'
                                                ]"
                                            >
                                                {{ category.type === 'income' ? 'Receita' : 'Despesa' }}
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-secondary">Status:</span>
                                            <span 
                                                :class="[
                                                    'px-3 py-1 rounded-full text-xs font-semibold',
                                                    category.is_active 
                                                        ? 'badge-success' 
                                                        : 'badge-inactive'
                                                ]"
                                            >
                                                {{ category.is_active ? 'Ativa' : 'Inativa' }}
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-secondary">Origem:</span>
                                            <span 
                                                :class="[
                                                    'px-3 py-1 rounded-full text-xs font-semibold',
                                                    category.user_id 
                                                        ? 'badge-info' 
                                                        : 'badge-inactive'
                                                ]"
                                            >
                                                {{ category.user_id ? 'Personalizada' : 'Global' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Ações -->
                            <div v-if="category.user_id" class="flex space-x-4">
                                <button
                                    @click="toggleCategory"
                                    :class="[
                                        'px-6 py-3 rounded-lg font-semibold transition-all duration-300 flex items-center',
                                        category.is_active 
                                            ? 'bg-warning opacity-20 text-warning hover:opacity-30 border border-warning' 
                                            : 'bg-success opacity-20 text-success hover:opacity-30 border border-success'
                                    ]"
                                >
                                    <ion-icon :name="category.is_active ? 'pause-circle' : 'play-circle'" class="w-4 h-4 mr-2"></ion-icon>
                                    {{ category.is_active ? 'Desativar' : 'Ativar' }}
                                </button>
                                <DangerButton @click="deleteCategory" class="px-6 py-3 flex items-center">
                                    <ion-icon name="trash" class="w-4 h-4 mr-2"></ion-icon>
                                    Excluir Categoria
                                </DangerButton>
                            </div>
                        </div>

                        <!-- Transações Recentes -->
                        <div class="border-t border-theme pt-8">
                            <h4 class="text-xl font-semibold text-surface mb-6 flex items-center">
                                <ion-icon name="stats-chart" class="w-6 h-6 mr-3"></ion-icon>
                                Transações Recentes
                            </h4>
                            
                            <div class="text-center py-12 text-secondary">
                                <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-gray-50 flex items-center justify-center">
                                    <svg class="w-12 h-12 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </div>
                                <h5 class="text-lg font-medium text-surface mb-2">Nenhuma transação encontrada</h5>
                                <p class="text-secondary mb-4">As transações aparecerão aqui quando forem criadas.</p>
                                <Link href="#" class="btn-primary inline-flex items-center">
                                    <ion-icon name="add" class="w-4 h-4 mr-2"></ion-icon>
                                    Criar Primeira Transação
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Confirmação de Exclusão -->
        <ConfirmationModal :show="showDeleteModal" @close="showDeleteModal = false">
            <template #title>
                Excluir Categoria
            </template>
            <template #content>
                Tem certeza que deseja excluir a categoria "{{ category.name }}"? Esta ação não pode ser desfeita.
            </template>
            <template #footer>
                <button
                    type="button"
                    class="px-4 py-2 bg-gray-50 text-surface rounded-lg hover:bg-gray-100 mr-3 border border-theme"
                    @click="showDeleteModal = false"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700"
                    @click="confirmDelete"
                >
                    Excluir
                </button>
            </template>
        </ConfirmationModal>
    </AppLayout>
</template>