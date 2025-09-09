<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import DashboardChart from '@/Components/DashboardChart.vue';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    dashboard: {
        type: Object,
        required: true,
    },
    comparison: {
        type: Object,
        required: false,
    },
    auth: {
        type: Object,
        required: true,
    },
    selectedPeriod: {
        type: String,
        default: 'current',
    },
    periodInfo: {
        type: Object,
        required: false,
    },
});

// Usar dados do backend
const dashboard = ref(props.dashboard);
const comparison = ref(props.comparison);

// Watchers para atualizar dados quando props mudarem
watch(() => props.dashboard, (newDashboard) => {
    dashboard.value = newDashboard;
}, { deep: true });

watch(() => props.comparison, (newComparison) => {
    comparison.value = newComparison;
}, { deep: true });

watch(() => props.selectedPeriod, (newPeriod) => {
    selectedPeriod.value = newPeriod;
});

// Estado das abas para separar dados: individual | partner | unified
const activeTab = ref('individual');

// Estado das abas para transações recentes (independente)
const activeRecentTab = ref('individual');

// Estado do filtro de período
const selectedPeriod = ref(props.selectedPeriod || 'current');
const isLoading = ref(false);

// Função para trocar aba dos cards
const setActiveTab = (tab) => {
    activeTab.value = tab;
};

// Função para trocar aba das transações recentes
const setActiveRecentTab = (tab) => {
    activeRecentTab.value = tab;
};

// Função para aplicar filtro de período
const applyPeriodFilter = () => {
    isLoading.value = true;
    // Recarregar a página com o período selecionado
    router.get(route('dashboard'), { period: selectedPeriod.value }, {
        preserveState: false, // Importante: não preservar estado
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            isLoading.value = false;
        }
    });
};

// Função para obter transações da aba ativa das transações recentes
const getActiveTabTransactions = () => {
    // Se não tem parceiro, sempre retorna dados individuais
    if (!dashboard.value.has_partner) {
        return dashboard.value.recent_transactions.individual || [];
    }
    
    switch (activeRecentTab.value) {
        case 'individual':
            return dashboard.value.recent_transactions.individual || [];
        case 'partner':
            return dashboard.value.recent_transactions.partner || [];
        case 'unified':
            return dashboard.value.recent_transactions.unified || [];
        default:
            return dashboard.value.recent_transactions.individual || [];
    }
};

// Função para obter dados da aba ativa
const getActiveTabData = () => {
    // Se não tem parceiro, sempre retorna dados individuais
    if (!dashboard.value.has_partner) {
        return dashboard.value.individual;
    }
    
    switch (activeTab.value) {
        case 'individual':
            return dashboard.value.individual;
        case 'partner':
            return dashboard.value.partner;
        case 'unified':
            return dashboard.value.unified;
        default:
            return dashboard.value.individual;
    }
};
</script>

