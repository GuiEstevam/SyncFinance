<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { formatDateTime } from '@/utils/formatters';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    comment: {
        type: Object,
        required: true,
    },
    currentUserId: {
        type: Number,
        required: true,
    },
});

const emit = defineEmits(['changed']);

const isEditing = ref(false);
const editedComment = ref(props.comment.comment);
const showDeleteModal = ref(false);

const isOwner = computed(() => props.comment.user.id === props.currentUserId);

const startEdit = () => {
    isEditing.value = true;
    editedComment.value = props.comment.comment;
};

const cancelEdit = () => {
    isEditing.value = false;
    editedComment.value = props.comment.comment;
};

const saveEdit = () => {
    router.patch(route('comments.update', props.comment.id), {
        comment: editedComment.value,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            isEditing.value = false;
            window.showToast('Comentário atualizado com sucesso!', 'success');
            emit('changed');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao atualizar comentário', 'error');
        },
    });
};

const deleteComment = () => {
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    router.delete(route('comments.destroy', props.comment.id), {
        preserveScroll: true,
        onSuccess: () => {
            window.showToast('Comentário excluído com sucesso!', 'success');
            emit('changed');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao excluir comentário', 'error');
        },
    });
    showDeleteModal.value = false;
};
</script>

<template>
    <div class="comment-item bg-surface border border-theme rounded-lg p-3">
        <div class="flex items-start space-x-3">
            <div class="flex-shrink-0">
                <div class="w-9 h-9 rounded-full flex items-center justify-center font-semibold" style="background: var(--primary); color: var(--surface)" aria-hidden="true">
                    {{ comment.user.name.charAt(0).toUpperCase() }}
                </div>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between mb-1">
                    <div>
                        <p class="text-sm font-medium text-surface">
                            {{ comment.user.name }}
                        </p>
                        <p class="text-xs text-secondary">
                            {{ formatDateTime(comment.created_at) }}
                        </p>
                    </div>
                    <div v-if="isOwner" class="flex items-center space-x-2">
                        <button
                            type="button"
                            @click="startEdit"
                            class="link-theme focus-ring text-xs min-h-[44px] px-1"
                        >
                            Editar
                        </button>
                        <button
                            type="button"
                            @click="deleteComment"
                            class="text-error focus-ring text-xs min-h-[44px] px-1 hover:underline"
                        >
                            Excluir
                        </button>
                    </div>
                </div>
                <div v-if="!isEditing" class="text-sm text-surface whitespace-pre-wrap break-words">{{ comment.comment }}</div>
                <div v-else class="space-y-2">
                    <textarea
                        v-model="editedComment"
                        rows="3"
                        aria-label="Editar comentário"
                        class="input-theme block w-full"
                    ></textarea>
                    <div class="flex justify-end space-x-2">
                        <SecondaryButton type="button" @click="cancelEdit">Cancelar</SecondaryButton>
                        <PrimaryButton type="button" @click="saveEdit">Salvar</PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <ConfirmationModal :show="showDeleteModal" @close="showDeleteModal = false">
        <template #title>
            Excluir Comentário
        </template>
        <template #content>
            Tem certeza que deseja excluir este comentário? Esta ação não pode ser desfeita.
        </template>
        <template #footer>
            <SecondaryButton type="button" class="mr-3" @click="showDeleteModal = false">Cancelar</SecondaryButton>
            <DangerButton type="button" @click="confirmDelete">Excluir</DangerButton>
        </template>
    </ConfirmationModal>
</template>
