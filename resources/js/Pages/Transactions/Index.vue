<template>
    <AppLayout title="Transações">
        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
                <!-- Breadcrumb Global -->
                <Breadcrumb :items="breadcrumbItems" />

                <!-- Abas para filtrar transações -->
                <div v-if="hasPartner" class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-8">
                        <button
                            @click="setActiveTab('individual')"
                            :class="[
                                activeTab === 'individual'
                                    ? 'border-blue-500 text-blue-600'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
                            ]"
                        >
                            👤 Suas
                            <span class="ml-1 px-2 py-0.5 text-xs bg-gray-100 text-gray-600 rounded-full">
                                {{ getTransactionCount('individual') }}
                            </span>
                        </button>
                        <button
                            @click="setActiveTab('partner')"
                            :class="[
                                activeTab === 'partner'
                                    ? 'border-blue-500 text-blue-600'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
                            ]"
                        >
                            👥 Parceiro
                            <span class="ml-1 px-2 py-0.5 text-xs bg-gray-100 text-gray-600 rounded-full">
                                {{ getTransactionCount('partner') }}
                            </span>
                        </button>
                        <button
                            @click="setActiveTab('unified')"
                            :class="[
                                activeTab === 'unified'
                                    ? 'border-blue-500 text-blue-600'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
                            ]"
                        >
                            📊 Todas
                            <span class="ml-1 px-2 py-0.5 text-xs bg-gray-100 text-gray-600 rounded-full">
                                {{ getTransactionCount('unified') }}
                            </span>
                        </button>
                    </nav>
                </div>

                <!-- Botão Nova Transação -->
                <div class="flex justify-end">
                    <Link
                        :href="route('transactions.create')"
                        class="btn-primary"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Nova Transação
                    </Link>
                </div>
                <!-- Filtros -->
                <div class="card overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-8 text-gray-900 dark:text-gray-100">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-2">Tipo</label>
                                <select 
                                    v-model="filters.type" 
                                    @change="applyFilters"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300"
                                >
                                    <option value="">Todos</option>
                                    <option value="income">Receitas</option>
                                    <option value="expense">Despesas</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-2">Status</label>
                                <select 
                                    v-model="filters.status" 
                                    @change="applyFilters"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300"
                                >
                                    <option value="">Todos</option>
                                    <option value="pending">Pendente</option>
                                    <option value="approved">Aprovado</option>
                                    <option value="rejected">Rejeitado</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-2">Data Inicial</label>
                                <input 
                                    type="date" 
                                    v-model="filters.start_date" 
                                    @change="applyFilters"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300"
                                >
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-2">Data Final</label>
                                <input 
                                    type="date" 
                                    v-model="filters.end_date" 
                                    @change="applyFilters"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300"
                                >
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lista de Transações -->
                <div class="card overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-8 text-gray-900 dark:text-gray-100">
                        <div v-if="transactions.data.length === 0" class="text-center py-8">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">Nenhuma transação encontrada</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Comece criando uma nova transação.</p>
                        </div>

                        <div v-else class="space-y-4">
                            <div 
                                v-for="transaction in transactions.data" 
                                :key="transaction.id"
                                class="transaction-card"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-4">
                                        <div 
                                            class="w-12 h-12 rounded-full flex items-center justify-center text-white text-xl"
                                            :style="{ backgroundColor: transaction.category?.color || '#6B7280' }"
                                        >
                                            {{ transaction.category?.icon || '💰' }}
                                        </div>
                                        <div>
                                            <h3 class="text-lg font-medium">{{ transaction.description }}</h3>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                                {{ transaction.category?.name }} • {{ formatDate(transaction.date) }}
                                                <span v-if="transaction.created_by.id !== auth.user.id" class="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    {{ transaction.created_by.name }}
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center space-x-4">
                                        <div class="text-right">
                                            <p 
                                                class="text-lg font-semibold"
                                                :class="transaction.type === 'income' ? 'text-green-600' : 'text-red-600'"
                                            >
                                                {{ transaction.type === 'income' ? '+' : '-' }}R$ {{ formatCurrency(transaction.amount) }}
                                            </p>
                                            <span 
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                :class="getStatusClass(transaction.status)"
                                            >
                                                {{ getStatusText(transaction.status) }}
                                                <span v-if="transaction.status === 'approved' && transaction.created_by.id === transaction.approved_by?.id" class="ml-1">
                                                    🤖
                                                </span>
                                            </span>
                                        </div>
                                        
                                        <div class="flex space-x-2">
                                            <Link
                                                :href="route('transactions.show', transaction.id)"
                                                class="action-button edit"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </Link>
                                            
                                            <Link
                                                v-if="canEdit(transaction)"
                                                :href="route('transactions.edit', transaction.id)"
                                                class="action-button edit"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </Link>
                                            
                                            <button
                                                v-if="canApprove(transaction)"
                                                @click="approveTransaction(transaction.id)"
                                                class="action-button success"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </button>
                                            
                                            <button
                                                v-if="canApprove(transaction)"
                                                @click="rejectTransaction(transaction.id)"
                                                class="action-button danger"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Paginação -->
                        <div v-if="transactions.data.length > 0 && transactions.links && transactions.links.length > 0" class="mt-6">
                            <nav class="flex items-center justify-between">
                                <div class="flex-1 flex justify-between sm:hidden">
                                    <Link
                                        v-if="transactions.prev_page_url"
                                        :href="transactions.prev_page_url"
                                        class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                    >
                                        Anterior
                                    </Link>
                                    <Link
                                        v-if="transactions.next_page_url"
                                        :href="transactions.next_page_url"
                                        class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                    >
                                        Próximo
                                    </Link>
                                </div>
                                <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                                    <div>
                                        <p class="text-sm text-gray-700 dark:text-gray-300">
                                            Mostrando {{ transactions.from }} até {{ transactions.to }} de {{ transactions.total }} resultados
                                        </p>
                                    </div>
                                    <div>
                                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                            <template v-for="link in transactions.links" :key="link.label">
                                                <Link
                                                    v-if="link.url"
                                                    :href="link.url"
                                                    v-html="link.label"
                                                    class="relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                                                    :class="[
                                                        'bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700',
                                                        link.active ? 'z-10 bg-indigo-50 dark:bg-indigo-900 border-indigo-500 text-indigo-600 dark:text-indigo-300' : 'border-gray-300 dark:border-gray-600'
                                                    ]"
                                                />
                                                <span
                                                    v-else
                                                    v-html="link.label"
                                                    class="relative inline-flex items-center px-4 py-2 border text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-300 dark:text-gray-500 cursor-not-allowed border-gray-300 dark:border-gray-600"
                                                />
                                            </template>
                                        </nav>
                                    </div>
                                </div>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import Breadcrumb from '@/Components/Breadcrumb.vue'

