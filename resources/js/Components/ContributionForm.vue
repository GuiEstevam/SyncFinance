<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    goalId: {
        type: Number,
        required: true,
    },
});

const emit = defineEmits(['success']);

const form = useForm({
    amount: '',
    description: '',
});

const submit = () => {
    form.post(route('goals.add-contribution', props.goalId), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            window.showToast('Contribuição adicionada com sucesso!', 'success');
            emit('success');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao adicionar contribuição', 'error');
        },
    });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4">
        <div>
            <InputLabel for="amount" value="Valor da Contribuição (R$) *" />
            <div class="relative mt-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <span class="text-gray-500 dark:text-gray-400 sm:text-sm">R$</span>
                </div>
                <TextInput
                    id="amount"
                    v-model="form.amount"
                    type="number"
                    step="0.01"
                    min="0.01"
                    class="pl-8 block w-full"
                    placeholder="0,00"
                    required
                />
            </div>
            <InputError :message="form.errors.amount" class="mt-2" />
        </div>

        <div>
            <InputLabel for="description" value="Descrição (opcional)" />
            <TextInput
                id="description"
                v-model="form.description"
                type="text"
                class="mt-1 block w-full"
                placeholder="Ex: Depósito mensal"
            />
            <InputError :message="form.errors.description" class="mt-2" />
        </div>

        <div class="flex justify-end">
            <PrimaryButton :disabled="form.processing">
                <span v-if="form.processing">Adicionando...</span>
                <span v-else>Adicionar Contribuição</span>
            </PrimaryButton>
        </div>
    </form>
</template>