<template>
    <AppLayout title="Dashboard">
        <template #header>
                <div class="flex items-center justify-between">
                    <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                            Dashboard Financeiro
            </h2>
                        <div class="text-sm text-gray-500 mt-1">
                            <span v-if="dashboard.has_partner">
                                Olá, {{ auth.user.name }}! 👋
                                <span class="text-blue-600 font-medium">• Parceiro: {{ dashboard.partner_name }}</span>
                            </span>
                            <span v-else>
                                Olá, {{ auth.user.name }}! 👋
                            </span>
                        </div>
                    </div>
                    
                    <!-- Filtros por Período - Melhor posicionado -->
                    <div class="flex items-center space-x-3">
                        <label class="text-sm font-medium text-gray-700">Período:</label>
                        <select v-model="selectedPeriod" @change="applyPeriodFilter" :disabled="isLoading" class="text-sm border border-gray-300 rounded-lg px-4 py-2 bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 min-w-[180px] disabled:opacity-50 disabled:cursor-not-allowed">
                            <option value="current">📅 Mês Atual</option>
                            <option value="last">📅 Mês Anterior</option>
                            <option value="last3">📊 Últimos 3 Meses</option>
                            <option value="last6">📈 Últimos 6 Meses</option>
                            <option value="year">🗓️ Ano Atual</option>
                            <option value="custom">⚙️ Período Personalizado</option>
                        </select>
                        <div v-if="isLoading" class="text-xs text-blue-600 bg-blue-100 px-2 py-1 rounded flex items-center">
                            <svg class="animate-spin -ml-1 mr-1 h-3 w-3 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Carregando...
                        </div>
                        <div v-else-if="periodInfo" class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded">
                            {{ periodInfo.description }}
                        </div>
                    </div>
                </div>
            
            <!-- Abas para separar dados: Individual | Parceiro | Unificado -->
            <div v-if="dashboard.has_partner" class="mt-4 border-b border-gray-200">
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
                        👤 Apenas Seus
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
                        👥 Do Parceiro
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
                        📊 Unificado
                    </button>
                </nav>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <!-- Cards de Resumo -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Saldo Real (Unificado) -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 hover:shadow-md transition-all duration-300 fade-in">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Saldo Real</p>
                                <p class="text-2xl font-bold text-blue-600">R$ {{ getActiveTabData().real_balance.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}</p>
                                <p class="text-xs text-gray-500">
                                    <span v-if="activeTab === 'individual'">Suas transações</span>
                                    <span v-else-if="activeTab === 'partner'">Transações do parceiro</span>
                                    <span v-else>Unificado (você + parceiro)</span>
                                </p>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Saldo Projetado (Unificado) -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 hover:shadow-md transition-all duration-300 fade-in">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Saldo Projetado</p>
                                <p class="text-2xl font-bold text-purple-600">R$ {{ getActiveTabData().projected_balance.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}</p>
                                <p class="text-xs text-gray-500">
                                    <span v-if="activeTab === 'individual'">+ suas pendentes</span>
                                    <span v-else-if="activeTab === 'partner'">+ pendentes do parceiro</span>
                                    <span v-else>+ pendentes (unificado)</span>
                                </p>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Receitas Aprovadas (Unificadas) -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 hover:shadow-md transition-all duration-300 fade-in">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Receitas</p>
                                <p class="text-2xl font-bold text-green-600">R$ {{ getActiveTabData().approved_income.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}</p>
                                <p class="text-xs text-gray-500">
                                    <span v-if="activeTab === 'individual'">Suas receitas</span>
                                    <span v-else-if="activeTab === 'partner'">Receitas do parceiro</span>
                                    <span v-else>Aprovadas (unificado)</span>
                                </p>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Despesas Aprovadas (Unificadas) -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 hover:shadow-md transition-all duration-300 fade-in">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Despesas</p>
                                <p class="text-2xl font-bold text-red-600">R$ {{ getActiveTabData().approved_expenses.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}</p>
                                <p class="text-xs text-gray-500">
                                    <span v-if="activeTab === 'individual'">Suas despesas</span>
                                    <span v-else-if="activeTab === 'partner'">Despesas do parceiro</span>
                                    <span v-else>Aprovadas (unificado)</span>
                                </p>
                            </div>
                            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Indicadores de Transações Pendentes -->
                <div v-if="getActiveTabData().total_pending_transactions > 0" class="bg-yellow-50 border border-yellow-200 rounded-xl p-6">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-yellow-100 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-yellow-800">Transações Pendentes</h3>
                                <p class="text-sm text-yellow-700">
                                    <span v-if="activeTab === 'individual'">{{ getActiveTabData().total_pending_transactions }} suas transações pendentes</span>
                                    <span v-else-if="activeTab === 'partner'">{{ getActiveTabData().total_pending_transactions }} transações do parceiro pendentes</span>
                                    <span v-else>{{ getActiveTabData().total_pending_transactions }} transações pendentes (unificado)</span>
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-bold text-yellow-800">
                                R$ {{ getActiveTabData().pending_balance.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}
                            </p>
                            <p class="text-xs text-yellow-600">
                                +{{ getActiveTabData().pending_income.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }} / 
                                -{{ getActiveTabData().pending_expenses.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}
                            </p>
                            <div class="mt-2">
                                <Link :href="route('transactions.index', { status: 'pending' })" class="inline-flex items-center px-3 py-1 bg-yellow-100 hover:bg-yellow-200 text-yellow-800 text-xs font-medium rounded-full transition-colors">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                    Gerenciar
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ações Rápidas -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 fade-in">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Ações Rápidas</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <Link :href="route('transactions.create')" class="flex items-center justify-center p-4 bg-green-50 hover:bg-green-100 rounded-lg transition-colors group">
                                <div class="text-center">
                                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-2 group-hover:bg-green-200 transition-colors">
                                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                        </svg>
                                    </div>
                                    <p class="font-medium text-gray-900">Nova Receita</p>
                                </div>
                            </Link>
                            <Link :href="route('transactions.create')" class="flex items-center justify-center p-4 bg-red-50 hover:bg-red-100 rounded-lg transition-colors group">
                                <div class="text-center">
                                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-2 group-hover:bg-red-200 transition-colors">
                                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                                        </svg>
                                    </div>
                                    <p class="font-medium text-gray-900">Nova Despesa</p>
                                </div>
                            </Link>
                            <Link :href="route('transactions.index')" class="flex items-center justify-center p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors group">
                                <div class="text-center">
                                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-2 group-hover:bg-blue-200 transition-colors">
                                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                        </svg>
                                    </div>
                                    <p class="font-medium text-gray-900">Relatórios</p>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Grid Principal -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    <!-- Transações Recentes -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 fade-in">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-900">Transações Recentes</h3>
                            <p class="text-sm text-gray-600">Últimas movimentações</p>
                        </div>
                        
                        <!-- Abas para Transações Recentes -->
                        <div v-if="dashboard.has_partner" class="px-6 border-b border-gray-200">
                            <nav class="-mb-px flex space-x-6">
                                <button
                                    @click="setActiveRecentTab('individual')"
                                    :class="[
                                        activeRecentTab === 'individual'
                                            ? 'border-blue-500 text-blue-600'
                                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                        'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
                                    ]"
                                >
                                    👤 Suas
                                </button>
                                <button
                                    @click="setActiveRecentTab('partner')"
                                    :class="[
                                        activeRecentTab === 'partner'
                                            ? 'border-blue-500 text-blue-600'
                                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                        'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
                                    ]"
                                >
                                    👥 Parceiro
                                </button>
                                <button
                                    @click="setActiveRecentTab('unified')"
                                    :class="[
                                        activeRecentTab === 'unified'
                                            ? 'border-blue-500 text-blue-600'
                                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                        'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
                                    ]"
                                >
                                    📊 Todas
                                </button>
                            </nav>
                        </div>
                        
                        <div class="p-6">
                            <div v-if="getActiveTabTransactions().length === 0" class="text-center py-8">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <h3 class="mt-2 text-sm font-medium text-gray-900">Nenhuma transação encontrada</h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    <span v-if="activeRecentTab === 'individual'">Você ainda não tem transações recentes.</span>
                                    <span v-else-if="activeRecentTab === 'partner'">Seu parceiro ainda não tem transações recentes.</span>
                                    <span v-else>Nenhuma transação recente encontrada.</span>
                                </p>
                            </div>
                            <div v-else class="space-y-4">
                                <div v-for="transaction in getActiveTabTransactions()" :key="transaction.id" 
                                     class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-10 h-10 rounded-full flex items-center justify-center"
                                             :class="transaction.amount > 0 ? 'bg-green-100' : 'bg-red-100'">
                                            <svg class="w-5 h-5" :class="transaction.amount > 0 ? 'text-green-600' : 'text-red-600'" 
                                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                                      :d="transaction.amount > 0 ? 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1' : 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'"></path>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900">{{ transaction.description }}</p>
                                            <p class="text-sm text-gray-500">{{ transaction.category }} • {{ new Date(transaction.date).toLocaleDateString('pt-BR') }}</p>
                                            <div class="flex items-center space-x-2 mt-1">
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
                                                      :class="{
                                                        'bg-green-100 text-green-800': transaction.status === 'approved',
                                                        'bg-yellow-100 text-yellow-800': transaction.status === 'pending',
                                                        'bg-red-100 text-red-800': transaction.status === 'rejected'
                                                      }">
                                                    {{ transaction.status_label }}
                                                </span>
                                                <span v-if="!transaction.is_own_transaction" class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    {{ transaction.created_by_name }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold" :class="transaction.amount > 0 ? 'text-green-600' : 'text-red-600'">
                                            {{ transaction.amount > 0 ? '+' : '' }}R$ {{ Math.abs(transaction.amount).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-4 pt-4 border-t border-gray-200">
                                <Link :href="route('transactions.index')" class="w-full btn-primary text-sm block text-center">
                                    Ver Todas as Transações
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Transações Pendentes para Aprovação -->
                    <div v-if="dashboard.pending_for_approval && dashboard.pending_for_approval.length > 0" class="bg-white rounded-xl shadow-sm border border-gray-200 fade-in">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-900">Aguardando Aprovação</h3>
                            <p class="text-sm text-gray-600">Transações do seu parceiro</p>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <div v-for="transaction in dashboard.pending_for_approval" :key="transaction.id" 
                                     class="flex items-center justify-between p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition-colors">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-10 h-10 rounded-full flex items-center justify-center"
                                             :class="transaction.amount > 0 ? 'bg-green-100' : 'bg-red-100'">
                                            <svg class="w-5 h-5" :class="transaction.amount > 0 ? 'text-green-600' : 'text-red-600'" 
                                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                                      :d="transaction.amount > 0 ? 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1' : 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'"></path>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900">{{ transaction.description }}</p>
                                            <p class="text-sm text-gray-500">{{ transaction.category }} • {{ new Date(transaction.date).toLocaleDateString('pt-BR') }}</p>
                                            <p class="text-xs text-yellow-600">Por: {{ transaction.created_by_name }}</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold" :class="transaction.amount > 0 ? 'text-green-600' : 'text-red-600'">
                                            {{ transaction.amount > 0 ? '+' : '' }}R$ {{ Math.abs(transaction.amount).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-4 pt-4 border-t border-gray-200">
                                <Link :href="route('transactions.index')" class="w-full btn-primary text-sm block text-center">
                                    Gerenciar Aprovações
                                </Link>
                </div>
                        </div>
                    </div>

                </div>

                <!-- Indicadores Avançados -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 fade-in">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Indicadores Avançados</h3>
                        <p class="text-sm text-gray-600">Crescimento e tendências financeiras</p>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Crescimento Mensal -->
                            <div class="text-center">
                                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                    </svg>
                                </div>
                                <h4 class="font-semibold text-gray-900">Crescimento Mensal</h4>
                                <p class="text-2xl font-bold" :class="getActiveTabData().monthly_growth >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ getActiveTabData().monthly_growth >= 0 ? '+' : '' }}{{ getActiveTabData().monthly_growth.toFixed(1) }}%
                                </p>
                                <p class="text-sm text-gray-500">vs mês anterior</p>
                            </div>

                            <!-- Tendência de Receitas -->
                            <div class="text-center">
                                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                    </svg>
                                </div>
                                <h4 class="font-semibold text-gray-900">Tendência Receitas</h4>
                                <p class="text-2xl font-bold" :class="getActiveTabData().income_trend >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ getActiveTabData().income_trend >= 0 ? '+' : '' }}{{ getActiveTabData().income_trend.toFixed(1) }}%
                                </p>
                                <p class="text-sm text-gray-500">últimos 3 meses</p>
                            </div>

                            <!-- Tendência de Despesas -->
                            <div class="text-center">
                                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                    </svg>
                                </div>
                                <h4 class="font-semibold text-gray-900">Tendência Despesas</h4>
                                <p class="text-2xl font-bold" :class="getActiveTabData().expense_trend <= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ getActiveTabData().expense_trend >= 0 ? '+' : '' }}{{ getActiveTabData().expense_trend.toFixed(1) }}%
                                </p>
                                <p class="text-sm text-gray-500">últimos 3 meses</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráficos -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Gráfico de Receitas vs Despesas -->
                    <DashboardChart
                        :title="dashboard.has_partner ? 'Receitas vs Despesas' : 'Suas Receitas vs Despesas'"
                        type="bar"
                        :data="dashboard.chart_data"
                        :tabs="dashboard.has_partner ? [
                            { key: 'individual', label: '👤 Suas' },
                            { key: 'partner', label: '👥 Parceiro' },
                            { key: 'unified', label: '📊 Unificado' }
                        ] : []"
                        data-key="income_vs_expenses"
                    />
                    
                    <!-- Gráfico de Tendência Mensal -->
                    <DashboardChart
                        :title="dashboard.has_partner ? 'Tendência dos Últimos 6 Meses' : 'Sua Evolução dos Últimos 6 Meses'"
                        type="line"
                        :data="dashboard.chart_data"
                        :tabs="dashboard.has_partner ? [
                            { key: 'individual', label: '👤 Suas' },
                            { key: 'partner', label: '👥 Parceiro' },
                            { key: 'unified', label: '📊 Unificado' }
                        ] : []"
                        data-key="monthly_trend"
                    />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
