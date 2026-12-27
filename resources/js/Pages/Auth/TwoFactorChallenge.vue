<script setup>
import { nextTick, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const recovery = ref(false);

const form = useForm({
    code: '',
    recovery_code: '',
});

const recoveryCodeInput = ref(null);
const codeInput = ref(null);

const toggleRecovery = async () => {
    recovery.value = !recovery.value;

    await nextTick();

    if (recovery.value) {
        recoveryCodeInput.value.focus();
        form.code = '';
    } else {
        codeInput.value.focus();
        form.recovery_code = '';
    }
};

const submit = () => {
    form.post(route('two-factor.login'));
};
</script>

<template>
    <Head title="Verificação em duas etapas" />

    <AuthenticationCard>
        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <h1 class="mb-4 text-xl font-bold text-surface">Verificação em duas etapas</h1>

        <div class="mb-4 text-sm text-secondary">
            <template v-if="! recovery">
                Informe o código gerado pelo seu aplicativo autenticador para entrar.
            </template>

            <template v-else>
                Informe um dos seus códigos de recuperação para entrar.
            </template>
        </div>

        <form @submit.prevent="submit">
            <div v-if="! recovery">
                <InputLabel for="code" value="Código" />
                <TextInput
                    id="code"
                    ref="codeInput"
                    v-model="form.code"
                    type="text"
                    inputmode="numeric"
                    class="mt-1 block w-full"
                    required
                    autofocus
                    autocomplete="one-time-code"
                />
                <InputError class="mt-2" :message="form.errors.code" />
            </div>

            <div v-else>
                <InputLabel for="recovery_code" value="Código de recuperação" />
                <TextInput
                    id="recovery_code"
                    ref="recoveryCodeInput"
                    v-model="form.recovery_code"
                    type="text"
                    class="mt-1 block w-full"
                    required
                    autocapitalize="off"
                    spellcheck="false"
                    autocomplete="one-time-code"
                />
                <InputError class="mt-2" :message="form.errors.recovery_code" />
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 mt-4">
                <button type="button" class="link-theme focus-ring underline text-sm rounded-md min-h-[44px]" @click.prevent="toggleRecovery">
                    <template v-if="! recovery">
                        Usar um código de recuperação
                    </template>

                    <template v-else>
                        Usar o código do aplicativo
                    </template>
                </button>

                <PrimaryButton class="w-full sm:w-auto" :disabled="form.processing">
                    {{ form.processing ? 'Entrando...' : 'Entrar' }}
                </PrimaryButton>
            </div>
        </form>
    </AuthenticationCard>
</template>
