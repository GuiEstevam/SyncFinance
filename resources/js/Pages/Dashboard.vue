<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    dashboard: {
        type: Object,
        required: true,
    },
});

// Usar dados do backend em vez de dados mockados
const balance = ref(props.dashboard.balance);
const monthlyIncome = ref(props.dashboard.monthly_income);
const monthlyExpenses = ref(props.dashboard.monthly_expenses);
const recentTransactions = ref(props.dashboard.recent_transactions);
const goals = ref(props.dashboard.goals);
</script>

<template>
    <AppLayout title="Dashboard">
        <template #header>
            <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Dashboard Financeiro
            </h2>
                <div class="text-sm text-gray-500">
                    Bem-vindo de volta! 👋
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <!-- Cards de Resumo -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Saldo Atual -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 hover:shadow-md transition-all duration-300 fade-in">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Saldo Atual</p>
                                <p class="text-2xl font-bold text-blue-600">R$ {{ balance.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}</p>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Receitas do Mês -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 hover:shadow-md transition-all duration-300 fade-in">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Receitas do Mês</p>
                                <p class="text-2xl font-bold text-green-600">R$ {{ monthlyIncome.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}</p>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Despesas do Mês -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 hover:shadow-md transition-all duration-300 fade-in">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Despesas do Mês</p>
                                <p class="text-2xl font-bold text-red-600">R$ {{ monthlyExpenses.toLocaleString('pt-BR', { minimumFractionDigits: 2 }) }}</p>
                            </div>
                            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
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
                        <div class="p-6">
                            <div class="space-y-4">
                                <div v-for="transaction in recentTransactions" :key="transaction.id" 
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
                                <button class="w-full btn-primary text-sm">
                                    Ver Todas as Transações
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Metas Financeiras -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 fade-in">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-900">Metas Financeiras</h3>
                            <p class="text-sm text-gray-600">Objetivos do casal</p>
                        </div>
                        <div class="p-6">
                            <div class="space-y-6">
                                <div v-for="goal in goals" :key="goal.id" class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <h4 class="font-medium text-gray-900">{{ goal.title }}</h4>
                                        <span class="text-sm text-gray-500">{{ goal.progress }}%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-gradient-to-r from-blue-500 to-purple-600 h-2 rounded-full transition-all duration-500" 
                                             :style="{ width: goal.progress + '%' }"></div>
                                    </div>
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>R$ {{ goal.current.toLocaleString('pt-BR') }}</span>
                                        <span>R$ {{ goal.target.toLocaleString('pt-BR') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-6 pt-4 border-t border-gray-200">
                                <button class="w-full btn-primary text-sm">
                                    Gerenciar Metas
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ações Rápidas -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 fade-in">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Ações Rápidas</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <button class="flex items-center justify-center p-4 bg-green-50 hover:bg-green-100 rounded-lg transition-colors group">
                                <div class="text-center">
                                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-2 group-hover:bg-green-200 transition-colors">
                                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                        </svg>
                                    </div>
                                    <p class="font-medium text-gray-900">Nova Receita</p>
                                </div>
                            </button>
                            <button class="flex items-center justify-center p-4 bg-red-50 hover:bg-red-100 rounded-lg transition-colors group">
                                <div class="text-center">
                                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-2 group-hover:bg-red-200 transition-colors">
                                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                                        </svg>
                                    </div>
                                    <p class="font-medium text-gray-900">Nova Despesa</p>
                                </div>
                            </button>
                            <button class="flex items-center justify-center p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors group">
                                <div class="text-center">
                                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-2 group-hover:bg-blue-200 transition-colors">
                                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                        </svg>
                                    </div>
                                    <p class="font-medium text-gray-900">Relatórios</p>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AppLayout>
</template>
