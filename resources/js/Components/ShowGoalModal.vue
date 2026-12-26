<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import Modal from './Modal.vue';
import GoalProgress from './GoalProgress.vue';
import ContributionForm from './ContributionForm.vue';
import ConfirmationModal from './ConfirmationModal.vue';
import PrimaryButton from './PrimaryButton.vue';
import DangerButton from './DangerButton.vue';
import SecondaryButton from './SecondaryButton.vue';
import { formatCurrency, formatDate, formatDateTime } from '@/utils/formatters';
import { goalIconName } from '@/utils/iconHelper';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    goal: {
        type: Object,
        required: true,
    },
    goals: {
        type: Array,
        default: () => [],
    },
});


const emit = defineEmits(['close', 'edit', 'refresh']);

const showDeleteModal = ref(false);
const localGoal = ref({ ...props.goal });
const showFullDescription = ref(false);
const expandedContributions = ref({});

const DESCRIPTION_PREVIEW_LENGTH = 200;

const shouldTruncateDescription = computed(() => {
    return localGoal.value.description && localGoal.value.description.length > DESCRIPTION_PREVIEW_LENGTH;
});

const displayedDescription = computed(() => {
    if (!localGoal.value.description) return '';
    if (!shouldTruncateDescription.value || showFullDescription.value) {
        return localGoal.value.description;
    }
    return localGoal.value.description.substring(0, DESCRIPTION_PREVIEW_LENGTH) + '...';
});

const shouldTruncateContributionDescription = (description) => {
    return description && description.length > DESCRIPTION_PREVIEW_LENGTH;
};

const getDisplayedContributionDescription = (description, contributionIndex) => {
    if (!description) return '';
    const isExpanded = expandedContributions.value[contributionIndex];
    if (!shouldTruncateContributionDescription(description) || isExpanded) {
        return description;
    }
    return description.substring(0, DESCRIPTION_PREVIEW_LENGTH) + '...';
};

const toggleContributionDescription = (index) => {
    expandedContributions.value[index] = !expandedContributions.value[index];
};

const statusClasses = computed(() => {
    const classes = {
        active: 'badge-success',
        paused: 'badge-warning',
        completed: 'badge-info',
        cancelled: 'badge-inactive',
    };
    return classes[localGoal.value.status] || classes.active;
});

const statusText = computed(() => {
    const texts = {
        active: 'Ativa',
        paused: 'Pausada',
        completed: 'Concluída',
        cancelled: 'Cancelada',
    };
    return texts[localGoal.value.status] || 'Ativa';
});

const priorityClasses = computed(() => {
    const classes = {
        high: 'badge-error',
        medium: 'badge-warning',
        low: 'badge-inactive',
    };
    return classes[localGoal.value.priority] || classes.medium;
});

const priorityText = computed(() => {
    const texts = {
        high: 'Alta',
        medium: 'Média',
        low: 'Baixa',
    };
    return texts[localGoal.value.priority] || 'Média';
});

const deleteGoal = () => {
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    router.delete(route('goals.destroy', localGoal.value.id), {
        onSuccess: () => {
            window.showToast('Meta excluída com sucesso!', 'success');
            showDeleteModal.value = false;
            emit('close');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao excluir meta', 'error');
        },
    });
};

const markAsCompleted = () => {
    router.patch(route('goals.mark-completed', localGoal.value.id), {}, {
        onSuccess: () => {
            window.showToast('Meta marcada como concluída!', 'success');
            localGoal.value.status = 'completed';
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao marcar meta como concluída', 'error');
        },
    });
};

const handleEdit = () => {
    emit('edit', localGoal.value);
};

const handleContributionAdded = () => {
    // Recarregar lista de metas para obter dados atualizados
    router.reload({
        only: ['goals'],
        preserveState: true,
        preserveScroll: true,
        onSuccess: (page) => {
            // Atualizar goal local com dados atualizados da lista
            const updatedGoals = page.props.goals || [];
            const updatedGoal = updatedGoals.find(g => g.id === localGoal.value.id);
            if (updatedGoal) {
                localGoal.value = { ...updatedGoal };
                // Emitir evento para atualizar goal selecionado no componente pai
                emit('refresh', updatedGoal);
            }
        },
    });
};

