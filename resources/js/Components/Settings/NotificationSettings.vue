<script setup>
import { useForm } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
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
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                Notificações por Email
            </h3>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-6">
                Escolha quais notificações você deseja receber por email
            </p>

            <div class="space-y-4">
                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="flex-1">
                        <InputLabel for="email_transaction_created" value="Transação Criada" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Receber email quando uma nova transação for criada
                        </p>
                    </div>
                    <input
                        id="email_transaction_created"
                        v-model="form.email_transaction_created"
                        type="checkbox"
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                </div>

                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="flex-1">
                        <InputLabel for="email_transaction_approved" value="Transação Aprovada" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Receber email quando uma transação for aprovada
                        </p>
                    </div>
                    <input
                        id="email_transaction_approved"
                        v-model="form.email_transaction_approved"
                        type="checkbox"
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                </div>

                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="flex-1">
                        <InputLabel for="email_transaction_rejected" value="Transação Rejeitada" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Receber email quando uma transação for rejeitada
                        </p>
                    </div>
                    <input
                        id="email_transaction_rejected"
                        v-model="form.email_transaction_rejected"
                        type="checkbox"
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                </div>

                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="flex-1">
                        <InputLabel for="email_goal_upcoming" value="Meta Próxima do Prazo" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Receber email quando uma meta estiver próxima do prazo
                        </p>
                    </div>
                    <input
                        id="email_goal_upcoming"
                        v-model="form.email_goal_upcoming"
                        type="checkbox"
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                </div>

                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="flex-1">
                        <InputLabel for="email_goal_achieved" value="Meta Atingida" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Receber email quando uma meta for atingida
                        </p>
                    </div>
                    <input
                        id="email_goal_achieved"
                        v-model="form.email_goal_achieved"
                        type="checkbox"
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                </div>

                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="flex-1">
                        <InputLabel for="email_partner_action" value="Ações do Parceiro" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Receber email quando seu parceiro realizar ações importantes
                        </p>
                    </div>
                    <input
                        id="email_partner_action"
                        v-model="form.email_partner_action"
                        type="checkbox"
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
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
