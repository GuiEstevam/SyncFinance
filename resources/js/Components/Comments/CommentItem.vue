<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { formatDateTime } from '@/utils/formatters';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';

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
    <div class="comment-item bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
        <div class="flex items-start space-x-3">
            <div class="flex-shrink-0">
                <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center text-white font-semibold">
                    {{ comment.user.name.charAt(0).toUpperCase() }}
                </div>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between mb-1">
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                            {{ comment.user.name }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ formatDateTime(comment.created_at) }}
                        </p>
                    </div>
                    <div v-if="isOwner" class="flex items-center space-x-2">
                        <button
                            @click="startEdit"
                            class="text-xs text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300"
                        >
                            Editar
                        </button>
                        <button
                            @click="deleteComment"
                            class="text-xs text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300"
                        >
                            Excluir
                        </button>
                    </div>
                </div>
                <div v-if="!isEditing" class="text-sm text-gray-700 dark:text-gray-300">
                    {{ comment.comment }}
                </div>
                <div v-else class="space-y-2">
                    <textarea
                        v-model="editedComment"
                        rows="3"
                        class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    ></textarea>
                    <div class="flex justify-end space-x-2">
                        <button
                            @click="cancelEdit"
                            class="px-3 py-1 text-sm text-gray-600 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300"
                        >
                            Cancelar
                        </button>
                        <button
                            @click="saveEdit"
                            class="px-3 py-1 text-sm bg-blue-600 text-white rounded-md hover:bg-blue-700"
                        >
                            Salvar
                        </button>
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
            <button
                type="button"
                class="px-4 py-2 bg-gray-300 text-gray-800 rounded-lg hover:bg-gray-400 mr-3"
                @click="showDeleteModal = false"
            >
                Cancelar
            </button>
            <button
                type="button"
                class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700"
                @click="confirmDelete"
            >
                Excluir
            </button>
        </template>
    </ConfirmationModal>
</template>