// Atualizar goal local quando prop mudar
watch(() => props.goal, (newGoal) => {
    if (newGoal) {
        localGoal.value = { ...newGoal };
        showFullDescription.value = false; // Resetar ao mudar de meta
        expandedContributions.value = {}; // Resetar contribuições expandidas
    }
}, { immediate: true });
</script>

<template>
    <Modal :show="show" :max-width="'wide'" @close="emit('close')">
        <div class="bg-surface">
            <!-- Header -->
            <div class="px-4 sm:px-6 py-3 border-b border-theme space-y-3">
                <!-- Linha 1: Ícone, Nome, Badges e Botão Fechar -->
                <div class="flex items-start gap-3 sm:gap-4">
                    <!-- Ícone da Meta -->
                    <div
                        class="w-10 h-10 sm:w-12 sm:h-12 rounded-full flex items-center justify-center flex-shrink-0 goal-icon-container shadow-md"
                        :style="{ '--goal-color': localGoal.color }"
                    >
                        <ion-icon v-if="goalIconName(localGoal.icon)" :name="goalIconName(localGoal.icon)" class="w-5 h-5 sm:w-6 sm:h-6 goal-icon" :style="{ color: localGoal.color }"></ion-icon>
                        <span v-else-if="localGoal.icon" class="text-xl sm:text-2xl">{{ localGoal.icon }}</span>
                        <ion-icon v-else name="bookmark-outline" class="w-5 h-5 sm:w-6 sm:h-6 goal-icon" :style="{ color: localGoal.color }"></ion-icon>
                    </div>
                    
                    <!-- Nome e Badges -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                            <!-- Nome da Meta -->
                            <h2 class="text-lg sm:text-2xl font-bold text-surface">
                                {{ localGoal.name }}
                            </h2>
                            
                            <!-- Badges de Status e Prioridade -->
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                                <span
                                    class="inline-flex items-center justify-center px-2 py-1 sm:px-2.5 rounded-full text-xs font-semibold whitespace-nowrap badge min-w-[28px] sm:min-w-0"
                                    :class="statusClasses"
                                >
                                    <ion-icon name="checkmark-circle-outline" class="w-3.5 h-3.5 sm:w-3.5 sm:h-3.5 sm:mr-1 relative z-10"></ion-icon>
                                    <span class="relative z-10 hidden sm:inline">{{ statusText }}</span>
                                </span>
                                <span
                                    class="inline-flex items-center justify-center px-2 py-1 sm:px-2.5 rounded-full text-xs font-semibold whitespace-nowrap badge min-w-[28px] sm:min-w-0"
                                    :class="priorityClasses"
                                >
                                    <ion-icon name="flag-outline" class="w-3.5 h-3.5 sm:w-3.5 sm:h-3.5 sm:mr-1 relative z-10"></ion-icon>
                                    <span class="relative z-10 hidden sm:inline">{{ priorityText }}</span>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Data Alvo -->
                        <div v-if="localGoal.target_date" class="flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm text-secondary mt-2">
                            <ion-icon name="calendar-outline" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></ion-icon>
                            <span class="font-medium hidden sm:inline">Data Alvo:</span>
                            <span class="text-surface font-semibold">{{ formatDate(localGoal.target_date) }}</span>
                        </div>
                    </div>
                    
                    <button
                        @click="emit('close')"
                        class="text-secondary hover:text-surface transition-colors flex-shrink-0"
                    >
                        <ion-icon name="close" class="w-5 h-5 sm:w-6 sm:h-6"></ion-icon>
                    </button>
                </div>

                <!-- Linha 2: Progresso -->
                <div class="space-y-2">
                    <!-- Progresso Percentual e Barra -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-2 sm:gap-4">
                        <!-- Percentual -->
                        <div class="flex items-baseline gap-2 flex-shrink-0">
                            <span class="text-2xl sm:text-3xl font-extrabold text-primary">
                                {{ Math.round(localGoal.progress?.percentage || 0) }}%
                            </span>
                            <span class="text-xs font-semibold text-secondary uppercase tracking-wide hidden sm:inline">
                                Progresso
                            </span>
                        </div>
                        
                        <!-- Barra de Progresso -->
                        <div class="flex-1 w-full sm:w-auto">
                            <GoalProgress
                                :current-amount="Number(localGoal.current_amount)"
                                :target-amount="Number(localGoal.target_amount)"
                                :show-details="false"
                                size="md"
                            />
                        </div>
                    </div>
                    <!-- Mensagem de falta -->
                    <div v-if="localGoal.progress?.remaining > 0" class="text-xs text-secondary">
                        Faltam {{ formatCurrency(localGoal.progress.remaining) }} para atingir a meta
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="px-4 sm:px-6 py-3">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <!-- Coluna 1: Informações Financeiras, Progresso, Descrição -->
                    <div class="md:col-span-5 space-y-2">
                        <!-- Informações Financeiras -->
                        <div>
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="cash-outline" class="w-3.5 h-3.5"></ion-icon>
                                Informações Financeiras
                            </h3>
                            <div class="grid grid-cols-2 gap-2">
                                <!-- Valor Alvo -->
                                <div class="p-2.5 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-lg border border-gray-200 dark:border-gray-700 hover:border-primary transition-all">
                                    <div class="flex items-center justify-between mb-1">
                                        <p class="text-xs font-bold text-secondary uppercase tracking-wide">
                                            Valor Alvo
                                        </p>
                                        <ion-icon name="flag-outline" class="w-3 h-3 text-secondary"></ion-icon>
                                    </div>
                                    <p class="text-lg font-extrabold text-surface">
                                        {{ formatCurrency(localGoal.target_amount) }}
                                    </p>
                                </div>

                                <!-- Valor Atual -->
                                <div class="p-2.5 bg-gradient-to-br from-primary/15 to-primary/8 dark:from-primary/25 dark:to-primary/15 rounded-lg border border-primary/40 dark:border-primary/60 hover:border-primary transition-all">
                                    <div class="flex items-center justify-between mb-1">
                                        <p class="text-xs font-bold text-primary uppercase tracking-wide">
                                            Valor Atual
                                        </p>
                                        <ion-icon name="cash-outline" class="w-3 h-3 text-primary"></ion-icon>
                                    </div>
                                    <p class="text-lg font-extrabold text-primary">
                                        {{ formatCurrency(localGoal.current_amount) }}
                                    </p>
                                </div>

                                <!-- Restante -->
                                <div v-if="localGoal.target_date" class="p-2.5 bg-gradient-to-br from-warning/15 to-warning/8 dark:from-warning/25 dark:to-warning/15 rounded-lg border border-warning/40 dark:border-warning/60 hover:border-warning transition-all">
                                    <div class="flex items-center justify-between mb-1">
                                        <p class="text-xs font-bold text-warning uppercase tracking-wide">
                                            Restante
                                        </p>
                                        <ion-icon name="arrow-forward-outline" class="w-3 h-3 text-warning"></ion-icon>
                                    </div>
                                    <p class="text-base font-extrabold text-surface">
                                        {{ formatCurrency(Math.max(0, localGoal.target_amount - localGoal.current_amount)) }}
                                    </p>
                                </div>

                                <!-- Contribuições -->
                                <div class="p-2.5 bg-gradient-to-br from-info/15 to-info/8 dark:from-info/25 dark:to-info/15 rounded-lg border border-info/40 dark:border-info/60 hover:border-info transition-all">
                                    <div class="flex items-center justify-between mb-1">
                                        <p class="text-xs font-bold text-info uppercase tracking-wide">
                                            Contribuições
                                        </p>
                                        <ion-icon name="list-outline" class="w-3 h-3 text-info"></ion-icon>
                                    </div>
                                    <p class="text-lg font-extrabold text-surface">
                                        {{ localGoal.contributions?.length || 0 }}
                                    </p>
                                    <p class="text-xs text-secondary mt-0.5 font-medium">
                                        {{ localGoal.contributions?.length === 1 ? 'contribuição' : 'contribuições' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Descrição -->
                        <div v-if="localGoal.description" class="pt-2 border-t border-theme">
                            <h3 class="text-xs font-semibold text-secondary mb-1.5 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="document-text-outline" class="w-3.5 h-3.5"></ion-icon>
                                Descrição
                            </h3>
                            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme p-3">
                                <p class="text-xs text-surface leading-relaxed break-words">
                                    {{ displayedDescription }}
                                </p>
                                <button
                                    v-if="shouldTruncateDescription"
                                    @click="showFullDescription = !showFullDescription"
                                    class="mt-2 text-xs font-medium text-primary hover:text-primary/80 transition-colors flex items-center gap-1 w-full sm:w-auto"
                                >
                                    <ion-icon :name="showFullDescription ? 'chevron-up-outline' : 'chevron-down-outline'" class="w-3.5 h-3.5"></ion-icon>
                                    {{ showFullDescription ? 'Mostrar menos' : 'Mostrar mais' }}
                                </button>
                            </div>
                        </div>

                        <!-- Adicionar Contribuição -->
                        <div v-if="localGoal.status === 'active'" class="pt-2 border-t border-theme">
                            <h3 class="text-xs font-semibold text-secondary mb-1.5 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="cash-outline" class="w-3.5 h-3.5"></ion-icon>
                                Adicionar Contribuição
                            </h3>
                            <div class="bg-gradient-to-br from-primary/10 to-primary/5 dark:from-primary/20 dark:to-primary/10 rounded-lg border border-primary/30 dark:border-primary/50 p-3">
                                <ContributionForm :goal-id="localGoal.id" @success="handleContributionAdded" />
                            </div>
                        </div>
                    </div>

                    <!-- Coluna 2: Linha do Tempo -->
                    <div class="md:col-span-7 space-y-2">

                        <!-- Linha do Tempo -->
                        <div>
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="time-outline" class="w-3.5 h-3.5"></ion-icon>
                                Linha do Tempo
                            </h3>
                            <div v-if="localGoal.contributions && localGoal.contributions.length > 0" class="relative max-h-[calc(80vh-280px)] overflow-y-auto">
                                <!-- Linha vertical -->
                                <div class="absolute left-4 top-0 bottom-0 w-0.5 timeline-line"></div>
                                
                                <!-- Contribuições -->
                                <div class="space-y-3">
                                    <div
                                        v-for="(contribution, index) in localGoal.contributions.slice().reverse()"
                                        :key="`contribution-${index}-${contribution.date || contribution.created_at}`"
                                        class="relative pl-10 sm:pl-10"
                                    >
                                        <!-- Ponto na linha do tempo -->
                                        <div class="absolute left-2.5 top-2 w-2.5 h-2.5 rounded-full timeline-dot z-10 shadow-sm" :style="{ backgroundColor: localGoal.color, '--goal-color': localGoal.color, border: '2px solid var(--surface)' }"></div>
                                        
                                        <!-- Card da contribuição -->
                                        <div class="bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-lg p-3 border-2 border-gray-200 dark:border-gray-700 hover:border-primary transition-all">
                                            <!-- Cabeçalho: Valor e Data -->
                                            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 mb-2">
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm sm:text-base font-bold text-surface mb-0.5">
                                                        {{ formatCurrency(contribution.amount) }}
                                                    </p>
                                                    <p class="text-xs text-secondary">
                                                        {{ formatDateTime(contribution.date || contribution.created_at) }}
                                                    </p>
                                                </div>
                                                <div v-if="contribution.user" class="flex items-center gap-1 px-2 py-1 bg-primary/10 dark:bg-primary/20 rounded-full flex-shrink-0">
                                                    <ion-icon name="person-outline" class="w-3 h-3 text-primary"></ion-icon>
                                                    <span class="text-xs font-medium text-primary">{{ contribution.user.name }}</span>
                                                </div>
                                            </div>
                                            
                                            <!-- Descrição -->
                                            <div v-if="contribution.description" class="pt-2 border-t border-gray-200 dark:border-gray-700">
                                                <p class="text-xs text-secondary leading-relaxed break-words">
                                                    {{ getDisplayedContributionDescription(contribution.description, index) }}
                                                </p>
                                                <button
                                                    v-if="shouldTruncateContributionDescription(contribution.description)"
                                                    @click="toggleContributionDescription(index)"
                                                    class="mt-2 text-xs font-medium text-primary hover:text-primary/80 transition-colors flex items-center gap-1"
                                                >
                                                    <ion-icon :name="expandedContributions[index] ? 'chevron-up-outline' : 'chevron-down-outline'" class="w-3 h-3"></ion-icon>
                                                    {{ expandedContributions[index] ? 'Mostrar menos' : 'Mostrar mais' }}
                                                </button>
                                            </div>
                                            
                                            <!-- Badge de Informação Adicional -->
                                            <div v-if="!contribution.user" class="mt-2 pt-2 border-t border-gray-200 dark:border-gray-700">
                                                <p class="text-xs text-secondary italic">
                                                    Contribuição anterior
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-8 text-secondary">
                                <ion-icon name="time-outline" class="w-12 h-12 mx-auto mb-2 opacity-50"></ion-icon>
                                <p class="text-sm font-medium">Nenhuma contribuição ainda</p>
                                <p class="text-xs text-secondary mt-1">Adicione a primeira contribuição acima</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer com Metadados e Ações Gerais -->
            <div v-if="localGoal.status === 'active'" class="px-4 sm:px-6 py-3 border-t border-theme bg-gray-50 dark:bg-gray-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <!-- Metadados (Criada em / Atualizada em) -->
                <div class="hidden sm:flex items-center gap-4 text-xs text-secondary">
                    <div>
                        <span class="font-medium">Criada em:</span>
                        <span class="ml-1 text-surface">{{ formatDateTime(localGoal.created_at) }}</span>
                    </div>
                    <div v-if="localGoal.updated_at !== localGoal.created_at">
                        <span class="font-medium">Atualizada em:</span>
                        <span class="ml-1 text-surface">{{ formatDateTime(localGoal.updated_at) }}</span>
                    </div>
                </div>
                
                <!-- Ações -->
                <div class="flex items-center gap-2 sm:gap-3 w-full sm:w-auto justify-end">
                    <PrimaryButton
                        v-if="localGoal.progress?.achieved"
                        @click="markAsCompleted"
                        class="inline-flex items-center justify-center text-sm px-3 sm:px-4 py-2.5 min-w-[44px] sm:min-w-0 h-10 sm:h-auto"
                    >
                        <ion-icon name="checkmark-circle" class="w-5 h-5 sm:w-4 sm:h-4 sm:mr-2"></ion-icon>
                        <span class="hidden sm:inline">Marcar como Concluída</span>
                    </PrimaryButton>
                    <DangerButton
                        @click="deleteGoal"
                        class="inline-flex items-center justify-center text-sm px-3 sm:px-4 py-2.5 min-w-[44px] sm:min-w-0 h-10 sm:h-auto"
                    >
                        <ion-icon name="trash" class="w-5 h-5 sm:w-4 sm:h-4 sm:mr-2"></ion-icon>
                        <span class="hidden sm:inline">Excluir</span>
                    </DangerButton>
                    <SecondaryButton
                        @click="handleEdit"
                        class="inline-flex items-center justify-center text-sm px-3 sm:px-4 py-2.5 min-w-[44px] sm:min-w-0 h-10 sm:h-auto"
                    >
                        <ion-icon name="pencil" class="w-5 h-5 sm:w-4 sm:h-4 sm:mr-2"></ion-icon>
                        <span class="hidden sm:inline">Editar</span>
                    </SecondaryButton>
                </div>
            </div>
        </div>

        <!-- Modal de Confirmação de Exclusão -->
        <ConfirmationModal :show="showDeleteModal" @close="showDeleteModal = false">
            <template #title>
                Excluir Meta
            </template>
            <template #content>
                Tem certeza que deseja excluir a meta "{{ localGoal.name }}"? Esta ação não pode ser desfeita.
            </template>
            <template #footer>
                <button
                    type="button"
                    class="btn-secondary mr-3"
                    @click="showDeleteModal = false"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="btn-danger"
                    @click="confirmDelete"
                >
                    Excluir
                </button>
            </template>
        </ConfirmationModal>
    </Modal>
</template>



