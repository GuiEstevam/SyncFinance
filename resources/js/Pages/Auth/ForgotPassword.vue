<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    status: String,
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Esqueci a senha" />

    <AuthenticationCard>
        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <h1 class="mb-4 text-xl font-bold text-surface">Esqueci a senha</h1>

        <div class="mb-4 text-sm text-secondary">
            Esqueceu a senha? Sem problema. Informe o seu e-mail e enviaremos um link para você criar uma nova.
        </div>

        <p role="status" class="font-medium text-sm text-success" :class="{ 'mb-4': status }">{{ status }}</p>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="E-mail" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    required
                    autofocus
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="flex justify-end mt-4">
                <PrimaryButton class="w-full sm:w-auto" :disabled="form.processing">
                    {{ form.processing ? 'Enviando...' : 'Enviar link' }}
                </PrimaryButton>
            </div>
        </form>
    </AuthenticationCard>
</template>
