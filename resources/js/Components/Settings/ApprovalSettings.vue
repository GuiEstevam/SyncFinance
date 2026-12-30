<script setup>
import { useForm } from '@inertiajs/vue3';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import ToggleRow from '@/Components/Settings/ToggleRow.vue';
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
            <h2 class="text-lg font-semibold text-surface">Auto-aprovação de transações</h2>
            <p class="mt-1 text-sm text-secondary">
                Configure limites para aprovação automática de transações
            </p>

            <div class="mt-4 border-y border-theme">
                <ToggleRow
                    id="auto_approve_limit"
                    v-model="form.auto_approve_limit"
                    label="Ativar limite de auto-aprovação"
                />
            </div>

            <div v-if="form.auto_approve_limit" class="mt-4 max-w-sm">
                <InputLabel for="auto_approve_amount" value="Valor máximo para auto-aprovação *" />
                <CurrencyInput
                    id="auto_approve_amount"
                    v-model="form.auto_approve_amount"
                    :required="form.auto_approve_limit"
                    aria-describedby="auto_approve_amount_hint"
                />
                <InputError :message="form.errors.auto_approve_amount" class="mt-2" />
                <p id="auto_approve_amount_hint" class="mt-1 text-sm text-secondary">
                    Transações até este valor serão aprovadas automaticamente. Sem parceiro vinculado, todas são.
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
