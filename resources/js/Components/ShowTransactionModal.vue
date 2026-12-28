<script setup>
import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Modal from './Modal.vue';
import ConfirmationModal from './ConfirmationModal.vue';
import CommentList from './Comments/CommentList.vue';
import CommentForm from './Comments/CommentForm.vue';
import PrimaryButton from './PrimaryButton.vue';
import SecondaryButton from './SecondaryButton.vue';
import DangerButton from './DangerButton.vue';
import CategoryIcon from './CategoryIcon.vue';
import { approvalSnapshot, canApproveTransaction, canDeleteTransaction, canEditTransaction, canRequestReviewTransaction, getStatusClass, getStatusText } from '@/utils/transactionStatus';
import { formatCurrency, formatDate, formatDateTime } from '@/utils/formatters';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    transaction: {
        type: Object,
        required: true,
    },
    auth: {
        type: Object,
        required: false,
    },
    hasPartner: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'refresh', 'edit']);
const page = usePage();

const showApproveModal = ref(false);
const showRejectModal = ref(false);
const showRequestReviewModal = ref(false);
const showDeleteModal = ref(false);
const transactionToApprove = ref(null);
const localTransaction = ref({ ...props.transaction });
const showFullNotes = ref(false);

const NOTES_PREVIEW_LENGTH = 200;

const shouldTruncateNotes = computed(() => {
    return localTransaction.value.notes && localTransaction.value.notes.length > NOTES_PREVIEW_LENGTH;
});

const displayedNotes = computed(() => {
    if (!localTransaction.value.notes) return '';
    if (!shouldTruncateNotes.value || showFullNotes.value) {
        return localTransaction.value.notes;
    }
    return localTransaction.value.notes.substring(0, NOTES_PREVIEW_LENGTH) + '...';
});

const canEdit = computed(() => canEditTransaction(localTransaction.value, props.auth?.user?.id, props.hasPartner));

const canDelete = computed(() => canDeleteTransaction(localTransaction.value, props.auth?.user?.id, props.hasPartner));

const canApprove = computed(() => canApproveTransaction(localTransaction.value, props.auth?.user?.id, props.hasPartner));

const canReject = computed(() => props.hasPartner && canApprove.value);

const canRequestReview = computed(() => canRequestReviewTransaction(localTransaction.value, props.auth?.user?.id, props.hasPartner));

const statusClasses = computed(() => getStatusClass(localTransaction.value.status));

const statusText = computed(() => getStatusText(localTransaction.value.status));

// approved_by guarda quem respondeu, seja qual for a resposta
const reviewLabel = computed(() => ({
    rejected: 'Recusada',
    under_review: 'Revisão pedida',
}[localTransaction.value.status] || 'Aprovada'));

const typeClasses = computed(() => {
    return localTransaction.value.type === 'income' ? 'text-income' : 'text-expense';
});

const typeBadgeClasses = computed(() => {
    return localTransaction.value.type === 'income' ? 'badge-income' : 'badge-expense';
});

const typeText = computed(() => {
    return localTransaction.value.type === 'income' ? 'Receita' : 'Despesa';
});

const approveTransaction = () => {
    // Copiado ao abrir a confirmação: é o que a pessoa viu ao decidir
    const { id } = localTransaction.value;
    transactionToApprove.value = { id, seen: approvalSnapshot(localTransaction.value) };
    showApproveModal.value = true;
};

const confirmApprove = () => {
    if (!transactionToApprove.value) return;

    const { id, seen } = transactionToApprove.value;
    transactionToApprove.value = null;
    showApproveModal.value = false;

    router.patch(route('transactions.approve', id), seen, {
        onSuccess: () => {
            window.showToast('Transação aprovada com sucesso!', 'success');
            emit('refresh');
        },
        onError: (errors) => {
            // Recusada: mostra os dados atuais para a pessoa conferir antes de tentar de novo
            emit('refresh');
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao aprovar transação', 'error');
        }
    });
};

const confirmReject = () => {
    router.patch(route('transactions.reject', localTransaction.value.id), {}, {
        onSuccess: () => {
            window.showToast('Transação recusada.', 'success');
            showRejectModal.value = false;
            emit('refresh');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao recusar transação', 'error');
        }
    });
};

const requestReview = () => {
    showRequestReviewModal.value = true;
};

const confirmRequestReview = () => {
    router.patch(route('transactions.request-review', localTransaction.value.id), {}, {
        onSuccess: () => {
            window.showToast('Revisão solicitada com sucesso!', 'success');
            showRequestReviewModal.value = false;
            emit('refresh');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao solicitar revisão', 'error');
        }
    });
};

