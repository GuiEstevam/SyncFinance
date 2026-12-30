<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    status: String,
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <Head title="Confirmar e-mail" />

    <AuthenticationCard>
        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <h1 class="mb-4 text-xl font-bold text-surface">Confirmar e-mail</h1>

        <div class="mb-4 text-sm text-secondary">
            Antes de continuar, confirme o seu e-mail pelo link que acabamos de enviar. Se não recebeu, podemos enviar outro.
        </div>

        <p role="status" class="font-medium text-sm text-success" :class="{ 'mb-4': verificationLinkSent }">
            {{ verificationLinkSent ? 'Enviamos um novo link de confirmação para o e-mail do seu perfil.' : '' }}
        </p>

        <form @submit.prevent="submit">
            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <PrimaryButton class="w-full sm:w-auto" :disabled="form.processing">
                    {{ form.processing ? 'Enviando...' : 'Reenviar e-mail' }}
                </PrimaryButton>

                <div class="flex justify-center gap-4">
                    <Link
                        :href="route('profile.show')"
                        class="link-theme focus-ring underline text-sm rounded-md inline-flex items-center min-h-[44px]"
                    >
                        Editar perfil</Link>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="link-theme focus-ring underline text-sm rounded-md inline-flex items-center min-h-[44px]"
                    >
                        Sair
                    </Link>
                </div>
            </div>
        </form>
    </AuthenticationCard>
</template>
