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
const showRequestReviewModal = ref(false);
const showDeleteModal = ref(false);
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

const canEdit = computed(() => {
    return localTransaction.value.status === 'pending' && 
           localTransaction.value.created_by?.id === props.auth?.user?.id;
});

const canApprove = computed(() => {
    if (!['pending', 'under_review'].includes(localTransaction.value.status)) return false;
    const isOwn = localTransaction.value.created_by?.id === props.auth?.user?.id;
    return props.hasPartner ? !isOwn : isOwn;
});

const canRequestReview = computed(() => {
    if (!props.hasPartner) return false;
    if (localTransaction.value.status !== 'pending') return false;
    return localTransaction.value.created_by?.id !== props.auth?.user?.id;
});

const statusClasses = computed(() => {
    const classes = {
        pending: 'bg-yellow-100 text-yellow-700 border-2 border-yellow-300 dark:bg-yellow-900/30 dark:text-yellow-400 dark:border-yellow-600',
        approved: 'bg-green-100 text-green-700 border-2 border-green-300 dark:bg-green-900/30 dark:text-green-400 dark:border-green-600',
        rejected: 'bg-red-100 text-red-700 border-2 border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-600',
        under_review: 'bg-blue-100 text-blue-700 border-2 border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-600',
    };
    return classes[localTransaction.value.status] || 'bg-gray-100 text-gray-700 border-2 border-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600';
});

const statusText = computed(() => {
    const texts = {
        pending: 'Pendente',
        approved: 'Aprovado',
        rejected: 'Rejeitado',
        under_review: 'Em Revisão',
    };
    return texts[localTransaction.value.status] || localTransaction.value.status;
});

const typeClasses = computed(() => {
    return localTransaction.value.type === 'income' 
        ? 'text-green-600 dark:text-green-400' 
        : 'text-red-600 dark:text-red-400';
});

const typeBadgeClasses = computed(() => {
    return localTransaction.value.type === 'income'
        ? 'bg-green-100 text-green-700 border-2 border-green-300 dark:bg-green-900/30 dark:text-green-400 dark:border-green-600'
        : 'bg-red-100 text-red-700 border-2 border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-600';
});

const typeText = computed(() => {
    return localTransaction.value.type === 'income' ? 'Receita' : 'Despesa';
});

const approveTransaction = () => {
    showApproveModal.value = true;
};

