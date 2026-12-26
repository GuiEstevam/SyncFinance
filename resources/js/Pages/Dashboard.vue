<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import DashboardChart from '@/Components/DashboardChart.vue';
import ShowGoalModal from '@/Components/ShowGoalModal.vue';
import ShowTransactionModal from '@/Components/ShowTransactionModal.vue';
import CreateTransactionModal from '@/Components/CreateTransactionModal.vue';
import DashboardStatsCards from '@/Components/Dashboard/DashboardStatsCards.vue';
import DashboardPendingIndicator from '@/Components/Dashboard/DashboardPendingIndicator.vue';
import DashboardQuickActions from '@/Components/Dashboard/DashboardQuickActions.vue';
import DashboardRecentTransactions from '@/Components/Dashboard/DashboardRecentTransactions.vue';
import DashboardGoals from '@/Components/Dashboard/DashboardGoals.vue';
import DashboardAdvancedIndicators from '@/Components/Dashboard/DashboardAdvancedIndicators.vue';
import DashboardCollaborationPending from '@/Components/Dashboard/DashboardCollaborationPending.vue';
import DashboardFinancialHealth from '@/Components/Dashboard/DashboardFinancialHealth.vue';
import DashboardFutureVision from '@/Components/Dashboard/DashboardFutureVision.vue';
import DashboardTimeline from '@/Components/Dashboard/DashboardTimeline.vue';
import DashboardBottomActionBar from '@/Components/Dashboard/DashboardBottomActionBar.vue';
import DashboardCollapsibleSection from '@/Components/Dashboard/DashboardCollapsibleSection.vue';
import { useDashboardTabs } from '@/composables/useDashboardTabs';
import { formatCurrency, parseCalendarDate, toDateInputValue } from '@/utils/formatters';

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
    activeGoals: {
        type: Array,
        default: () => [],
    },
    goalStatistics: {
        type: Object,
        required: false,
    },
    categories: {
        type: Object,
        required: false,
    },
});

// Usar dados do backend diretamente das props (computed é mais eficiente)
// Removidos watchers deep:true desnecessários - usar computed quando possível
const dashboard = computed(() => props.dashboard);
const comparison = computed(() => props.comparison);

// Usar composable para gerenciar abas (inicializar com valor das props)
const { activeTab, activeRecentTab, setActiveTab, setActiveRecentTab } = useDashboardTabs(props.dashboard?.has_partner || false);

// Watcher para selectedPeriod (sincronizar com prop)
watch(() => props.selectedPeriod, (newPeriod) => {
    selectedPeriod.value = newPeriod;
    if (newPeriod === 'custom' && !customStartDate.value && !customEndDate.value) {
        const now = new Date();
        customStartDate.value = `${toDateInputValue(now).slice(0, 7)}-01`;
        customEndDate.value = toDateInputValue(now);
    }
});

// Inicializar datas custom a partir de periodInfo quando vier do backend
watch(() => props.periodInfo, (info) => {
    if (info && props.selectedPeriod === 'custom' && info.start_date && info.end_date) {
        const parsePtBr = (s) => {
            const [d, m, y] = String(s).split('/');
            return y && m && d ? `${y}-${m.padStart(2, '0')}-${d.padStart(2, '0')}` : '';
        };
        customStartDate.value = parsePtBr(info.start_date) || customStartDate.value;
        customEndDate.value = parsePtBr(info.end_date) || customEndDate.value;
    }
}, { immediate: true });

// Notificações de metas próximas do prazo
onMounted(() => {
    if (props.activeGoals && props.activeGoals.length > 0) {
        props.activeGoals.forEach(goal => {
            if (goal.progress?.upcoming && !goal.progress?.achieved) {
                const targetDate = goal.target_date ? parseCalendarDate(goal.target_date) : null;
                const daysUntil = targetDate
                    ? Math.ceil((targetDate - new Date()) / (1000 * 60 * 60 * 24))
                    : null;

                if (daysUntil !== null && daysUntil <= 30) {
                    window.showToast(
                        `Meta "${goal.name}" está próxima do prazo! Faltam ${daysUntil} dia(s).`,
                        daysUntil <= 7 ? 'warning' : 'info',
                        8000
                    );
                }
            }

            if (goal.progress?.achieved && goal.status === 'active') {
                window.showToast(
                    `Parabéns! Você atingiu a meta "${goal.name}"!`,
                    'success',
                    8000
                );
            }
        });
    }
});

