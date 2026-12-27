<script setup>
import { computed, ref, onMounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import GoalCard from '@/Components/GoalCard.vue';
import GoalFormModal from '@/Components/GoalFormModal.vue';
import ShowGoalModal from '@/Components/ShowGoalModal.vue';
import { notifyGoalDeadlines } from '@/utils/goalDeadline';

const props = defineProps({
    goals: Array,
    statistics: Object,
    upcomingGoals: Array,
    filters: Object,
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard') },
    { label: 'Metas financeiras' },
];

const overdueCount = computed(() => (props.upcomingGoals || []).filter(g => g.progress?.overdue).length);
const upcomingCount = computed(() => (props.upcomingGoals || []).filter(g => g.progress?.upcoming && !g.progress?.achieved).length);

const statusFilter = ref(props.filters?.status || '');
const priorityFilter = ref(props.filters?.priority || '');
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDetailModal = ref(false);
const selectedGoal = ref(null);

const filteredGoals = computed(() => {
    let filtered = props.goals;

    if (statusFilter.value) {
        filtered = filtered.filter(goal => goal.status === statusFilter.value);
    }

    if (priorityFilter.value) {
        filtered = filtered.filter(goal => goal.priority === priorityFilter.value);
    }

    return filtered;
});

const isFiltering = ref(false);
const hasFilters = computed(() => Boolean(statusFilter.value || priorityFilter.value));

const visit = (params) => {
    router.get(route('goals.index'), params, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { isFiltering.value = true; },
        onFinish: () => { isFiltering.value = false; },
    });
};

const applyFilters = () => visit({
    status: statusFilter.value || null,
    priority: priorityFilter.value || null,
});

const clearFilters = () => {
    statusFilter.value = '';
    priorityFilter.value = '';
    visit({});
};

const handleShowGoal = (goal) => {
    selectedGoal.value = goal;
    showDetailModal.value = true;
};

const handleEditGoal = (goal) => {
    selectedGoal.value = goal;
    showEditModal.value = true;
};

const handleEditFromDetail = (goal) => {
    showDetailModal.value = false;
    selectedGoal.value = goal;
    showEditModal.value = true;
};

const handleGoalUpdated = (updatedGoal) => {
    // Recarregar lista de metas após atualização
    router.reload({
        only: ['goals'],
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            // Atualizar goal selecionado se ainda estiver aberto
            if (updatedGoal) {
                const foundGoal = props.goals?.find(g => g.id === updatedGoal.id) || updatedGoal;
                selectedGoal.value = foundGoal;
                // Se o modal de detalhes estiver aberto, manter aberto e atualizar
                if (showDetailModal.value) {
                    selectedGoal.value = foundGoal;
                }
            } else if (selectedGoal.value) {
                const foundGoal = props.goals?.find(g => g.id === selectedGoal.value.id);
                if (foundGoal) {
                    selectedGoal.value = foundGoal;
                }
            }
        },
    });
};

const handleGoalRefreshed = (updatedGoal) => {
    // Atualizar goal selecionado quando modal de detalhes atualizar
    if (selectedGoal.value && selectedGoal.value.id === updatedGoal.id) {
        selectedGoal.value = updatedGoal;
    }
};

const handleGoalCreated = (newGoal) => {
    if (!newGoal) return;
    // Usar a meta recebida diretamente ou buscar na lista após recarregar
    router.reload({
        only: ['goals'],
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            // Buscar a meta atualizada na lista
            const updatedGoal = props.goals?.find(g => g.id === newGoal.id) || newGoal;
            selectedGoal.value = updatedGoal;
            showDetailModal.value = true;
            showCreateModal.value = false;
        },
    });
};

// Verificar se há nova meta criada ou meta atualizada na flash message
onMounted(() => {
    const page = usePage();
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('create') === '1') {
        showCreateModal.value = true;
        const cleanUrl = route('goals.index');
        window.history.replaceState({}, '', cleanUrl);
    }

    // Verificar se há nova meta criada para abrir modal automaticamente
    if (page.props.flash?.newGoal) {
        const newGoal = page.props.flash.newGoal;
        selectedGoal.value = newGoal;
        showDetailModal.value = true;
        showCreateModal.value = false;
    } else if (page.props.flash?.updatedGoal) {
        const updatedGoal = page.props.flash.updatedGoal;
        // Buscar na lista atualizada
        const foundGoal = props.goals?.find(g => g.id === updatedGoal.id);
        if (foundGoal) {
            selectedGoal.value = foundGoal;
            showDetailModal.value = true;
            showEditModal.value = false;
        }
    }

    notifyGoalDeadlines(props.upcomingGoals);
});
</script>

