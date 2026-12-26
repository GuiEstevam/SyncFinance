<script setup>
import { computed, ref, onMounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import GoalCard from '@/Components/GoalCard.vue';
import CreateGoalModal from '@/Components/CreateGoalModal.vue';
import EditGoalModal from '@/Components/EditGoalModal.vue';
import ShowGoalModal from '@/Components/ShowGoalModal.vue';
import { formatCurrency } from '@/utils/formatters';
import { notifyGoalDeadlines } from '@/utils/goalDeadline';

const props = defineProps({
    goals: Array,
    statistics: Object,
    upcomingGoals: Array,
    filters: Object,
});

const breadcrumbItems = computed(() => [
    {
        label: 'Início',
        url: route('dashboard'),
        icon: 'home',
    },
    {
        label: 'Metas Financeiras',
        url: '#',
        icon: 'goals',
    },
]);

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

const applyFilters = () => {
    router.get(route('goals.index'), {
        status: statusFilter.value || null,
        priority: priorityFilter.value || null,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    statusFilter.value = '';
    priorityFilter.value = '';
    router.get(route('goals.index'), {}, {
        preserveState: true,
        preserveScroll: true,
    });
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
    <AppLayout title="Metas Financeiras">
        <div class="py-6 sm:py-8">
            <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 xl:px-12 space-y-6 sm:space-y-8">
                <!-- Breadcrumb Global -->
                <Breadcrumb :items="breadcrumbItems" />

                <!-- Header -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-surface">
                            Metas Financeiras
                        </h1>
                        <p class="mt-1 sm:mt-2 text-sm text-secondary">
                            Gerencie seus objetivos financeiros
                        </p>
                    </div>
                    <button
                        @click="showCreateModal = true"
                        class="btn-primary inline-flex items-center w-full sm:w-auto justify-center"
                    >
                        <ion-icon name="add" class="w-5 h-5 mr-2"></ion-icon>
                        Nova Meta
                    </button>
                </div>

                <!-- Estatísticas -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 sm:p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 w-14 h-14 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                                <ion-icon name="bookmark-outline" class="w-8 h-8 text-blue-600 dark:text-blue-400"></ion-icon>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-gray-100">
                                    {{ statistics.total }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 sm:p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 w-14 h-14 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                                <ion-icon name="checkmark-circle-outline" class="w-8 h-8 text-green-600 dark:text-green-400"></ion-icon>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Ativas</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-gray-100">
                                    {{ statistics.active }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 sm:p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 w-14 h-14 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                                <ion-icon name="trophy-outline" class="w-8 h-8 text-purple-600 dark:text-purple-400"></ion-icon>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Concluídas</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-gray-100">
                                    {{ statistics.completed }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 sm:p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 w-14 h-14 bg-yellow-100 dark:bg-yellow-900 rounded-lg flex items-center justify-center">
                                <ion-icon name="bar-chart-outline" class="w-8 h-8 text-yellow-600 dark:text-yellow-400"></ion-icon>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Progresso Total</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-gray-100">
                                    {{ statistics.total_progress }}%
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alertas de Metas Próximas -->
                <div v-if="overdueCount > 0 || upcomingCount > 0" class="bg-yellow-50 dark:bg-yellow-900 border border-yellow-200 dark:border-yellow-700 rounded-lg p-4 sm:p-5">
                    <div class="flex items-center">
                        <ion-icon name="warning" class="w-6 h-6 text-yellow-600 dark:text-yellow-400 mr-3 flex-shrink-0"></ion-icon>
                        <div>
                            <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
                                {{ overdueCount > 0 ? 'Metas que pedem atenção' : 'Metas próximas do prazo' }}
                            </h3>
                            <p v-if="overdueCount > 0" class="text-sm text-yellow-700 dark:text-yellow-300 mt-1">
                                {{ overdueCount }} {{ overdueCount === 1 ? 'meta está' : 'metas estão' }} com o prazo vencido.
                            </p>
                            <p v-if="upcomingCount > 0" class="text-sm text-yellow-700 dark:text-yellow-300 mt-1">
                                {{ upcomingCount }} {{ upcomingCount === 1 ? 'meta vence' : 'metas vencem' }} nos próximos 30 dias.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 sm:p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Status
                            </label>
                            <select
                                v-model="statusFilter"
                                @change="applyFilters"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Todos</option>
                                <option value="active">Ativa</option>
                                <option value="paused">Pausada</option>
                                <option value="completed">Concluída</option>
                                <option value="cancelled">Cancelada</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Prioridade
                            </label>
                            <select
                                v-model="priorityFilter"
                                @change="applyFilters"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Todas</option>
                                <option value="high">Alta</option>
                                <option value="medium">Média</option>
                                <option value="low">Baixa</option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <button
                                @click="clearFilters"
                                class="w-full px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors"
                            >
                                Limpar Filtros
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Lista de Metas -->
                <div v-if="filteredGoals.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                    <GoalCard
                        v-for="goal in filteredGoals"
                        :key="goal.id"
                        :goal="goal"
                        @show="handleShowGoal"
                        @edit="handleEditGoal"
                    />
                </div>

                <!-- Estado Vazio -->
                <div v-else class="text-center py-12 bg-surface rounded-lg shadow border border-theme">
                    <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-gray-50 flex items-center justify-center">
                        <ion-icon name="bookmark-outline" class="w-14 h-14 text-secondary"></ion-icon>
                    </div>
                    <h3 class="text-lg font-medium text-surface mb-2">
                        Nenhuma meta encontrada
                    </h3>
                    <p class="text-secondary mb-4">
                        {{ statusFilter || priorityFilter ? 'Tente ajustar os filtros' : 'Comece criando sua primeira meta financeira' }}
                    </p>
                    <button
                        v-if="!statusFilter && !priorityFilter"
                        @click="showCreateModal = true"
                        class="btn-primary inline-flex items-center"
                    >
                        <ion-icon name="add" class="w-5 h-5 mr-2"></ion-icon>
                        Criar Primeira Meta
                    </button>
                </div>
            </div>
        </div>

                <!-- Modal de Criação de Meta -->
                <CreateGoalModal
                    :show="showCreateModal"
                    @close="showCreateModal = false"
                    @created="handleGoalCreated"
                />

        <!-- Modal de Edição de Meta -->
        <EditGoalModal
            v-if="selectedGoal && showEditModal"
            :show="showEditModal"
            :goal="selectedGoal"
            @close="() => { showEditModal = false; selectedGoal = null; }"
            @updated="handleGoalUpdated"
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
