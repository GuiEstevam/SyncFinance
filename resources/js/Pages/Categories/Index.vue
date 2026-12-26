<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';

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

const breadcrumbItems = computed(() => [
    {
        label: 'Início',
        url: route('dashboard'),
        icon: 'home'
    },
    {
        label: 'Categorias',
        url: '#',
        icon: 'categories'
    }
]);

const showDeleteModal = ref(false);
const categoryToDelete = ref(null);

const deleteCategory = (category) => {
    categoryToDelete.value = category;
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    if (categoryToDelete.value) {
        router.delete(route('categories.destroy', categoryToDelete.value.id), {
            onSuccess: () => {
                window.showToast('Categoria excluída com sucesso!', 'success');
            },
            onError: (errors) => {
                if (errors.http_error) return; // app.js já avisou
                window.showToast('Erro ao excluir categoria', 'error');
            }
        });
    }
    showDeleteModal.value = false;
    categoryToDelete.value = null;
};

const toggleCategory = (category) => {
    router.patch(route('categories.toggle', category.id));
};
</script>

<template>
    <AppLayout title="Categorias">
        <div class="py-8">
            <div class="max-w-screen-2xl mx-auto sm:px-6 lg:px-8 space-y-8">
                <!-- Breadcrumb Global -->
                <Breadcrumb :items="breadcrumbItems" />

                <!-- Botão Nova Categoria -->
                <div class="flex justify-end">
                    <Link :href="route('categories.create')" class="btn-primary">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                        Nova Categoria
                    </Link>
                </div>

                <!-- Seção de Receitas -->
                <div class="card fade-in">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-4">
                                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-2xl font-bold" style="color: var(--text)">Receitas</h2>
                                    <p style="color: var(--text-secondary)">Categorias para registrar suas receitas</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 bg-green-100 text-green-600 text-sm font-semibold rounded-full">
                                {{ categories.income.length }} categorias
                            </span>
                        </div>

                        <div v-if="categories.income.length === 0" class="text-center py-12">
                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma categoria de receita</h3>
                            <p class="text-gray-500 mb-4">Comece criando sua primeira categoria de receita</p>
                            <Link :href="route('categories.create')" class="btn-primary">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Criar Primeira Categoria
                            </Link>
                        </div>

                        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <Link
                                v-for="category in categories.income"
                                :key="category.id"
                                :href="route('categories.show', category.id)"
                                class="group block p-4 category-card rounded-lg hover:shadow-md transition-all duration-200"
                            >
                                <div class="flex items-start space-x-3">
                                    <div
                                        class="w-12 h-12 rounded-lg flex items-center justify-center flex-shrink-0"
                                        :style="{ backgroundColor: category.color + '20' }"
                                    >
                                        <ion-icon v-if="category.icon && category.icon.startsWith('ion-')" :name="category.icon.replace('ion-', '')" class="w-6 h-6" :style="{ color: category.color }"></ion-icon>
                                        <ion-icon v-else-if="!category.icon" :name="category.type === 'income' ? 'cash' : 'card'" class="w-6 h-6" :style="{ color: category.color }"></ion-icon>
                                        <span v-else class="text-xl">{{ category.icon }}</span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3 class="text-sm font-medium" style="color: var(--text)">
                                            {{ category.name }}
                                        </h3>
                                        <p v-if="category.description" class="text-sm mt-1" style="color: var(--text-secondary)">
                                            {{ category.description }}
                                        </p>
                                        <div class="flex flex-wrap gap-2 mt-2">
                                            <span class="tag-income">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                                </svg>
                                                Receita
                                            </span>
                                            <span v-if="category.is_custom" class="tag-custom">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                                </svg>
                                                Personalizada
                                            </span>
                                            <span v-if="!category.is_active" class="badge-inactive inline-flex items-center px-2 py-0.5 rounded-full text-xs">
                                                Inativa
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div v-if="category.is_custom" class="flex flex-wrap gap-2 opacity-0 group-hover:opacity-100 transition-all duration-300 mt-3">
                                    <button
                                        type="button"
                                        @click.stop="$inertia.visit(route('categories.edit', category.id))"
                                        class="action-button edit inline-flex items-center"
                                    >
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Editar
                                    </button>
                                    <button
                                        type="button"
                                        @click.stop="toggleCategory(category)"
                                        class="action-button toggle inline-flex items-center"
                                    >
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18.364 5.636M5.636 18.364l12.728-12.728"></path>
                                        </svg>
                                        {{ category.is_active ? 'Desativar' : 'Ativar' }}
                                    </button>
                                    <button
                                        type="button"
                                        @click.stop="deleteCategory(category)"
                                        class="action-button delete inline-flex items-center"
                                    >
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                        Excluir
                                    </button>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Seção de Despesas -->
                <div class="card fade-in">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-4">
                                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-2xl font-bold" style="color: var(--text)">Despesas</h2>
                                    <p style="color: var(--text-secondary)">Categorias para registrar suas despesas</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 bg-red-100 text-red-600 text-sm font-semibold rounded-full">
                                {{ categories.expense.length }} categorias
                            </span>
                        </div>

                        <div v-if="categories.expense.length === 0" class="text-center py-12">
                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma categoria de despesa</h3>
                            <p class="text-gray-500 mb-4">Comece criando sua primeira categoria de despesa</p>
                            <Link :href="route('categories.create')" class="btn-primary">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Criar Primeira Categoria
                            </Link>
                        </div>

                        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <Link
                                v-for="category in categories.expense"
                                :key="category.id"
                                :href="route('categories.show', category.id)"
                                class="group block p-4 category-card rounded-lg hover:shadow-md transition-all duration-200"
                            >
                                <div class="flex items-start space-x-3">
                                    <div
                                        class="w-12 h-12 rounded-lg flex items-center justify-center flex-shrink-0"
                                        :style="{ backgroundColor: category.color + '20' }"
                                    >
                                        <ion-icon v-if="category.icon && category.icon.startsWith('ion-')" :name="category.icon.replace('ion-', '')" class="w-6 h-6" :style="{ color: category.color }"></ion-icon>
                                        <ion-icon v-else-if="!category.icon" :name="category.type === 'income' ? 'cash' : 'card'" class="w-6 h-6" :style="{ color: category.color }"></ion-icon>
                                        <span v-else class="text-xl">{{ category.icon }}</span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3 class="text-sm font-medium" style="color: var(--text)">
                                            {{ category.name }}
                                        </h3>
                                        <p v-if="category.description" class="text-sm mt-1" style="color: var(--text-secondary)">
                                            {{ category.description }}
                                        </p>
                                        <div class="flex flex-wrap gap-2 mt-2">
                                            <span class="tag-expense">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                                </svg>
                                                Despesa
                                            </span>
                                            <span v-if="category.is_custom" class="tag-custom">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                                </svg>
                                                Personalizada
                                            </span>
                                            <span v-if="!category.is_active" class="badge-inactive inline-flex items-center px-2 py-0.5 rounded-full text-xs">
                                                Inativa
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div v-if="category.is_custom" class="flex flex-wrap gap-2 opacity-0 group-hover:opacity-100 transition-all duration-300 mt-3">
                                    <button
                                        type="button"
                                        @click.stop="$inertia.visit(route('categories.edit', category.id))"
                                        class="action-button edit inline-flex items-center"
                                    >
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Editar
                                    </button>
                                    <button
                                        type="button"
                                        @click.stop="toggleCategory(category)"
                                        class="action-button toggle inline-flex items-center"
                                    >
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18.364 5.636M5.636 18.364l12.728-12.728"></path>
                                        </svg>
                                        {{ category.is_active ? 'Desativar' : 'Ativar' }}
                                    </button>
                                    <button
                                        type="button"
                                        @click.stop="deleteCategory(category)"
                                        class="action-button delete inline-flex items-center"
                                    >
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                        Excluir
                                    </button>
                                </div>
                            </Link>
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
                <template v-if="categoryToDelete">
                    Tem certeza que deseja excluir a categoria "{{ categoryToDelete.name }}"? Esta ação não pode ser desfeita.
                </template>
            </template>
            <template #footer>
                <button
                    type="button"
                    class="px-4 py-2 bg-gray-300 text-gray-800 rounded-lg hover:bg-gray-400 mr-3"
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