<template>
    <AppLayout title="Metas financeiras">
        <PageContainer>
            <PageHeader
                title="Metas financeiras"
                subtitle="Gerencie seus objetivos financeiros"
                :breadcrumbs="breadcrumbItems"
            >
                <template #actions>
                    <button type="button" class="btn-primary w-full sm:w-auto" @click="showCreateModal = true">
                        <ion-icon name="add-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                        Nova meta
                    </button>
                </template>
            </PageHeader>

            <!-- Estatísticas -->
            <dl class="panel stat-panel">
                <div>
                    <dt class="text-sm font-medium text-secondary">Progresso total</dt>
                    <dd class="stat-hero text-surface">{{ Math.floor(statistics.total_progress) }}%</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-secondary">Total</dt>
                    <dd class="stat-value text-surface">{{ statistics.total }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-secondary">Ativas</dt>
                    <dd class="stat-value text-surface">{{ statistics.active }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-secondary">Concluídas</dt>
                    <dd class="stat-value text-surface">{{ statistics.completed }}</dd>
                </div>
            </dl>

            <!-- Alertas de prazo -->
            <div v-if="overdueCount > 0 || upcomingCount > 0" class="panel flex items-start gap-3 p-4 sm:px-5">
                <ion-icon name="warning-outline" class="h-6 w-6 shrink-0 text-warning" aria-hidden="true"></ion-icon>
                <div class="text-sm">
                    <h2 class="font-semibold text-surface">
                        {{ overdueCount > 0 ? 'Metas que pedem atenção' : 'Metas próximas do prazo' }}
                    </h2>
                    <p v-if="overdueCount > 0" class="text-secondary">
                        {{ overdueCount }} {{ overdueCount === 1 ? 'meta está' : 'metas estão' }} com o prazo vencido.
                    </p>
                    <p v-if="upcomingCount > 0" class="text-secondary">
                        {{ upcomingCount }} {{ upcomingCount === 1 ? 'meta vence' : 'metas vencem' }} nos próximos 30 dias.
                    </p>
                </div>
            </div>

            <!-- Filtros -->
            <div class="panel p-4 sm:p-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,16rem)_minmax(0,16rem)_auto] sm:items-end sm:justify-start">
                    <div>
                        <label for="goal-filter-status" class="mb-1.5 block text-sm font-semibold text-surface">Situação</label>
                        <select id="goal-filter-status" v-model="statusFilter" class="input-theme min-h-[44px] w-full" @change="applyFilters">
                            <option value="">Todas</option>
                            <option value="active">Ativa</option>
                            <option value="paused">Pausada</option>
                            <option value="completed">Concluída</option>
                            <option value="cancelled">Cancelada</option>
                        </select>
                    </div>
                    <div>
                        <label for="goal-filter-priority" class="mb-1.5 block text-sm font-semibold text-surface">Prioridade</label>
                        <select id="goal-filter-priority" v-model="priorityFilter" class="input-theme min-h-[44px] w-full" @change="applyFilters">
                            <option value="">Todas</option>
                            <option value="high">Alta</option>
                            <option value="medium">Média</option>
                            <option value="low">Baixa</option>
                        </select>
                    </div>
                    <button type="button" class="btn-secondary" :disabled="!hasFilters || isFiltering" @click="clearFilters">
                        Limpar filtros
                    </button>
                </div>
            </div>

            <p class="sr-only" role="status">{{ isFiltering ? 'Carregando metas...' : '' }}</p>

            <!-- Lista de metas -->
            <div
                v-if="filteredGoals.length > 0"
                class="grid grid-cols-1 gap-4 sm:gap-6 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
                :class="{ 'opacity-60': isFiltering }"
                :aria-busy="isFiltering"
            >
                <GoalCard
                    v-for="goal in filteredGoals"
                    :key="goal.id"
                    :goal="goal"
                    @show="handleShowGoal"
                    @edit="handleEditGoal"
                />
            </div>

            <div v-else class="panel empty-state" :aria-busy="isFiltering">
                <ion-icon name="bookmark-outline" aria-hidden="true"></ion-icon>
                <h2 class="text-lg font-semibold text-surface">Nenhuma meta encontrada</h2>
                <p class="text-sm">
                    {{ hasFilters ? 'Tente ajustar os filtros.' : 'Comece criando sua primeira meta financeira.' }}
                </p>
                <button v-if="!hasFilters" type="button" class="btn-primary mt-2" @click="showCreateModal = true">
                    <ion-icon name="add-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                    Criar primeira meta
                </button>
            </div>
        </PageContainer>

        <!-- Modal de Criação de Meta -->
        <GoalFormModal
            :show="showCreateModal"
            @close="showCreateModal = false"
            @saved="handleGoalCreated"
        />

        <!-- Modal de Edição de Meta -->
        <GoalFormModal
            v-if="selectedGoal && showEditModal"
            :show="showEditModal"
            :goal="selectedGoal"
            @close="() => { showEditModal = false; selectedGoal = null; }"
            @saved="handleGoalUpdated"
        />

        <!-- Modal de Detalhes de Meta -->
        <ShowGoalModal
            v-if="selectedGoal && showDetailModal"
            :show="showDetailModal"
            :goal="selectedGoal"
            :goals="goals"
            @close="() => { showDetailModal = false; selectedGoal = null; }"
            @edit="handleEditFromDetail"
            @refresh="handleGoalRefreshed"
        />
    </AppLayout>
</template>