const deleteTransaction = () => {
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    router.delete(route('transactions.destroy', localTransaction.value.id), {
        onSuccess: () => {
            window.showToast('Transação excluída com sucesso!', 'success');
            showDeleteModal.value = false;
            emit('close');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao excluir transação', 'error');
        },
    });
};

const handleEdit = () => {
    emit('edit', localTransaction.value);
};

const handleCommentAdded = () => {
    emit('refresh');
};

const applyCommentSync = (sync) => {
    if (!sync || sync.transaction_id !== localTransaction.value.id) {
        return;
    }

    const comments = [...(localTransaction.value.comments || [])];

    if (sync.action === 'created' && sync.comment) {
        if (!comments.some((c) => c.id === sync.comment.id)) {
            comments.push(sync.comment);
        }
    } else if (sync.action === 'updated' && sync.comment) {
        const index = comments.findIndex((c) => c.id === sync.comment.id);
        if (index >= 0) {
            comments[index] = sync.comment;
        } else {
            comments.push(sync.comment);
        }
    } else if (sync.action === 'deleted') {
        localTransaction.value = {
            ...localTransaction.value,
            comments: comments.filter((c) => c.id !== sync.comment_id),
        };
        return;
    } else {
        return;
    }

    localTransaction.value = {
        ...localTransaction.value,
        comments,
    };
};

// Atualizar transação local quando prop mudar
watch(() => props.transaction, (newTransaction) => {
    if (newTransaction) {
        const incomingComments = newTransaction.comments;
        const shouldKeepLocalComments =
            !Array.isArray(incomingComments) &&
            Array.isArray(localTransaction.value.comments) &&
            localTransaction.value.comments.length > 0 &&
            newTransaction.id === localTransaction.value.id;

        localTransaction.value = {
            ...newTransaction,
            comments: shouldKeepLocalComments
                ? localTransaction.value.comments
                : (incomingComments || []),
        };
        showFullNotes.value = false;
    }
}, { immediate: true });

watch(
    () => page.props.flash?.comment_sync,
    (sync) => applyCommentSync(sync),
);
</script>

