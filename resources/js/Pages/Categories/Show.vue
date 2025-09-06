<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';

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

const deleteCategory = () => {
    if (confirm(`Tem certeza que deseja excluir a categoria "${props.category.name}"?`)) {
        router.delete(route('categories.destroy', props.category.id));
    }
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
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                        {{ category.name }}
                    </h2>
                    <p class="text-sm text-gray-600 mt-1">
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
                
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                    <div class="p-8">
                        <!-- Header da Categoria -->
                        <div class="mb-8">
                            <div class="flex items-start mb-6">
                                <div 
                                    class="w-20 h-20 rounded-xl mr-6 flex items-center justify-center text-4xl shadow-sm"
                                    :style="{ 
                                        backgroundColor: category.color + '20',
                                        border: `2px solid ${category.color}40`
                                    }"
                                >
                                    <span v-if="category.icon" class="flex items-center justify-center w-full h-full">{{ category.icon }}</span>
                                    <span v-else class="flex items-center justify-center w-full h-full text-gray-400">
                                        {{ category.type === 'income' ? '💰' : '💸' }}
                                    </span>
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-3xl font-bold text-gray-900 mb-3">{{ category.name }}</h3>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span 
                                            :class="[
                                                'px-4 py-2 rounded-full text-sm font-semibold flex items-center',
                                                category.type === 'income' 
                                                    ? 'bg-green-100 text-green-800' 
                                                    : 'bg-red-100 text-red-800'
                                            ]"
                                        >
                                            <span class="mr-2">{{ category.type === 'income' ? '📈' : '📉' }}</span>
                                            {{ category.type === 'income' ? 'Receita' : 'Despesa' }}
                                        </span>
                                        <span 
                                            :class="[
                                                'px-4 py-2 rounded-full text-sm font-semibold flex items-center',
                                                category.is_active 
                                                    ? 'bg-green-100 text-green-800' 
                                                    : 'bg-gray-100 text-gray-800'
                                            ]"
                                        >
                                            <span class="mr-2">{{ category.is_active ? '✅' : '❌' }}</span>
                                            {{ category.is_active ? 'Ativa' : 'Inativa' }}
                                        </span>
                                        <span 
                                            v-if="category.user_id"
                                            class="px-4 py-2 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold flex items-center"
                                        >
                                            <span class="mr-2">👤</span>
                                            Personalizada
                                        </span>
                                        <span 
                                            v-else
                                            class="px-4 py-2 bg-gray-100 text-gray-800 rounded-full text-sm font-semibold flex items-center"
                                        >
                                            <span class="mr-2">🌐</span>
                                            Global
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="category.description" class="mb-6 p-6 bg-gray-50 rounded-xl">
                                <h4 class="text-lg font-semibold text-gray-900 mb-3 flex items-center">
                                    <span class="mr-2">📝</span>
                                    Descrição
                                </h4>
                                <p class="text-gray-700 leading-relaxed">{{ category.description }}</p>
                            </div>

                            <!-- Informações da Categoria -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                <div class="p-6 bg-gray-50 rounded-xl">
                                    <h4 class="text-lg font-semibold text-gray-900 mb-3 flex items-center">
                                        <span class="mr-2">🎨</span>
                                        Aparência
                                    </h4>
                                    <div class="space-y-3">
                                        <div class="flex items-center">
                                            <span class="text-sm font-medium text-gray-600 w-20">Cor:</span>
                                            <div 
                                                class="w-8 h-8 rounded-full border-2 border-gray-300"
                                                :style="{ backgroundColor: category.color }"
                                            ></div>
                                            <span class="ml-2 text-sm text-gray-700">{{ category.color }}</span>
                                        </div>
                                        <div class="flex items-center">
                                            <span class="text-sm font-medium text-gray-600 w-20">Ícone:</span>
                                            <span class="text-2xl ml-2">{{ category.icon || (category.type === 'income' ? '💰' : '💸') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-6 bg-gray-50 rounded-xl">
                                    <h4 class="text-lg font-semibold text-gray-900 mb-3 flex items-center">
                                        <span class="mr-2">📊</span>
                                        Estatísticas
                                    </h4>
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-gray-600">Tipo:</span>
                                            <span 
                                                :class="[
                                                    'px-3 py-1 rounded-full text-xs font-semibold',
                                                    category.type === 'income' 
                                                        ? 'bg-green-100 text-green-800' 
                                                        : 'bg-red-100 text-red-800'
                                                ]"
                                            >
                                                {{ category.type === 'income' ? 'Receita' : 'Despesa' }}
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-gray-600">Status:</span>
                                            <span 
                                                :class="[
                                                    'px-3 py-1 rounded-full text-xs font-semibold',
                                                    category.is_active 
                                                        ? 'bg-green-100 text-green-800' 
                                                        : 'bg-gray-100 text-gray-800'
                                                ]"
                                            >
                                                {{ category.is_active ? 'Ativa' : 'Inativa' }}
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-gray-600">Origem:</span>
                                            <span 
                                                :class="[
                                                    'px-3 py-1 rounded-full text-xs font-semibold',
                                                    category.user_id 
                                                        ? 'bg-blue-100 text-blue-800' 
                                                        : 'bg-gray-100 text-gray-800'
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
                                            ? 'bg-yellow-100 text-yellow-800 hover:bg-yellow-200 border border-yellow-300' 
                                            : 'bg-green-100 text-green-800 hover:bg-green-200 border border-green-300'
                                    ]"
                                >
                                    <span class="mr-2">{{ category.is_active ? '⏸️' : '▶️' }}</span>
                                    {{ category.is_active ? 'Desativar' : 'Ativar' }}
                                </button>
                                <DangerButton @click="deleteCategory" class="px-6 py-3 flex items-center">
                                    <span class="mr-2">🗑️</span>
                                    Excluir Categoria
                                </DangerButton>
                            </div>
                        </div>

                        <!-- Transações Recentes -->
                        <div class="border-t border-gray-200 pt-8">
                            <h4 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
                                <span class="mr-3">📊</span>
                                Transações Recentes
                            </h4>
                            
                            <div class="text-center py-12 text-gray-500">
                                <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-gray-100 flex items-center justify-center">
                                    <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </div>
                                <h5 class="text-lg font-medium text-gray-700 mb-2">Nenhuma transação encontrada</h5>
                                <p class="text-gray-500 mb-4">As transações aparecerão aqui quando forem criadas.</p>
                                <Link href="#" class="btn-primary inline-flex items-center">
                                    <span class="mr-2">➕</span>
                                    Criar Primeira Transação
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>