// Estado do filtro de período
const selectedPeriod = ref(props.selectedPeriod || 'current');
const customStartDate = ref('');
const customEndDate = ref('');
const isLoading = ref(false);

// Estado do modal de metas
const showGoalModal = ref(false);
const selectedGoal = ref(null);

// Estado do modal de transações
const showTransactionModal = ref(false);
const selectedTransaction = ref(null);
const isLoadingTransaction = ref(false);

// Estado do modal de criação de transações
const showCreateTransactionModal = ref(false);
const createTransactionType = ref('expense'); // 'income' ou 'expense'

// Função para aplicar filtro de período
const applyPeriodFilter = () => {
    if (selectedPeriod.value === 'custom' && (!customStartDate.value || !customEndDate.value)) {
        window.showToast('Selecione a data inicial e final do período.', 'warning');
        return;
    }
    if (selectedPeriod.value === 'custom' && new Date(customStartDate.value) > new Date(customEndDate.value)) {
        window.showToast('A data inicial deve ser anterior à data final.', 'warning');
        return;
    }
    isLoading.value = true;
    const params = { period: selectedPeriod.value };
    if (selectedPeriod.value === 'custom') {
        params.start_date = customStartDate.value;
        params.end_date = customEndDate.value;
    }
    router.get(route('dashboard'), params, {
        preserveState: false,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            isLoading.value = false;
        }
    });
};

// Função para abrir modal de meta
const openGoalModal = (goal) => {
    selectedGoal.value = goal;
    showGoalModal.value = true;
};

// Função para fechar modal de meta
const closeGoalModal = () => {
    showGoalModal.value = false;
    selectedGoal.value = null;
};

// Função para atualizar meta após refresh
const handleGoalRefreshed = (updatedGoal) => {
    if (selectedGoal.value && selectedGoal.value.id === updatedGoal.id) {
        selectedGoal.value = updatedGoal;
    }
};

// Função para abrir modal de transação
const openTransactionModal = async (transaction) => {
    // Usar os dados da transação diretamente
    selectedTransaction.value = transaction;
    showTransactionModal.value = true;
};

// Função para fechar modal de transação
const closeTransactionModal = () => {
    showTransactionModal.value = false;
    selectedTransaction.value = null;
};

// Função para atualizar transação após refresh
const handleTransactionRefreshed = () => {
    if (selectedTransaction.value) {
        // Recarregar dados da transação
        router.reload({
            only: ['transaction'],
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => {
                if (page.props.transaction) {
                    selectedTransaction.value = page.props.transaction;
                }
            },
        });
    }
};

// Função para abrir modal de criação de transação
const openCreateTransactionModal = (type = 'expense') => {
    createTransactionType.value = type;
    showCreateTransactionModal.value = true;
};

// Função para fechar modal de criação de transação
const closeCreateTransactionModal = () => {
    showCreateTransactionModal.value = false;
};

// Função para lidar com transação criada
// O store redireciona para transactions.index com open_transaction_id no flash
const handleTransactionCreated = () => {
    closeCreateTransactionModal();
};

// Computed property para obter transações da aba ativa das transações recentes
const activeTabTransactions = computed(() => {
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
});

// Contagem de metas próximas do prazo (para mini-badge na sidebar)
const upcomingGoalsCount = computed(() => {
    return (props.activeGoals || []).filter(g => g.progress?.upcoming && !g.progress?.achieved).length;
});

// Computed property para obter dados da aba ativa
const activeTabData = computed(() => {
    // Garantir que dashboard.value existe
    if (!dashboard.value) {
        return {
            real_balance: 0,
            pending_balance: 0,
            projected_balance: 0,
            approved_income: 0,
            approved_expenses: 0,
            pending_income: 0,
            pending_expenses: 0,
            total_approved_transactions: 0,
            total_pending_transactions: 0,
            monthly_growth: 0,
            income_trend: 0,
            expense_trend: 0,
        };
    }

    // Se não tem parceiro, sempre retorna dados individuais
    if (!dashboard.value.has_partner) {
        return dashboard.value.individual || {};
    }

    switch (activeTab.value) {
        case 'individual':
            return dashboard.value.individual || {};
        case 'partner':
            return dashboard.value.partner || {};
        case 'unified':
            return dashboard.value.unified || {};
        default:
            return dashboard.value.individual || {};
    }
});
</script>

