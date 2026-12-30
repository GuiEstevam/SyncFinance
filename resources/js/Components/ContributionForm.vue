<script setup>
import { useId } from 'vue';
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

const uid = useId();

const form = useForm({
    amount: '',
    description: '',
});

const submit = () => {
    if (form.processing) return;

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
    <form class="space-y-4" novalidate @submit.prevent="submit">
        <div>
            <InputLabel :for="`${uid}-amount`" value="Valor da contribuição" />
            <CurrencyInput :id="`${uid}-amount`" v-model="form.amount" required />
            <InputError :message="form.errors.amount" class="mt-2" />
        </div>

        <div>
            <InputLabel :for="`${uid}-description`" value="Descrição (opcional)" />
            <TextInput
                :id="`${uid}-description`"
                v-model="form.description"
                type="text"
                class="mt-1 block min-h-[44px] w-full"
                placeholder="Ex.: depósito mensal"
            />
            <InputError :message="form.errors.description" class="mt-2" />
        </div>

        <PrimaryButton :disabled="form.processing" class="w-full">
            {{ form.processing ? 'Adicionando...' : 'Adicionar contribuição' }}
        </PrimaryButton>
    </form>
</template>