const props = defineProps({
    transactions: Object,
    canCreate: Boolean,
    auth: Object,
    hasPartner: Boolean,
    partnerName: String,
})

// Estado das abas
const activeTab = ref('individual')

// Função para trocar aba
const setActiveTab = (tab) => {
    activeTab.value = tab
    // Aplicar filtro baseado na aba
    applyTabFilter(tab)
}

// Função para aplicar filtro baseado na aba
const applyTabFilter = (tab) => {
    const newFilters = { ...filters }
    
    switch (tab) {
        case 'individual':
            newFilters.created_by = props.auth.user.id
            break
        case 'partner':
            newFilters.created_by = 'partner'
            break
        case 'unified':
            newFilters.created_by = ''
            break
    }
    
    // Atualizar filtros reativos
    Object.assign(filters, newFilters)
    
    router.get(route('transactions.index'), newFilters, {
        preserveState: true,
        preserveScroll: true,
    })
}

const breadcrumbItems = computed(() => [
    {
        label: 'Dashboard',
        url: route('dashboard'),
        icon: 'home'
    },
    {
        label: 'Transações',
        url: '#',
        icon: 'transactions'
    }
])

const filters = reactive({
    type: '',
    status: '',
    start_date: '',
    end_date: '',
    created_by: '',
})

const applyFilters = () => {
    router.get(route('transactions.index'), filters, {
        preserveState: true,
        preserveScroll: true,
    })
}

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('pt-BR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount)
}

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('pt-BR')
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

const canEdit = (transaction) => {
    return transaction.status === 'pending' && transaction.created_by.id === props.auth.user.id
}

const canApprove = (transaction) => {
    if (transaction.status !== 'pending') return false;
    
    // Se não tem parceiro: pode aprovar própria transação
    if (!props.hasPartner) {
        return transaction.created_by.id === props.auth.user.id;
    }
    
    // Se tem parceiro: só pode aprovar transação do parceiro (não própria)
    return transaction.created_by.id !== props.auth.user.id;
}

const approveTransaction = (id) => {
    if (confirm('Tem certeza que deseja aprovar esta transação?')) {
        router.patch(route('transactions.approve', id))
    }
}

const rejectTransaction = (id) => {
    if (confirm('Tem certeza que deseja rejeitar esta transação?')) {
        router.patch(route('transactions.reject', id))
    }
}

// Função para contar transações por aba
const getTransactionCount = (tab) => {
    if (!props.transactions?.data) return 0
    
    switch (tab) {
        case 'individual':
            return props.transactions.data.filter(t => t.created_by.id === props.auth.user.id).length
        case 'partner':
            return props.transactions.data.filter(t => t.created_by.id !== props.auth.user.id).length
        case 'unified':
            return props.transactions.data.length
        default:
            return 0
    }
}
</script>

<style scoped>
.transaction-card {
    @apply bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:shadow-md transition-shadow duration-200;
}

.action-button {
    @apply inline-flex items-center justify-center w-8 h-8 rounded-full text-white transition-colors duration-200;
}

.action-button.edit {
    @apply bg-blue-500 hover:bg-blue-600;
}

.action-button.success {
    @apply bg-green-500 hover:bg-green-600;
}

.action-button.danger {
    @apply bg-red-500 hover:bg-red-600;
}
</style>


