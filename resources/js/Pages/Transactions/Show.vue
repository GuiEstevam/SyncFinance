<template>
    <AppLayout title="Detalhes da Transação">
        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <!-- Breadcrumb Global -->
                <Breadcrumb :items="breadcrumbItems" />
                
                <div class="mt-8">
                    <!-- Botões de Ação -->
                    <div class="flex justify-end mb-6">
                        <div class="flex space-x-2">
                            <Link
                                v-if="canEdit"
                                :href="route('transactions.edit', transaction.id)"
                                class="btn-secondary"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                                Editar
                            </Link>
                            <Link
                                :href="route('transactions.index')"
                                class="btn-secondary"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                </svg>
                                Voltar
                            </Link>
                        </div>
                    </div>

                    <div class="card overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-8">
                        <!-- Header da Transação -->
                        <div class="flex items-start justify-between mb-6">
                            <div class="flex items-center space-x-4">
                                <div 
                                    class="w-16 h-16 rounded-full flex items-center justify-center text-white text-2xl"
                                    :style="{ backgroundColor: transaction.category?.color || '#6B7280' }"
                                >
                                    {{ transaction.category?.icon || '💰' }}
                                </div>
                                <div>
                                    <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                                        {{ transaction.description }}
                                    </h1>
                                    <p class="text-lg text-gray-600 dark:text-gray-400">
                                        {{ transaction.category?.name }}
                                    </p>
                                </div>
                            </div>
                            
                            <div class="text-right">
                                <p 
                                    class="text-3xl font-bold"
                                    :class="transaction.type === 'income' ? 'text-green-600' : 'text-red-600'"
                                >
                                    {{ transaction.type === 'income' ? '+' : '-' }}R$ {{ formatCurrency(transaction.amount) }}
                                </p>
                                <span 
                                    class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium mt-2"
                                    :class="getStatusClass(transaction.status)"
                                >
                                    {{ getStatusText(transaction.status) }}
                                </span>
                            </div>
                        </div>

                        <!-- Detalhes -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">
                                        Data da Transação
                                    </label>
                                    <p class="text-lg text-gray-900 dark:text-gray-100">
                                        {{ formatDate(transaction.date) }}
                                    </p>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">
                                        Tipo
                                    </label>
                                    <p class="text-lg text-gray-900 dark:text-gray-100">
                                        {{ transaction.type === 'income' ? 'Receita' : 'Despesa' }}
                                    </p>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">
                                        Criado por
                                    </label>
                                    <p class="text-lg text-gray-900 dark:text-gray-100">
                                        {{ transaction.created_by?.name }}
                                    </p>
                                </div>
                            </div>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">
                                        Data de Criação
                                    </label>
                                    <p class="text-lg text-gray-900 dark:text-gray-100">
                                        {{ formatDateTime(transaction.created_at) }}
                                    </p>
                                </div>
                                
                                <div v-if="transaction.approved_by">
                                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">
                                        Aprovado por
                                    </label>
                                    <p class="text-lg text-gray-900 dark:text-gray-100">
                                        {{ transaction.approved_by?.name }}
                                    </p>
                                </div>
                                
                                <div v-if="transaction.approved_at">
                                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">
                                        Data de Aprovação
                                    </label>
                                    <p class="text-lg text-gray-900 dark:text-gray-100">
                                        {{ formatDateTime(transaction.approved_at) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Observações -->
                        <div v-if="transaction.notes" class="mb-6">
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">
                                Observações
                            </label>
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                                <p class="text-gray-900 dark:text-gray-100 whitespace-pre-wrap">
                                    {{ transaction.notes }}
                                </p>
                            </div>
                        </div>

                        <!-- Ações de Aprovação -->
                        <div v-if="canApprove" class="border-t border-gray-200 dark:border-gray-700 pt-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                        Aprovação da Transação
                                    </h3>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        Esta transação está aguardando sua aprovação.
                                    </p>
                                </div>
                                <div class="flex space-x-3">
                                    <button
                                        @click="rejectTransaction"
                                        class="btn-danger"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                        Rejeitar
                                    </button>
                                    <button
                                        @click="approveTransaction"
                                        class="btn-success"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Aprovar
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Informação de Auto-Aprovação -->
                        <div v-if="transaction.status === 'approved' && transaction.auto_approved" class="border-t border-gray-200 dark:border-gray-700 pt-6">
                            <div class="bg-green-50 dark:bg-green-900 border border-green-200 dark:border-green-700 rounded-lg p-4">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 text-green-600 dark:text-green-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <div>
                                        <h3 class="text-sm font-medium text-green-800 dark:text-green-200">
                                            Transação Aprovada Automaticamente
                                        </h3>
                                        <p class="text-sm text-green-700 dark:text-green-300">
                                            Esta transação foi aprovada automaticamente baseada no limite configurado.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Informação de Aprovação Manual -->
                        <div v-if="transaction.status === 'approved' && !transaction.auto_approved" class="border-t border-gray-200 dark:border-gray-700 pt-6">
                            <div class="bg-blue-50 dark:bg-blue-900 border border-blue-200 dark:border-blue-700 rounded-lg p-4">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <div>
                                        <h3 class="text-sm font-medium text-blue-800 dark:text-blue-200">
                                            Transação Aprovada Manualmente
                                        </h3>
                                        <p class="text-sm text-blue-700 dark:text-blue-300">
                                            Esta transação foi aprovada manualmente por {{ transaction.approved_by?.name }}.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Histórico de Alterações -->
                        <div v-if="transaction.updated_at !== transaction.created_at" class="border-t border-gray-200 dark:border-gray-700 pt-6 mt-6">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                                Histórico
                            </h3>
                            <div class="space-y-3">
                                <div class="flex items-center space-x-3">
                                    <div class="w-2 h-2 bg-blue-500 rounded-full"></div>
                                    <div>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            Transação atualizada
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ formatDateTime(transaction.updated_at) }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-3">
                                    <div class="w-2 h-2 bg-green-500 rounded-full"></div>
                                    <div>
                                        <p class="text-sm text-gray-900 dark:text-gray-100">
                                            Transação criada
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ formatDateTime(transaction.created_at) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import Breadcrumb from '@/Components/Breadcrumb.vue'

const props = defineProps({
    transaction: Object,
    auth: Object,
    hasPartner: Boolean,
})

const breadcrumbItems = computed(() => [
    {
        label: 'Dashboard',
        url: route('dashboard'),
        icon: 'home'
    },
    {
        label: 'Transações',
        url: route('transactions.index'),
        icon: 'transactions'
    },
    {
        label: 'Detalhes',
        url: null,
        icon: 'transactions'
    },
])

const canEdit = computed(() => {
    return props.transaction.status === 'pending' && 
           props.transaction.created_by.id === props.auth.user.id
})

const canApprove = computed(() => {
    if (props.transaction.status !== 'pending') return false;
    
    // Se não tem parceiro: pode aprovar própria transação
    if (!props.hasPartner) {
        return props.transaction.created_by.id === props.auth.user.id;
    }
    
    // Se tem parceiro: só pode aprovar transação do parceiro (não própria)
    return props.transaction.created_by.id !== props.auth.user.id;
})

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('pt-BR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount)
}

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('pt-BR')
}

const formatDateTime = (date) => {
    return new Date(date).toLocaleString('pt-BR')
}

const getStatusClass = (status) => {
    const classes = {
        pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
        approved: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
        rejected: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
    }
    return classes[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-300'
}

const getStatusText = (status) => {
    const texts = {
        pending: 'Pendente',
        approved: 'Aprovado',
        rejected: 'Rejeitado',
    }
    return texts[status] || status
}

const approveTransaction = () => {
    if (confirm('Tem certeza que deseja aprovar esta transação?')) {
        router.patch(route('transactions.approve', props.transaction.id))
    }
}

const rejectTransaction = () => {
    if (confirm('Tem certeza que deseja rejeitar esta transação?')) {
        router.patch(route('transactions.reject', props.transaction.id))
    }
}
</script>


