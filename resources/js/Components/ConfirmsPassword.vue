<script setup>
import { ref, reactive, nextTick, useId } from 'vue';
import DialogModal from './DialogModal.vue';
import InputError from './InputError.vue';
import InputLabel from './InputLabel.vue';
import PrimaryButton from './PrimaryButton.vue';
import SecondaryButton from './SecondaryButton.vue';
import TextInput from './TextInput.vue';

const emit = defineEmits(['confirmed']);

defineProps({
    title: {
        type: String,
        default: 'Confirme sua senha',
    },
    content: {
        type: String,
        default: 'Por segurança, digite sua senha para continuar.',
    },
    button: {
        type: String,
        default: 'Confirmar',
    },
});

const confirmingPassword = ref(false);

const form = reactive({
    password: '',
    error: '',
    processing: false,
});

const passwordInput = ref(null);
const passwordId = useId();
let checking = false;

const startConfirmingPassword = () => {
    if (checking) return;
    checking = true;

    axios.get(route('password.confirmation')).then(response => {
        if (response.data.confirmed) {
            emit('confirmed');
        } else {
            confirmingPassword.value = true;

            setTimeout(() => passwordInput.value?.focus(), 250);
        }
    }).catch(() => {
        window.showToast('Não foi possível verificar sua senha. Tente de novo.', 'error');
    }).finally(() => {
        checking = false;
    });
};

const confirmPassword = () => {
    if (form.processing) return;
    form.processing = true;
    form.error = '';

    axios.post(route('password.confirm'), {
        password: form.password,
    }).then(() => {
        form.processing = false;

        closeModal();
        nextTick().then(() => emit('confirmed'));

    }).catch(error => {
        form.processing = false;
        form.error = error.response?.data?.errors?.password?.[0]
            ?? 'Não foi possível confirmar a senha. Tente de novo.';
        passwordInput.value?.focus();
    });
};

const closeModal = () => {
    confirmingPassword.value = false;
    form.password = '';
    form.error = '';
};
</script>

<template>
    <span>
        <span @click="startConfirmingPassword">
            <slot />
        </span>

        <DialogModal :show="confirmingPassword" @close="closeModal">
            <template #title>
                {{ title }}
            </template>

            <template #content>
                <p>{{ content }}</p>

                <div class="mt-4 max-w-sm">
                    <InputLabel :for="passwordId" value="Senha atual" />
                    <TextInput
                        :id="passwordId"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="mt-1 block w-full"
                        autocomplete="current-password"
                        @keyup.enter="confirmPassword"
                    />

                    <InputError :message="form.error" class="mt-2" />
                </div>
            </template>

            <template #footer>
                <SecondaryButton @click="closeModal">
                    Cancelar
                </SecondaryButton>

                <PrimaryButton
                    class="ms-3"
                    :disabled="form.processing"
                    @click="confirmPassword"
                >
                    {{ form.processing ? 'Confirmando...' : button }}
                </PrimaryButton>
            </template>
        </DialogModal>
    </span>
</template>
