<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import CurrencyInput from '@/Components/CurrencyInput.vue';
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
            <CurrencyInput id="amount" v-model="form.amount" required />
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
