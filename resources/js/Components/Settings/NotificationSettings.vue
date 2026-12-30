<script setup>
import { useForm } from '@inertiajs/vue3';
import ToggleRow from '@/Components/Settings/ToggleRow.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    user: Object,
});

const preferences = props.user.notification_preferences || {
    email_transaction_created: true,
    email_transaction_approved: true,
    email_transaction_rejected: true,
    email_goal_upcoming: true,
    email_goal_achieved: true,
    email_partner_action: true,
};

const form = useForm({
    email_transaction_created: preferences.email_transaction_created ?? true,
    email_transaction_approved: preferences.email_transaction_approved ?? true,
    email_transaction_rejected: preferences.email_transaction_rejected ?? true,
    email_goal_upcoming: preferences.email_goal_upcoming ?? true,
    email_goal_achieved: preferences.email_goal_achieved ?? true,
    email_partner_action: preferences.email_partner_action ?? true,
});

const options = [
    { key: 'email_transaction_created', label: 'Transação Criada', description: 'Receber email quando uma nova transação for criada' },
    { key: 'email_transaction_approved', label: 'Transação Aprovada', description: 'Receber email quando uma transação for aprovada' },
    { key: 'email_transaction_rejected', label: 'Transação Recusada', description: 'Receber email quando uma transação for recusada' },
    { key: 'email_goal_upcoming', label: 'Meta Próxima do Prazo', description: 'Receber email quando uma meta estiver próxima do prazo' },
    { key: 'email_goal_achieved', label: 'Meta Atingida', description: 'Receber email quando uma meta for atingida' },
    { key: 'email_partner_action', label: 'Ações do Parceiro', description: 'Receber email quando seu parceiro realizar ações importantes' },
];

const submit = () => {
    form.patch(route('settings.update-notifications'), {
        preserveScroll: true,
        onSuccess: () => {
            window.showToast('Configurações de notificação atualizadas com sucesso!', 'success');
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
            <h2 class="text-lg font-semibold text-surface">Notificações por Email</h2>
            <p class="mt-1 text-sm text-secondary">
                Escolha quais notificações você deseja receber por email
            </p>

            <div class="mt-4 divide-y divide-[var(--border)] border-y border-theme">
                <ToggleRow
                    v-for="option in options"
                    :id="option.key"
                    :key="option.key"
                    v-model="form[option.key]"
                    :label="option.label"
                    :description="option.description"
                />
            </div>
        </div>

        <div class="flex justify-end">
            <PrimaryButton class="w-full sm:w-auto" :disabled="form.processing">
                {{ form.processing ? 'Salvando...' : 'Salvar alterações' }}
            </PrimaryButton>
        </div>
    </form>
</template>
