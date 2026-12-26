<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import DashboardChart from '@/Components/DashboardChart.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ShowGoalModal from '@/Components/ShowGoalModal.vue';
import ShowTransactionModal from '@/Components/ShowTransactionModal.vue';
import CreateTransactionModal from '@/Components/CreateTransactionModal.vue';
import EditTransactionModal from '@/Components/EditTransactionModal.vue';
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
    /** Transações completas das listas, por id, para o modal de detalhes. */
    transactionDetails: {
        type: [Object, Array],
        default: () => ({}),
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
const openTransactionModal = ({ id }) => {
    // As listas trazem só um resumo; o modal precisa da transação completa
    const transaction = props.transactionDetails[id];
    if (!transaction) return;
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
            only: ['dashboard', 'transactionDetails'],
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                const updated = props.transactionDetails[selectedTransaction.value?.id];
                if (updated) {
                    selectedTransaction.value = updated;
                }
            },
        });
    }
};

// Edição a partir do modal de detalhes; ao salvar, o servidor leva a Transações
const transactionToEdit = ref(null);

const editTransaction = (transaction) => {
    closeTransactionModal();
    transactionToEdit.value = transaction;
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

const pageTitle = computed(() => (props.dashboard.has_partner ? 'Nosso painel' : 'Seu painel'));

const greeting = computed(() => (props.dashboard.has_partner
    ? `Olá, ${props.auth.user.name}. Finanças de vocês em um só lugar, com ${props.dashboard.partner_name}.`
    : `Olá, ${props.auth.user.name}. Suas finanças em um só lugar.`));

const perspectiveTabs = [
    { id: 'individual', label: 'Seus', icon: 'person-outline' },
    { id: 'partner', label: 'Do parceiro', icon: 'people-outline' },
    { id: 'unified', label: 'De vocês dois', icon: 'layers-outline' },
];

const chartTabs = computed(() => (props.dashboard.has_partner
    ? [
        { key: 'individual', label: 'Suas' },
        { key: 'partner', label: 'Parceiro' },
        { key: 'unified', label: 'Unificado' },
    ]
    : []));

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
    <AppLayout title="Início" :on-create-transaction="props.categories ? openCreateTransactionModal : null">
        <PageContainer>
            <PageHeader :title="pageTitle" :subtitle="greeting">
                <template #actions>
                    <div class="flex flex-wrap items-center gap-2">
                        <label for="dashboard-period" class="text-sm font-semibold text-surface">Período</label>
                        <select
                            id="dashboard-period"
                            v-model="selectedPeriod"
                            :disabled="isLoading"
                            class="input-theme min-h-[44px] text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                            @change="selectedPeriod !== 'custom' && applyPeriodFilter()"
                        >
                            <option value="current">Mês Atual</option>
                            <option value="last">Mês Anterior</option>
                            <option value="last3">Últimos 3 Meses</option>
                            <option value="last6">Últimos 6 Meses</option>
                            <option value="year">Ano Atual</option>
                            <option value="custom">Período Personalizado</option>
                        </select>
                        <template v-if="selectedPeriod === 'custom'">
                            <label for="dashboard-start" class="text-xs text-secondary">De</label>
                            <input id="dashboard-start" v-model="customStartDate" type="date" class="input-theme min-h-[44px] text-sm" />
                            <label for="dashboard-end" class="text-xs text-secondary">Até</label>
                            <input id="dashboard-end" v-model="customEndDate" type="date" class="input-theme min-h-[44px] text-sm" />
                            <button type="button" class="btn-primary" :disabled="isLoading" @click="applyPeriodFilter">
                                Aplicar
                            </button>
                        </template>
                        <span v-if="isLoading" role="status" class="loading-indicator inline-flex items-center gap-1 text-xs px-2 py-1 rounded">
                            <ion-icon name="sync-outline" class="w-4 h-4 animate-spin" aria-hidden="true"></ion-icon>
                            Carregando...
                        </span>
                        <span v-else-if="periodInfo && selectedPeriod !== 'custom'" class="period-info text-xs text-secondary px-2 py-1 rounded hidden sm:inline">
                            {{ periodInfo.description }}
                        </span>
                    </div>
                </template>
            </PageHeader>

            <!-- Abas de perspectiva (só com parceiro) -->
            <div v-if="dashboard.has_partner" class="flex gap-6 overflow-x-auto border-b border-theme" role="group" aria-label="De quem são os números">
                <button
                    v-for="tab in perspectiveTabs"
                    :key="tab.id"
                    type="button"
                    class="tab-btn"
                    :aria-pressed="activeTab === tab.id"
                    @click="setActiveTab(tab.id)"
                >
                    <ion-icon :name="tab.icon" class="w-4 h-4 pointer-events-none" aria-hidden="true"></ion-icon>
                    {{ tab.label }}
                </button>
            </div>

            <div class="space-y-6 transition-opacity" :class="{ 'opacity-60': isLoading }" :aria-busy="isLoading">
                <!-- Pendências: sempre no topo (com e sem parceiro) -->
                <DashboardCollaborationPending
                    v-if="(dashboard.pending_for_approval || []).length > 0"
                    :pending-for-approval="dashboard.pending_for_approval || []"
                    :is-loading="isLoadingTransaction"
                    :has-partner="dashboard.has_partner"
                    @open-transaction="openTransactionModal"
                />

                <div v-if="upcomingGoalsCount > 0" class="flex flex-wrap gap-2">
                    <span class="badge-info inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm">
                        <ion-icon name="calendar-outline" class="w-4 h-4" aria-hidden="true"></ion-icon>
                        {{ upcomingGoalsCount }} {{ upcomingGoalsCount === 1 ? 'meta próxima' : 'metas próximas' }} do prazo
                    </span>
                </div>

                <!-- Saldo do período em painel único -->
                <section aria-label="Resumo do período">
                    <DashboardStatsCards
                        :active-tab-data="activeTabData"
                        :active-tab="activeTab"
                        :has-partner="dashboard.has_partner"
                    />
                    <DashboardPendingIndicator
                        v-if="!dashboard.has_partner && activeTabData.total_pending_transactions > 0"
                        :active-tab-data="activeTabData"
                        :active-tab="activeTab"
                    />
                </section>

                <!-- Atalhos (no celular ficam no "+" da barra inferior) -->
                <div class="hidden md:block">
                    <DashboardQuickActions
                        @create-income="openCreateTransactionModal('income')"
                        @create-expense="openCreateTransactionModal('expense')"
                    />
                </div>

                <DashboardCollapsibleSection
                    title="Movimentações e metas"
                    :default-expanded="true"
                    storage-key="dashboard-transactions-goals"
                >
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-6">
                        <div class="min-w-0 lg:col-span-2">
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
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 lg:gap-6 mt-4 lg:mt-6">
                        <DashboardChart
                            :title="dashboard.has_partner ? 'Receitas vs despesas' : 'Suas receitas vs despesas'"
                            type="bar"
                            :data="dashboard.chart_data"
                            :tabs="chartTabs"
                            :active-tab="dashboard.has_partner ? activeTab : null"
                            data-key="income_vs_expenses"
                            @update:activeTab="setActiveTab"
                        />
                        <DashboardChart
                            :title="dashboard.has_partner ? 'Tendência dos últimos 6 meses' : 'Sua evolução nos últimos 6 meses'"
                            type="line"
                            :data="dashboard.chart_data"
                            :tabs="chartTabs"
                            :active-tab="dashboard.has_partner ? activeTab : null"
                            data-key="monthly_trend"
                            @update:activeTab="setActiveTab"
                        />
                    </div>
                </DashboardCollapsibleSection>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-6 gap-y-4">
                    <div class="min-w-0">
                        <DashboardCollapsibleSection
                            title="Linha do tempo"
                            :default-expanded="true"
                            storage-key="dashboard-timeline"
                        >
                            <DashboardTimeline :events="dashboard.timeline || []" />
                        </DashboardCollapsibleSection>
                    </div>
                    <div class="min-w-0 flex flex-col gap-4">
                        <div>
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
                        </div>
                        <div v-if="dashboard.financial_health">
                            <DashboardCollapsibleSection
                                :title="dashboard.has_partner ? 'Saúde financeira de vocês' : 'Sua saúde financeira'"
                                :default-expanded="true"
                                storage-key="dashboard-financial-health"
                            >
                                <DashboardFinancialHealth :health="dashboard.financial_health" />
                            </DashboardCollapsibleSection>
                        </div>
                    </div>
                </div>
            </div>
        </PageContainer>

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

        <!-- Modal de Detalhes da Transação -->
        <ShowTransactionModal
            v-if="selectedTransaction"
            :show="showTransactionModal"
            :transaction="selectedTransaction"
            :auth="auth"
            :has-partner="dashboard.has_partner"
            @close="closeTransactionModal"
            @refresh="handleTransactionRefreshed"
            @edit="editTransaction"
        />

        <EditTransactionModal
            v-if="transactionToEdit && props.categories"
            :show="true"
            :transaction="transactionToEdit"
            :categories="props.categories"
            @close="transactionToEdit = null"
        />
    </AppLayout>
</template>
