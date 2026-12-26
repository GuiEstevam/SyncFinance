<script setup>
import { useForm } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    transactionId: {
        type: Number,
        required: true,
    },
});

const emit = defineEmits(['success']);

const form = useForm({
    comment: '',
});

const submit = () => {
    form.post(route('comments.store', props.transactionId), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            window.showToast('Comentário adicionado com sucesso!', 'success');
            emit('success');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao adicionar comentário', 'error');
        },
    });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4">
        <div>
            <InputLabel for="comment" value="Adicionar Comentário" />
            <textarea
                id="comment"
                v-model="form.comment"
                rows="3"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                placeholder="Digite seu comentário..."
                required
            ></textarea>
            <InputError :message="form.errors.comment" class="mt-2" />
        </div>

        <div class="flex justify-end">
            <PrimaryButton :disabled="form.processing">
                <span v-if="form.processing">Enviando...</span>
                <span v-else>Enviar Comentário</span>
            </PrimaryButton>
        </div>
    </form>
</template>
