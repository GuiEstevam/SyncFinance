<script setup>
import { useForm } from '@inertiajs/vue3';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    user: Object,
});

const form = useForm({
    name: props.user.name,
    monthly_budget: props.user.monthly_budget || '',
});

const submit = () => {
    form.patch(route('settings.update'), {
        preserveScroll: true,
        onSuccess: () => {
            window.showToast('Configurações gerais atualizadas com sucesso!', 'success');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao atualizar configurações', 'error');
        },
    });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 sm:items-start">
            <div>
                <InputLabel for="name" value="Nome *" />
                <TextInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="mt-1 block w-full min-h-[44px]"
                    required
                    autofocus
                />
                <InputError :message="form.errors.name" class="mt-2" />
            </div>

            <div>
                <InputLabel for="monthly_budget" value="Orçamento mensal" />
                <CurrencyInput id="monthly_budget" v-model="form.monthly_budget" aria-describedby="monthly_budget_hint" />
                <InputError :message="form.errors.monthly_budget" class="mt-2" />
                <p id="monthly_budget_hint" class="mt-1 text-sm text-secondary">
                    Defina seu orçamento mensal para acompanhamento financeiro
                </p>
            </div>
        </div>

        <div class="flex justify-end">
            <PrimaryButton class="w-full sm:w-auto" :disabled="form.processing">
                {{ form.processing ? 'Salvando...' : 'Salvar alterações' }}
            </PrimaryButton>
        </div>
    </form>
</template>
