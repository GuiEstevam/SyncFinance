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
    auto_approve_limit: props.user.auto_approve_limit || false,
    auto_approve_amount: props.user.auto_approve_amount || '',
});

const submit = () => {
    form.patch(route('settings.update-approval'), {
        preserveScroll: true,
        onSuccess: () => {
            window.showToast('Configurações de aprovação atualizadas com sucesso!', 'success');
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
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                Auto-Aprovação de Transações
            </h3>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-6">
                Configure limites para aprovação automática de transações
            </p>

            <div class="space-y-4">
                <div class="flex items-center space-x-3 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <input
                        id="auto_approve_limit"
                        v-model="form.auto_approve_limit"
                        type="checkbox"
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                    <InputLabel for="auto_approve_limit" value="Ativar limite de auto-aprovação" />
                </div>

                <div v-if="form.auto_approve_limit">
                    <InputLabel for="auto_approve_amount" value="Valor máximo para auto-aprovação (R$) *" />
                    <CurrencyInput id="auto_approve_amount" v-model="form.auto_approve_amount" :required="form.auto_approve_limit" />
                    <InputError :message="form.errors.auto_approve_amount" class="mt-2" />
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Transações até este valor serão aprovadas automaticamente. Sem parceiro vinculado, todas são.
                    </p>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <PrimaryButton :disabled="form.processing">
                <span v-if="form.processing">Salvando...</span>
                <span v-else>Salvar Alterações</span>
            </PrimaryButton>
        </div>
    </form>
</template>