<template>
    <Modal v-slot="{ titleId }" :show="show" :max-width="'wide'" @close="emit('close')">
        <div class="bg-surface">
            <!-- Header -->
            <div class="px-4 sm:px-6 py-3 border-b border-theme space-y-3">
                <!-- Linha 1: Ícone, Nome, Badges e Botão Fechar -->
                <div class="flex items-start gap-3 sm:gap-4">
                    <!-- Ícone da Categoria -->
                    <CategoryIcon
                        :icon="localTransaction.category?.icon"
                        :color="localTransaction.category?.color"
                        size="md"
                    />
                    
                    <!-- Nome e Badges -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                            <!-- Nome da Transação -->
                            <h2 :id="titleId" class="text-lg sm:text-2xl font-bold text-surface">
                                {{ localTransaction.description }}
                            </h2>
                            
                            <!-- Badges de Tipo e Status -->
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                                <span
                                    class="inline-flex items-center justify-center px-2 py-1 sm:px-2.5 rounded-full text-xs whitespace-nowrap"
                                    :class="typeBadgeClasses"
                                >
                                    <ion-icon :name="localTransaction.type === 'income' ? 'arrow-down-circle-outline' : 'arrow-up-circle-outline'" class="w-3 h-3 mr-1" aria-hidden="true"></ion-icon>
                                    <span>{{ typeText }}</span>
                                </span>
                                <span
                                    class="inline-flex items-center justify-center px-2 py-1 sm:px-2.5 rounded-full text-xs whitespace-nowrap"
                                    :class="statusClasses"
                                >
                                    <ion-icon :name="localTransaction.status === 'approved' ? 'checkmark-circle-outline' : localTransaction.status === 'rejected' ? 'close-circle-outline' : 'time-outline'" class="w-3 h-3 mr-1" aria-hidden="true"></ion-icon>
                                    <span>{{ statusText }}</span>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Data da Transação -->
                        <div class="flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm text-secondary mt-2">
                            <ion-icon name="calendar-outline" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></ion-icon>
                            <span class="font-medium hidden sm:inline">Data:</span>
                            <span class="text-surface font-semibold">{{ formatDate(localTransaction.date) }}</span>
                        </div>
                    </div>
                    
                    <button
                        @click="emit('close')"
                        type="button"
                        aria-label="Fechar"
                        class="icon-btn"
                    >
                        <ion-icon name="close" class="w-5 h-5 sm:w-6 sm:h-6"></ion-icon>
                    </button>
                </div>

                <!-- Linha 2: Valor em Destaque -->
                <div class="flex items-baseline gap-2 sm:gap-4">
                    <span class="text-2xl sm:text-3xl font-extrabold" :class="typeClasses">
                        {{ localTransaction.type === 'income' ? '+' : '−' }}{{ formatCurrency(localTransaction.amount) }}
                    </span>
                </div>
            </div>

            <!-- Content -->
            <div class="px-4 sm:px-6 py-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <!-- Coluna 1: Informações Principais -->
                    <div class="md:col-span-5 space-y-3">
                        <!-- Categoria -->
                        <div>
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="pricetag-outline" class="w-3.5 h-3.5"></ion-icon>
                                Categoria
                            </h3>
                            <div class="surface-muted p-2.5 flex items-center gap-2">
                                <CategoryIcon
                                    :icon="localTransaction.category?.icon"
                                    :color="localTransaction.category?.color"
                                    size="sm"
                                />
                                <p class="text-sm font-semibold text-surface">
                                    {{ localTransaction.category?.name || 'Sem categoria' }}
                                </p>
                            </div>
                        </div>

                        <!-- Observações -->
                        <div v-if="localTransaction.notes">
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="document-text-outline" class="w-3.5 h-3.5"></ion-icon>
                                Observações
                            </h3>
                            <div class="surface-muted p-2.5">
                                <p class="text-xs sm:text-sm text-surface whitespace-pre-wrap leading-relaxed break-words">
                                    {{ displayedNotes }}
                                </p>
                                <button
                                    v-if="shouldTruncateNotes"
                                    @click="showFullNotes = !showFullNotes"
                                    type="button"
                                    class="link-theme focus-ring mt-2 text-xs flex items-center gap-1 min-h-[44px]"
                                >
                                    <ion-icon :name="showFullNotes ? 'chevron-up-outline' : 'chevron-down-outline'" class="w-3.5 h-3.5"></ion-icon>
                                    {{ showFullNotes ? 'Mostrar menos' : 'Mostrar mais' }}
                                </button>
                            </div>
                        </div>

                        <!-- Informações Adicionais -->
                        <div v-if="(hasPartner && localTransaction.auto_approved) || (!localTransaction.auto_approved && localTransaction.approved_by) || localTransaction.created_by">
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="information-circle-outline" class="w-3.5 h-3.5"></ion-icon>
                                Informações Adicionais
                            </h3>
                            <div class="space-y-2">
                                <div v-if="hasPartner && localTransaction.auto_approved" class="surface-muted p-2.5">
                                    <p class="text-xs font-bold text-success mb-1">Aprovação Automática</p>
                                    <p class="text-xs text-secondary">Aprovada automaticamente</p>
                                </div>
                                <div v-else-if="!localTransaction.auto_approved && localTransaction.approved_by" class="surface-muted p-2.5">
                                    <p class="text-xs font-bold text-info mb-1">{{ reviewLabel }}</p>
                                    <p class="text-xs text-secondary">Por {{ localTransaction.approved_by.name }}</p>
                                </div>
                                <div v-if="localTransaction.created_by" class="surface-muted p-2.5">
                                    <p class="text-xs font-bold text-secondary mb-1">Criado por</p>
                                    <p class="text-sm font-semibold text-surface">{{ localTransaction.created_by.name }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Coluna 2: Ações de Aprovação e Comentários -->
                    <div class="md:col-span-7 space-y-3">
                        <!-- Ações de Aprovação -->
                        <div v-if="canApprove || canRequestReview">
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="checkmark-circle-outline" class="w-3.5 h-3.5"></ion-icon>
                                Ações de Aprovação
                            </h3>
                            <div class="flex flex-col gap-2">
                                <PrimaryButton
                                    v-if="canApprove"
                                    @click="approveTransaction"
                                    class="inline-flex items-center justify-center w-full sm:w-auto"
                                >
                                    <ion-icon name="checkmark-circle" class="w-4 h-4 mr-2"></ion-icon>
                                    Aprovar Transação
                                </PrimaryButton>
                                <SecondaryButton
                                    v-if="canReject"
                                    @click="showRejectModal = true"
                                    class="inline-flex items-center justify-center w-full sm:w-auto"
                                >
                                    <ion-icon name="close-circle-outline" class="w-4 h-4 mr-2"></ion-icon>
                                    Recusar
                                </SecondaryButton>
                                <SecondaryButton
                                    v-if="canRequestReview"
                                    @click="requestReview"
                                    class="inline-flex items-center justify-center w-full sm:w-auto"
                                >
                                    <ion-icon name="warning" class="w-4 h-4 mr-2"></ion-icon>
                                    Solicitar Revisão
                                </SecondaryButton>
                            </div>
                        </div>

                        <!-- Comentários -->
                        <div>
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="chatbubbles-outline" class="w-3.5 h-3.5"></ion-icon>
                                Comentários
                            </h3>
                            <div class="space-y-4 surface-muted p-3">
                                <CommentList
                                    v-if="localTransaction.comments && localTransaction.comments.length > 0"
                                    class="max-h-96 overflow-y-auto"
                                    :comments="localTransaction.comments"
                                    :current-user-id="auth?.user?.id"
                                    @changed="handleCommentAdded"
                                />
                                <div v-else class="text-center py-8 text-secondary">
                                    <ion-icon name="chatbubbles-outline" class="w-12 h-12 mx-auto mb-2 opacity-50"></ion-icon>
                                    <p class="text-sm">Nenhum comentário ainda</p>
                                </div>
                                
                                <!-- Formulário de Comentário -->
                                <div class="pt-4 border-t border-theme">
                                    <CommentForm 
                                        :transaction-id="localTransaction.id" 
                                        @success="handleCommentAdded"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer com Ações Gerais e Metadados -->
            <div v-if="canEdit || canDelete || localTransaction.created_at || localTransaction.updated_at" class="px-4 sm:px-6 py-3 border-t border-theme bg-[var(--gray-50)] flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <!-- Metadados -->
                <div class="hidden sm:flex items-center gap-4 text-xs text-secondary">
                    <span v-if="localTransaction.created_at">
                        Criada em {{ formatDateTime(localTransaction.created_at) }}
                    </span>
                    <span v-if="localTransaction.updated_at && localTransaction.updated_at !== localTransaction.created_at">
                        Atualizada em {{ formatDateTime(localTransaction.updated_at) }}
                    </span>
                </div>

                <!-- Ações -->
                <div v-if="canEdit || canDelete" class="flex items-center gap-2 sm:gap-3 w-full sm:w-auto justify-end">
                    <DangerButton
                        v-if="canDelete"
                        aria-label="Excluir"
                        @click="deleteTransaction"
                        class="inline-flex items-center justify-center text-sm px-3 sm:px-4 py-2.5 min-w-[44px] sm:min-w-0 h-10 sm:h-auto"
                    >
                        <ion-icon name="trash" class="w-5 h-5 sm:w-4 sm:h-4 sm:mr-2"></ion-icon>
                        <span class="hidden sm:inline">Excluir</span>
                    </DangerButton>
                    <SecondaryButton
                        v-if="canEdit"
                        aria-label="Editar"
                        @click="handleEdit"
                        class="inline-flex items-center justify-center text-sm px-3 sm:px-4 py-2.5 min-w-[44px] sm:min-w-0 h-10 sm:h-auto"
                    >
                        <ion-icon name="pencil" class="w-5 h-5 sm:w-4 sm:h-4 sm:mr-2"></ion-icon>
                        <span class="hidden sm:inline">Editar</span>
                    </SecondaryButton>
                </div>
            </div>
        </div>

        <!-- Modal de Confirmação de Aprovação -->
        <ConfirmationModal :show="showApproveModal" tone="success" @close="showApproveModal = false">
            <template #title>
                Aprovar Transação
            </template>
            <template #content>
                Tem certeza que deseja aprovar esta transação?
            </template>
            <template #footer>
                <button
                    type="button"
                    class="btn-secondary mr-3"
                    @click="showApproveModal = false"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="btn-success"
                    @click="confirmApprove"
                >
                    Aprovar
                </button>
            </template>
        </ConfirmationModal>

        <!-- Modal de Confirmação de Recusa -->
        <ConfirmationModal :show="showRejectModal" @close="showRejectModal = false">
            <template #title>Recusar transação</template>
            <template #content>
                Ela não entra no saldo e quem criou será avisado. Se for só um detalhe a corrigir, peça uma revisão.
            </template>
            <template #footer>
                <button type="button" class="btn-secondary mr-3" @click="showRejectModal = false">Cancelar</button>
                <button type="button" class="btn-danger" @click="confirmReject">Recusar</button>
            </template>
        </ConfirmationModal>

        <!-- Modal de Confirmação de Solicitação de Revisão -->
        <ConfirmationModal :show="showRequestReviewModal" tone="info" @close="showRequestReviewModal = false">
            <template #title>
                Solicitar Revisão
            </template>
            <template #content>
                Tem certeza que deseja solicitar revisão desta transação? O criador será notificado.
            </template>
            <template #footer>
                <button
                    type="button"
                    class="btn-secondary mr-3"
                    @click="showRequestReviewModal = false"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="btn-danger"
                    @click="confirmRequestReview"
                >
                    Solicitar Revisão
                </button>
            </template>
        </ConfirmationModal>

        <!-- Modal de Confirmação de Exclusão -->
        <ConfirmationModal :show="showDeleteModal" @close="showDeleteModal = false">
            <template #title>
                Excluir Transação
            </template>
            <template #content>
                Tem certeza que deseja excluir a transação "{{ localTransaction.description }}"? Esta ação não pode ser desfeita.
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
