<script setup>
import { useForm } from '@inertiajs/vue3';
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
        <div>
            <InputLabel for="name" value="Nome *" />
            <TextInput
                id="name"
                v-model="form.name"
                type="text"
                class="mt-1 block w-full"
                required
                autofocus
            />
            <InputError :message="form.errors.name" class="mt-2" />
        </div>

        <div>
            <InputLabel for="monthly_budget" value="Orçamento Mensal (R$)" />
            <div class="relative mt-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <span class="text-gray-500 dark:text-gray-400 sm:text-sm">R$</span>
                </div>
                <TextInput
                    id="monthly_budget"
                    v-model="form.monthly_budget"
                    type="number"
                    step="0.01"
                    min="0"
                    class="pl-8 block w-full"
                    placeholder="0,00"
                />
            </div>
            <InputError :message="form.errors.monthly_budget" class="mt-2" />
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Defina seu orçamento mensal para acompanhamento financeiro
            </p>
        </div>

        <div class="flex justify-end">
            <PrimaryButton :disabled="form.processing">
                <span v-if="form.processing">Salvando...</span>
                <span v-else>Salvar Alterações</span>
            </PrimaryButton>
        </div>
    </form>
</template>
