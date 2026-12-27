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
import { goalBadges, goalPercentage, isGoalOpen, priorityText } from '@/utils/goalStatus';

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
const isDeleting = ref(false);
const isCompleting = ref(false);
const isReactivating = ref(false);
const isBusy = computed(() => isDeleting.value || isCompleting.value || isReactivating.value);
const closeButton = ref(null);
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

const badges = computed(() => goalBadges(localGoal.value));
const percentage = computed(() => goalPercentage(localGoal.value));
const remaining = computed(() => Math.max(0, localGoal.value.target_amount - localGoal.value.current_amount));
const hasSideColumn = computed(() => localGoal.value.status === 'active' || Boolean(localGoal.value.description));
const history = computed(() => (localGoal.value.contributions || []).slice().reverse());

const deleteGoal = () => {
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    if (isDeleting.value) return;

    router.delete(route('goals.destroy', localGoal.value.id), {
        onStart: () => { isDeleting.value = true; },
        onFinish: () => { isDeleting.value = false; },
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
    if (isCompleting.value) return;

    router.patch(route('goals.mark-completed', localGoal.value.id), {}, {
        onStart: () => { isCompleting.value = true; },
        onFinish: () => { isCompleting.value = false; },
        onSuccess: () => {
            window.showToast('Meta marcada como concluída!', 'success');
            localGoal.value.status = 'completed';
            // O rodapé de ações some: o foco volta para o Fechar
            closeButton.value?.focus();
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao marcar meta como concluída', 'error');
        },
    });
};

const reactivate = () => {
    if (isBusy.value) return;

    router.put(route('goals.update', localGoal.value.id), { status: 'active' }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { isReactivating.value = true; },
        onFinish: () => { isReactivating.value = false; },
        onSuccess: (page) => {
            // Se já tinha atingido o valor, o servidor conclui a meta em vez de deixá-la ativa
            const updated = page.props.flash?.updatedGoal;
            const completed = updated?.status === 'completed';
            window.showToast(completed ? 'A meta já foi atingida e está concluída!' : 'Meta reativada com sucesso!', 'success');
            if (updated) {
                localGoal.value = { ...updated };
                emit('refresh', updated);
            }
            // O botão Reativar some: o foco volta para o Fechar
            closeButton.value?.focus();
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao reativar meta', 'error');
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
    <Modal v-slot="{ titleId }" :show="show" max-width="5xl" @close="emit('close')">
        <div class="w-[60rem] max-w-full bg-surface">
            <div class="flex items-start gap-3 border-b border-theme px-4 py-4 sm:gap-5 sm:px-6">
                <GoalProgress :goal="localGoal" size="lg" />

                <div class="min-w-0 flex-1">
                    <h2 :id="titleId" class="text-xl font-bold text-surface break-words sm:text-2xl">
                        {{ localGoal.name }}
                    </h2>
                    <ul class="mt-2 flex flex-wrap gap-2">
                        <li
                            v-for="badge in badges"
                            :key="badge.key"
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs"
                            :class="badge.class"
                        >
                            <ion-icon :name="badge.icon" class="h-4 w-4" aria-hidden="true"></ion-icon>
                            {{ badge.text }}
                        </li>
                    </ul>
                    <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-secondary">
                        <span v-if="localGoal.target_date">Prazo: {{ formatDate(localGoal.target_date) }}</span>
                        <span class="inline-flex items-center gap-1">
                            <ion-icon name="flag-outline" class="h-4 w-4" aria-hidden="true"></ion-icon>
                            {{ priorityText(localGoal.priority) }}
                        </span>
                    </p>
                </div>

                <button ref="closeButton" type="button" class="icon-btn" aria-label="Fechar" @click="emit('close')">
                    <ion-icon name="close" class="h-6 w-6" aria-hidden="true"></ion-icon>
                </button>
            </div>

            <dl class="grid grid-cols-2 gap-4 border-b border-theme px-4 py-4 sm:px-6 lg:grid-cols-4">
                <div class="col-span-2 min-w-0 sm:col-span-1">
                    <dt class="text-sm text-secondary">Guardado</dt>
                    <dd class="whitespace-nowrap text-2xl font-bold text-surface tabular-nums">{{ formatCurrency(localGoal.current_amount) }}</dd>
                    <dd class="text-sm text-secondary">{{ percentage }}% da meta</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-sm text-secondary">Valor alvo</dt>
                    <dd class="whitespace-nowrap text-base font-semibold text-surface tabular-nums sm:text-lg">{{ formatCurrency(localGoal.target_amount) }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-sm text-secondary">Falta</dt>
                    <dd class="whitespace-nowrap text-base font-semibold text-surface tabular-nums sm:text-lg">{{ formatCurrency(remaining) }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-sm text-secondary">Contribuições</dt>
                    <dd class="text-lg font-semibold text-surface tabular-nums">{{ history.length }}</dd>
                </div>
            </dl>

            <div class="grid grid-cols-1 gap-6 px-4 py-5 sm:px-6" :class="{ 'md:grid-cols-[minmax(0,20rem)_minmax(0,1fr)]': hasSideColumn }">
                <div v-if="hasSideColumn" class="min-w-0 space-y-6">
                    <section v-if="localGoal.status === 'active'">
                        <h3 class="mb-3 text-base font-semibold text-surface">Contribuir</h3>
                        <ContributionForm :goal-id="localGoal.id" @success="handleContributionAdded" />
                    </section>

                    <section v-if="localGoal.description">
                        <h3 class="mb-2 text-base font-semibold text-surface">Descrição</h3>
                        <p class="text-sm leading-relaxed text-secondary break-words">{{ displayedDescription }}</p>
                        <button
                            v-if="shouldTruncateDescription"
                            type="button"
                            class="link-theme focus-ring inline-flex min-h-[44px] items-center text-sm"
                            :aria-expanded="showFullDescription"
                            @click="showFullDescription = !showFullDescription"
                        >
                            {{ showFullDescription ? 'Mostrar menos' : 'Mostrar mais' }}
                        </button>
                    </section>
                </div>

                <section class="min-w-0">
                    <h3 class="mb-3 text-base font-semibold text-surface">Histórico de contribuições</h3>
                    <ul
                        v-if="history.length"
                        class="panel focus-ring max-h-[28rem] overflow-y-auto"
                        tabindex="0"
                        aria-label="Histórico de contribuições"
                    >
                        <li
                            v-for="(contribution, index) in history"
                            :key="`contribution-${index}-${contribution.date || contribution.created_at}`"
                            class="panel-row px-4 py-3"
                        >
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                <p class="text-base font-semibold text-surface tabular-nums">{{ formatCurrency(contribution.amount) }}</p>
                                <p class="text-xs text-secondary tabular-nums">{{ contribution.date ? formatDate(contribution.date) : formatDateTime(contribution.created_at) }}</p>
                            </div>
                            <p class="text-sm text-secondary break-words">{{ contribution.user?.name || 'Autor não disponível' }}</p>
                            <template v-if="contribution.description">
                                <p class="mt-1 text-sm text-surface break-words">
                                    {{ getDisplayedContributionDescription(contribution.description, index) }}
                                </p>
                                <button
                                    v-if="shouldTruncateContributionDescription(contribution.description)"
                                    type="button"
                                    class="link-theme focus-ring inline-flex min-h-[44px] items-center text-sm"
                                    :aria-expanded="Boolean(expandedContributions[index])"
                                    @click="toggleContributionDescription(index)"
                                >
                                    {{ expandedContributions[index] ? 'Mostrar menos' : 'Mostrar mais' }}
                                </button>
                            </template>
                        </li>
                    </ul>
                    <div v-else class="panel empty-state">
                        <ion-icon name="time-outline" aria-hidden="true"></ion-icon>
                        <p class="text-sm font-semibold text-surface">Nenhuma contribuição ainda</p>
                        <p v-if="localGoal.status === 'active'" class="text-sm">Registre a primeira em "Contribuir".</p>
                    </div>
                </section>
            </div>

            <div class="flex flex-col gap-3 border-t border-theme bg-[var(--gray-50)] px-4 py-3 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                <p class="flex flex-wrap gap-x-4 text-xs text-secondary">
                    <span>Criada em {{ formatDateTime(localGoal.created_at) }}</span>
                    <span v-if="localGoal.updated_at !== localGoal.created_at">Atualizada em {{ formatDateTime(localGoal.updated_at) }}</span>
                </p>

                <div v-if="isGoalOpen(localGoal)" class="flex flex-wrap justify-end gap-3">
                    <DangerButton :disabled="isBusy" @click="deleteGoal">
                        <ion-icon name="trash-outline" class="h-4 w-4" aria-hidden="true"></ion-icon>
                        Excluir
                    </DangerButton>
                    <SecondaryButton :disabled="isBusy" @click="handleEdit">
                        <ion-icon name="create-outline" class="h-4 w-4" aria-hidden="true"></ion-icon>
                        Editar
                    </SecondaryButton>
                    <PrimaryButton v-if="localGoal.status === 'paused'" type="button" :disabled="isBusy" @click="reactivate">
                        <ion-icon name="play-outline" class="h-4 w-4" aria-hidden="true"></ion-icon>
                        {{ isReactivating ? 'Reativando...' : 'Reativar' }}
                    </PrimaryButton>
                    <PrimaryButton
                        v-else-if="localGoal.progress?.achieved"
                        type="button"
                        :disabled="isBusy"
                        @click="markAsCompleted"
                    >
                        <ion-icon name="checkmark-circle-outline" class="h-4 w-4" aria-hidden="true"></ion-icon>
                        {{ isCompleting ? 'Concluindo...' : 'Marcar como concluída' }}
                    </PrimaryButton>
                </div>
            </div>
        </div>

        <ConfirmationModal :show="showDeleteModal" @close="showDeleteModal = false">
            <template #title>
                Excluir meta
            </template>
            <template #content>
                Tem certeza que deseja excluir a meta "{{ localGoal.name }}"? Esta ação não pode ser desfeita.
            </template>
            <template #footer>
                <button type="button" class="btn-secondary mr-3" :disabled="isDeleting" @click="showDeleteModal = false">
                    Cancelar
                </button>
                <button type="button" class="btn-danger" :disabled="isDeleting" @click="confirmDelete">
                    {{ isDeleting ? 'Excluindo...' : 'Excluir' }}
                </button>
            </template>
        </ConfirmationModal>
    </Modal>
</template>