const confirmApprove = () => {
    router.patch(route('transactions.approve', localTransaction.value.id), {}, {
        onSuccess: () => {
            window.showToast('Transação aprovada com sucesso!', 'success');
            showApproveModal.value = false;
            emit('refresh');
        },
        onError: () => {
            window.showToast('Erro ao aprovar transação', 'error');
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
        onError: () => {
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
        onError: () => {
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
    <Modal :show="show" :max-width="'wide'" @close="emit('close')">
        <div class="bg-surface">
            <!-- Header -->
            <div class="px-4 sm:px-6 py-3 border-b border-theme space-y-3">
                <!-- Linha 1: Ícone, Nome, Badges e Botão Fechar -->
                <div class="flex items-start gap-3 sm:gap-4">
                    <!-- Ícone da Categoria -->
                    <div
                        class="w-10 h-10 sm:w-12 sm:h-12 rounded-full flex items-center justify-center flex-shrink-0 shadow-md"
                        :style="{ backgroundColor: localTransaction.category?.color || '#6B7280' }"
                    >
                        <ion-icon v-if="localTransaction.category?.icon && localTransaction.category.icon.startsWith('ion-')" 
                            :name="localTransaction.category.icon.replace('ion-', '')" 
                            class="w-5 h-5 sm:w-6 sm:h-6 text-white">
                        </ion-icon>
                        <ion-icon v-else-if="!localTransaction.category?.icon" 
                            name="cash" 
                            class="w-5 h-5 sm:w-6 sm:h-6 text-white">
                        </ion-icon>
                        <span v-else class="text-xl sm:text-2xl text-white">{{ localTransaction.category.icon }}</span>
                    </div>
                    
                    <!-- Nome e Badges -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                            <!-- Nome da Transação -->
                            <h2 class="text-lg sm:text-2xl font-bold text-surface">
                                {{ localTransaction.description }}
                            </h2>
                            
                            <!-- Badges de Tipo e Status -->
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                                <span
                                    class="inline-flex items-center justify-center px-2 py-1 sm:px-2.5 rounded-full text-xs font-semibold whitespace-nowrap min-w-[28px] sm:min-w-0"
                                    :class="typeBadgeClasses"
                                >
                                    <ion-icon :name="localTransaction.type === 'income' ? 'arrow-up-circle-outline' : 'arrow-down-circle-outline'" class="w-3.5 h-3.5 sm:w-3 sm:h-3 sm:mr-1"></ion-icon>
                                    <span class="hidden sm:inline">{{ typeText }}</span>
                                </span>
                                <span
                                    class="inline-flex items-center justify-center px-2 py-1 sm:px-2.5 rounded-full text-xs font-semibold whitespace-nowrap min-w-[28px] sm:min-w-0"
                                    :class="statusClasses"
                                >
                                    <ion-icon :name="localTransaction.status === 'approved' ? 'checkmark-circle-outline' : localTransaction.status === 'rejected' ? 'close-circle-outline' : 'time-outline'" class="w-3.5 h-3.5 sm:w-3 sm:h-3 sm:mr-1"></ion-icon>
                                    <span class="hidden sm:inline">{{ statusText }}</span>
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
                        class="text-secondary hover:text-surface transition-colors flex-shrink-0"
                    >
                        <ion-icon name="close" class="w-5 h-5 sm:w-6 sm:h-6"></ion-icon>
                    </button>
                </div>

                <!-- Linha 2: Valor em Destaque -->
                <div class="flex items-baseline gap-2 sm:gap-4">
                    <span class="text-2xl sm:text-3xl font-extrabold" :class="typeClasses">
                        {{ localTransaction.type === 'income' ? '+' : '-' }}{{ formatCurrency(localTransaction.amount) }}
                    </span>
                </div>
            </div>

            <!-- Content -->
            <div class="px-4 sm:px-6 py-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <!-- Coluna 1: Informações Principais -->
                    <div class="md:col-span-5 space-y-3">
                        <!-- Informações da Transação -->
                        <div>
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="information-circle-outline" class="w-3.5 h-3.5"></ion-icon>
                                Informações da Transação
                            </h3>
                            <!-- Valor e Data na mesma linha -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Valor (Destaque) -->
                            <div class="p-2.5 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-lg border border-theme">
                                <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Valor</p>
                                <p class="text-lg font-bold" :class="typeClasses">
                                    {{ localTransaction.type === 'income' ? '+' : '-' }}{{ formatCurrency(localTransaction.amount) }}
                                </p>
                            </div>

                            <!-- Data da Transação -->
                            <div class="p-2.5 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Data da Transação</p>
                                <p class="text-base font-semibold text-surface">
                                    {{ formatDate(localTransaction.date) }}
                                </p>
                            </div>
                        </div>
                        </div>

                        <!-- Categoria -->
                        <div>
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="pricetag-outline" class="w-3.5 h-3.5"></ion-icon>
                                Categoria
                            </h3>
                            <div class="flex items-center gap-2 p-2.5 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                <div
                                    class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0"
                                    :style="{ backgroundColor: localTransaction.category?.color || '#6B7280' }"
                                >
                                    <ion-icon v-if="localTransaction.category?.icon && localTransaction.category.icon.startsWith('ion-')" 
                                        :name="localTransaction.category.icon.replace('ion-', '')" 
                                        class="w-4 h-4 text-white">
                                    </ion-icon>
                                    <ion-icon v-else-if="!localTransaction.category?.icon" 
                                        name="cash" 
                                        class="w-4 h-4 text-white">
                                    </ion-icon>
                                    <span v-else class="text-lg text-white">{{ localTransaction.category.icon }}</span>
                                </div>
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
                            <div class="p-2.5 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                <p class="text-xs sm:text-sm text-surface whitespace-pre-wrap leading-relaxed break-words">
                                    {{ displayedNotes }}
                                </p>
                                <button
                                    v-if="shouldTruncateNotes"
                                    @click="showFullNotes = !showFullNotes"
                                    class="mt-2 text-xs font-medium text-primary hover:text-primary/80 transition-colors flex items-center gap-1"
                                >
                                    <ion-icon :name="showFullNotes ? 'chevron-up-outline' : 'chevron-down-outline'" class="w-3.5 h-3.5"></ion-icon>
                                    {{ showFullNotes ? 'Mostrar menos' : 'Mostrar mais' }}
                                </button>
                            </div>
                        </div>

                        <!-- Informações Adicionais -->
                        <div>
                            <h3 class="text-xs font-bold text-secondary mb-2 uppercase tracking-wide flex items-center gap-1.5">
                                <ion-icon name="information-circle-outline" class="w-3.5 h-3.5"></ion-icon>
                                Informações Adicionais
                            </h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div class="p-2.5 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                    <p class="text-xs font-bold text-secondary mb-1">Tipo</p>
                                    <p class="text-sm font-semibold text-surface">{{ typeText }}</p>
                                </div>
                                <div class="p-2.5 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                    <p class="text-xs font-bold text-secondary mb-1">Status</p>
                                    <p class="text-sm font-semibold text-surface">{{ statusText }}</p>
                                </div>
                            </div>
                            <div class="space-y-2">
                                <div v-if="localTransaction.auto_approved" class="p-2.5 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-700">
                                    <p class="text-xs font-bold text-green-700 dark:text-green-400 mb-1">Aprovação Automática</p>
                                    <p class="text-xs text-green-600 dark:text-green-500">Aprovada automaticamente</p>
                                </div>
                                <div v-else-if="localTransaction.approved_by" class="p-2.5 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
                                    <p class="text-xs font-bold text-blue-700 dark:text-blue-400 mb-1">Aprovação Manual</p>
                                    <p class="text-xs text-blue-600 dark:text-blue-500">Por {{ localTransaction.approved_by.name }}</p>
                                </div>
                                <div v-if="localTransaction.created_by" class="p-2.5 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme mt-3">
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
                            <div class="max-h-[calc(80vh-280px)] overflow-y-auto space-y-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                <CommentList
                                    v-if="localTransaction.comments && localTransaction.comments.length > 0"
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
            <div v-if="canEdit || localTransaction.created_at || localTransaction.updated_at" class="px-4 sm:px-6 py-3 border-t border-theme bg-gray-50 dark:bg-gray-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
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
                <div v-if="canEdit" class="flex items-center gap-2 sm:gap-3 w-full sm:w-auto justify-end">
                    <DangerButton
                        @click="deleteTransaction"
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

        <!-- Modal de Confirmação de Aprovação -->
        <ConfirmationModal :show="showApproveModal" @close="showApproveModal = false">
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

        <!-- Modal de Confirmação de Solicitação de Revisão -->
        <ConfirmationModal :show="showRequestReviewModal" @close="showRequestReviewModal = false">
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
                    class="btn-warning"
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