<template>
    <AppLayout title="Dashboard">
        <template #header>
                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="font-semibold text-xl text-surface leading-tight">
                            {{ dashboard.has_partner ? 'Nosso painel' : 'Seu painel' }}
                        </h2>
                        <div class="text-sm text-secondary mt-1">
                            <span v-if="dashboard.has_partner">
                                Olá, {{ auth.user.name }} — finanças de vocês em um só lugar com <span class="text-primary font-medium">{{ dashboard.partner_name }}</span>
                            </span>
                            <span v-else>
                                Olá, {{ auth.user.name }}. Suas finanças em um só lugar.
                            </span>
                        </div>
                    </div>

                    <!-- Filtros por Período -->
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:flex-wrap">
                        <div class="flex items-center gap-2">
                            <label class="text-sm font-medium text-surface shrink-0">Período:</label>
                            <select v-model="selectedPeriod" @change="selectedPeriod !== 'custom' && applyPeriodFilter()" :disabled="isLoading" class="flex-1 min-w-0 text-sm border border-theme rounded-lg px-4 py-2 bg-surface shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary disabled:opacity-50 disabled:cursor-not-allowed">
                                <option value="current">Mês Atual</option>
                                <option value="last">Mês Anterior</option>
                                <option value="last3">Últimos 3 Meses</option>
                                <option value="last6">Últimos 6 Meses</option>
                                <option value="year">Ano Atual</option>
                                <option value="custom">Período Personalizado</option>
                            </select>
                        </div>
                        <div v-if="selectedPeriod === 'custom'" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <label class="text-xs text-secondary shrink-0">De:</label>
                            <input
                                v-model="customStartDate"
                                type="date"
                                class="text-sm border border-theme rounded-lg px-3 py-2 bg-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                            />
                            <label class="text-xs text-secondary shrink-0">Até:</label>
                            <input
                                v-model="customEndDate"
                                type="date"
                                class="text-sm border border-theme rounded-lg px-3 py-2 bg-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                            />
                            <button
                                type="button"
                                @click="applyPeriodFilter"
                                :disabled="isLoading"
                                class="btn-primary text-sm py-2 px-4"
                            >
                                Aplicar
                            </button>
                        </div>
                        <div v-else class="flex items-center gap-2">
                            <div v-if="isLoading" class="text-xs px-2 py-1 rounded flex items-center loading-indicator">
                                <svg class="animate-spin -ml-1 mr-1 h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Carregando...
                            </div>
                            <div v-else-if="periodInfo" class="text-xs text-secondary px-2 py-1 rounded period-info hidden sm:block">
                                {{ periodInfo.description }}
                            </div>
                        </div>
                    </div>
                </div>

            <!-- Abas de perspectiva (só com parceiro) -->
            <div v-if="dashboard.has_partner" class="mt-4 border-b border-theme overflow-x-auto overflow-y-hidden">
                <nav class="-mb-px flex space-x-4 sm:space-x-8 dashboard-tabs-nav min-w-max">
                    <button
                        type="button"
                        @click="setActiveTab('individual')"
                        :class="[
                            activeTab === 'individual'
                                ? 'border-primary text-primary'
                                : 'border-transparent text-secondary hover:text-surface hover:border-theme',
                            'whitespace-nowrap py-1.5 px-1 border-b-2 font-medium text-sm cursor-pointer relative z-10'
                        ]"
                    >
                        <ion-icon name="person-outline" class="w-4 h-4 inline-block mr-1 pointer-events-none" :class="activeTab === 'individual' ? 'tab-icon-active' : 'tab-icon-inactive'"></ion-icon> Seus
                    </button>
                    <button
                        type="button"
                        @click="setActiveTab('partner')"
                        :class="[
                            activeTab === 'partner'
                                ? 'border-primary text-primary'
                                : 'border-transparent text-secondary hover:text-surface hover:border-theme',
                            'whitespace-nowrap py-1.5 px-1 border-b-2 font-medium text-sm cursor-pointer relative z-10'
                        ]"
                    >
                        <ion-icon name="people-outline" class="w-4 h-4 inline-block mr-1 pointer-events-none" :class="activeTab === 'partner' ? 'tab-icon-active' : 'tab-icon-inactive'"></ion-icon> Do parceiro
                    </button>
                    <button
                        type="button"
                        @click="setActiveTab('unified')"
                        :class="[
                            activeTab === 'unified'
                                ? 'border-primary text-primary'
                                : 'border-transparent text-secondary hover:text-surface hover:border-theme',
                            'whitespace-nowrap py-1.5 px-1 border-b-2 font-medium text-sm cursor-pointer relative z-10'
                        ]"
                    >
                        <ion-icon name="layers-outline" class="w-4 h-4 inline-block mr-1 pointer-events-none" :class="activeTab === 'unified' ? 'tab-icon-active' : 'tab-icon-inactive'"></ion-icon> De vocês dois
                    </button>
                </nav>
            </div>
        </template>

        <div class="pt-8 dashboard-content-with-bar">
            <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Coluna principal (2/3) -->
                    <div class="lg:col-span-2 space-y-6 dashboard-section">
                        <!-- Pendências: sempre no topo (com e sem parceiro) -->
                        <DashboardCollaborationPending
                            v-if="(dashboard.pending_for_approval || []).length > 0"
                            :pending-for-approval="dashboard.pending_for_approval || []"
                            :is-loading="isLoadingTransaction"
                            :has-partner="dashboard.has_partner"
                            @open-transaction="openTransactionModal"
                        />

                        <!-- Ações rápidas (ocultas em mobile - barra inferior) -->
                        <div class="hidden md:block">
                            <DashboardQuickActions
                                variant="pills"
                                @create-income="openCreateTransactionModal('income')"
                                @create-expense="openCreateTransactionModal('expense')"
                            />
                        </div>

                        <!-- Resumo do período (colapsável) -->
                        <DashboardCollapsibleSection
                            title="Resumo do período"
                            :default-expanded="true"
                            storage-key="dashboard-stats"
                        >
                            <DashboardStatsCards
                                :active-tab-data="activeTabData"
                                :active-tab="activeTab"
                            />
                            <DashboardPendingIndicator
                                v-if="!dashboard.has_partner && activeTabData.total_pending_transactions > 0"
                                :active-tab-data="activeTabData"
                                :active-tab="activeTab"
                            />
                        </DashboardCollapsibleSection>

                        <!-- Grid: transações recentes e metas (2 cols no mobile) -->
                        <DashboardCollapsibleSection
                            title="Movimentações e metas"
                            :default-expanded="true"
                            storage-key="dashboard-transactions-goals"
                        >
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 md:gap-6 dashboard-section dashboard-transactions-goals-grid">
                            <div class="min-w-0">
                            <DashboardRecentTransactions
                                :transactions="activeTabTransactions"
                                :active-recent-tab="activeRecentTab"
                                :has-partner="dashboard.has_partner"
                                :is-loading="isLoadingTransaction"
                                @set-recent-tab="setActiveRecentTab"
                                @open-transaction="openTransactionModal"
                            />
                            </div>
                            <div class="min-w-0">
                            <DashboardGoals
                                :goals="activeGoals"
                                :goal-statistics="goalStatistics"
                                :has-partner="dashboard.has_partner"
                                @open-goal="openGoalModal"
                            />
                            </div>
                        </div>
                        </DashboardCollapsibleSection>

                        <!-- Indicadores + gráficos (colapsável) -->
                        <DashboardCollapsibleSection
                            :title="dashboard.has_partner ? 'Números do período' : 'Resumo e tendências'"
                            :default-expanded="true"
                            storage-key="dashboard-indicators-charts"
                        >
                            <DashboardAdvancedIndicators
                                :active-tab-data="activeTabData"
                                :has-partner="dashboard.has_partner"
                                :compact="true"
                            />
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
                                <DashboardChart
                                    :title="dashboard.has_partner ? 'Receitas vs despesas' : 'Suas receitas vs despesas'"
                                    type="bar"
                                    :data="dashboard.chart_data"
                                    :tabs="dashboard.has_partner ? [
                                        { key: 'individual', label: 'Suas', icon: 'person' },
                                        { key: 'partner', label: 'Parceiro', icon: 'people' },
                                        { key: 'unified', label: 'Unificado', icon: 'bar-chart' }
                                    ] : []"
                                    :active-tab="dashboard.has_partner ? activeTab : null"
                                    data-key="income_vs_expenses"
                                    @update:activeTab="setActiveTab"
                                />
                                <DashboardChart
                                    :title="dashboard.has_partner ? 'Tendência dos últimos 6 meses' : 'Sua evolução nos últimos 6 meses'"
                                    type="line"
                                    :data="dashboard.chart_data"
                                    :tabs="dashboard.has_partner ? [
                                        { key: 'individual', label: 'Suas', icon: 'person' },
                                        { key: 'partner', label: 'Parceiro', icon: 'people' },
                                        { key: 'unified', label: 'Unificado', icon: 'bar-chart' }
                                    ] : []"
                                    :active-tab="dashboard.has_partner ? activeTab : null"
                                    data-key="monthly_trend"
                                    @update:activeTab="setActiveTab"
                                />
                            </div>
                        </DashboardCollapsibleSection>
                    </div>

                    <!-- Sidebar (1/3) - Visão geral e insights -->
                    <aside
                        class="lg:col-span-1 space-y-6 lg:sticky lg:top-6 lg:self-start"
                        role="complementary"
                        aria-label="Visão geral e insights"
                    >
                        <!-- Mini-badge colaborativo (só com parceiro) -->
                        <div
                            v-if="dashboard.has_partner && ((dashboard.pending_for_approval || []).length > 0 || upcomingGoalsCount > 0)"
                            class="flex flex-wrap gap-2"
                        >
                            <span
                                v-if="(dashboard.pending_for_approval || []).length > 0"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-medium bg-warning/15 text-warning border border-warning/30"
                            >
                                <ion-icon name="checkmark-done-outline" class="w-4 h-4" aria-hidden="true"></ion-icon>
                                {{ (dashboard.pending_for_approval || []).length }} {{ (dashboard.pending_for_approval || []).length === 1 ? 'item' : 'itens' }} para alinhar
                            </span>
                            <span
                                v-if="upcomingGoalsCount > 0"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-medium bg-primary/15 text-primary border border-primary/30"
                            >
                                <ion-icon name="calendar-outline" class="w-4 h-4" aria-hidden="true"></ion-icon>
                                {{ upcomingGoalsCount }} {{ upcomingGoalsCount === 1 ? 'meta' : 'metas' }} próxima(s) do prazo
                            </span>
                        </div>

                        <!-- Ordem em mobile: Timeline → Future Vision → Financial Health -->
                        <div class="flex flex-col gap-6 order-2 lg:order-none">
                            <DashboardCollapsibleSection
                                title="Linha do tempo"
                                :default-expanded="true"
                                storage-key="dashboard-timeline"
                            >
                                <DashboardTimeline
                                    :events="dashboard.timeline || []"
                                    :has-partner="dashboard.has_partner"
                                />
                            </DashboardCollapsibleSection>
                            <DashboardCollapsibleSection
                                :title="dashboard.has_partner ? 'Visão futura de vocês' : 'Sua visão futura'"
                                :default-expanded="true"
                                storage-key="dashboard-future-vision"
                            >
                                <DashboardFutureVision
                                    :stats="goalStatistics || {}"
                                    :has-partner="dashboard.has_partner"
                                />
                            </DashboardCollapsibleSection>
                            <DashboardCollapsibleSection
                                v-if="dashboard.financial_health"
                                :title="dashboard.has_partner ? 'Saúde financeira de vocês' : 'Sua saúde financeira'"
                                :default-expanded="true"
                                storage-key="dashboard-financial-health"
                            >
                                <DashboardFinancialHealth
                                    :health="dashboard.financial_health"
                                    :has-partner="dashboard.has_partner"
                                />
                            </DashboardCollapsibleSection>
                        </div>
                    </aside>
                </div>
            </div>
        </div>

        <!-- Modal de Detalhes da Meta -->
        <ShowGoalModal
            v-if="selectedGoal"
            :show="showGoalModal"
            :goal="selectedGoal"
            :goals="activeGoals"
            @close="closeGoalModal"
            @refresh="handleGoalRefreshed"
        />

        <!-- Modal de Criação de Transação -->
        <CreateTransactionModal
            v-if="props.categories"
            :show="showCreateTransactionModal"
            :categories="props.categories"
            :initial-type="createTransactionType"
            @close="closeCreateTransactionModal"
            @created="handleTransactionCreated"
        />

        <!-- Barra fixa inferior (mobile) -->
        <DashboardBottomActionBar
            @create-income="openCreateTransactionModal('income')"
            @create-expense="openCreateTransactionModal('expense')"
        />

        <!-- Modal de Detalhes da Transação -->
        <ShowTransactionModal
            v-if="selectedTransaction"
            :show="showTransactionModal"
            :transaction="selectedTransaction"
            :auth="auth"
            :has-partner="dashboard.has_partner"
            @close="closeTransactionModal"
            @refresh="handleTransactionRefreshed"
        />
    </AppLayout>
</template>
