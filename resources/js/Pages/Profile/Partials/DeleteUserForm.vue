<script setup>
import { ref, useId } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionSection from '@/Components/ActionSection.vue';
import DangerButton from '@/Components/DangerButton.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);
const passwordId = useId();

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    setTimeout(() => passwordInput.value?.focus(), 250);
};

const deleteUser = () => {
    if (form.processing) return;

    form.delete(route('current-user.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.reset();
    form.clearErrors();
};
</script>

<template>
    <ActionSection>
        <template #title>
            <span class="text-error">Excluir conta</span>
        </template>

        <template #description>
            Ação permanente: não dá para desfazer.
        </template>

        <template #content>
            <div class="max-w-2xl space-y-3 text-sm text-secondary">
                <p>São apagados para sempre: suas transações, categorias, metas, avisos e comentários.</p>
                <p>Se vocês estiverem vinculados, o vínculo é desfeito e a outra pessoa continua com as transações dela.</p>
                <p>
                    Uma categoria sua usada por outra pessoa, mesmo já desvinculada, passa a ser dela. Os comentários de
                    outras pessoas nas suas transações somem junto.
                </p>
            </div>

            <div class="mt-5">
                <DangerButton @click="confirmUserDeletion">
                    Excluir conta
                </DangerButton>
            </div>

            <DialogModal :show="confirmingUserDeletion" @close="closeModal">
                <template #title>
                    Excluir sua conta?
                </template>

                <template #content>
                    <p>
                        Seus dados serão apagados para sempre e não dá para desfazer. Digite sua senha para confirmar.
                    </p>

                    <div class="mt-4 max-w-sm">
                        <InputLabel :for="passwordId" value="Senha atual" />
                        <TextInput
                            :id="passwordId"
                            ref="passwordInput"
                            v-model="form.password"
                            type="password"
                            class="mt-1 block w-full"
                            autocomplete="current-password"
                            @keyup.enter="deleteUser"
                        />

                        <InputError :message="form.errors.password" class="mt-2" />
                    </div>
                </template>

                <template #footer>
                    <SecondaryButton @click="closeModal">
                        Cancelar
                    </SecondaryButton>

                    <DangerButton class="ms-3" :disabled="form.processing" @click="deleteUser">
                        {{ form.processing ? 'Excluindo...' : 'Excluir conta' }}
                    </DangerButton>
                </template>
            </DialogModal>
        </template>
    </ActionSection>
</template>
