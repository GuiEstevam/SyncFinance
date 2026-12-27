<script setup>
import { ref, useId } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import ActionSection from '@/Components/ActionSection.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    sessions: Array,
});

const confirmingLogout = ref(false);
const passwordInput = ref(null);
const passwordId = useId();

const form = useForm({
    password: '',
});

const confirmLogout = () => {
    confirmingLogout.value = true;

    setTimeout(() => passwordInput.value?.focus(), 250);
};

const logoutOtherBrowserSessions = () => {
    if (form.processing) return;

    form.delete(route('other-browser-sessions.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingLogout.value = false;

    form.reset();
    form.clearErrors();
};
</script>

<template>
    <ActionSection>
        <template #title>
            Aparelhos conectados
        </template>

        <template #description>
            Veja onde sua conta está aberta e saia dos outros navegadores e aparelhos.
        </template>

        <template #content>
            <p class="max-w-2xl text-sm text-secondary">
                A lista mostra os acessos recentes e pode não incluir todos. Se você suspeitar que alguém entrou na sua
                conta, troque também a senha.
            </p>

            <ul v-if="sessions.length > 0" class="mt-5 space-y-4">
                <li v-for="(session, i) in sessions" :key="i" class="flex items-center gap-3">
                    <ion-icon
                        :name="session.agent.is_desktop ? 'desktop-outline' : 'phone-portrait-outline'"
                        class="shrink-0 size-8 text-secondary"
                        aria-hidden="true"
                    ></ion-icon>

                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-surface break-words">
                            {{ session.agent.platform || 'Sistema desconhecido' }} - {{ session.agent.browser || 'Navegador desconhecido' }}
                        </div>

                        <div class="text-xs text-secondary break-words">
                            {{ session.ip_address }},
                            <span v-if="session.is_current_device" class="text-success font-semibold">este aparelho</span>
                            <span v-else>último acesso {{ session.last_active }}</span>
                        </div>
                    </div>
                </li>
            </ul>

            <p v-else class="mt-5 text-sm text-secondary">Nenhuma sessão para mostrar.</p>

            <div class="flex flex-wrap items-center gap-3 mt-5">
                <PrimaryButton type="button" @click="confirmLogout">
                    Sair dos outros aparelhos
                </PrimaryButton>

                <ActionMessage :on="form.recentlySuccessful">
                    Pronto.
                </ActionMessage>
            </div>

            <DialogModal :show="confirmingLogout" @close="closeModal">
                <template #title>
                    Sair dos outros aparelhos
                </template>

                <template #content>
                    <p>Digite sua senha para encerrar os acessos nos outros navegadores e aparelhos.</p>

                    <div class="mt-4 max-w-sm">
                        <InputLabel :for="passwordId" value="Senha atual" />
                        <TextInput
                            :id="passwordId"
                            ref="passwordInput"
                            v-model="form.password"
                            type="password"
                            class="mt-1 block w-full"
                            autocomplete="current-password"
                            @keyup.enter="logoutOtherBrowserSessions"
                        />

                        <InputError :message="form.errors.password" class="mt-2" />
                    </div>
                </template>

                <template #footer>
                    <SecondaryButton @click="closeModal">
                        Cancelar
                    </SecondaryButton>

                    <PrimaryButton class="ms-3" :disabled="form.processing" @click="logoutOtherBrowserSessions">
                        {{ form.processing ? 'Saindo...' : 'Sair dos outros' }}
                    </PrimaryButton>
                </template>
            </DialogModal>
        </template>
    </ActionSection>
</template>
