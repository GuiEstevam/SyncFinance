<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PageContainer from '@/Components/PageContainer.vue';
import JunetaIcon from '@/Components/JunetaIcon.vue';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
});

// Só o que o app faz hoje.
const features = [
    {
        icon: 'swap-horizontal-outline',
        title: 'Transações com aprovação',
        text: 'Com as contas vinculadas, uma pessoa lança e a outra aprova. Valores até o limite de aprovação automática entram direto.',
    },
    {
        icon: 'wallet-outline',
        title: 'Saldo de vocês',
        text: 'O Início junta as receitas e as despesas das duas pessoas vinculadas.',
    },
    {
        icon: 'flag-outline',
        title: 'Metas',
        text: 'Crie metas, registre contribuições e acompanhe o progresso.',
    },
    {
        icon: 'pricetags-outline',
        title: 'Categorias',
        text: 'Use as categorias padrão ou crie as suas para organizar os lançamentos.',
    },
    {
        icon: 'notifications-outline',
        title: 'Avisos no app',
        text: 'Lançamentos, aprovações, rejeições e comentários geram um aviso para a outra pessoa.',
    },
];
</script>

<template>
    <Head title="Boas-vindas" />

    <main class="min-h-screen flex items-center bg-background">
        <PageContainer>
            <div class="grid gap-10 lg:grid-cols-2 lg:gap-16 lg:items-center">
                <section class="text-center lg:text-left">
                    <JunetaIcon size="xlarge" />
                    <p class="mt-4 text-lg font-bold text-surface">Juneta</p>
                    <h1 class="mt-2 text-4xl sm:text-5xl font-bold text-surface text-balance">
                        Duas metades, uma conta só.
                    </h1>
                    <p class="mt-4 text-lg font-semibold text-surface text-balance">O combinado não sai caro.</p>
                    <p class="mt-2 mx-auto lg:mx-0 max-w-md text-secondary">
                        Para qualquer dupla que divide as contas: uma pessoa lança, a outra aprova, e as duas acompanham saldo e metas.
                    </p>

                    <div v-if="canLogin" class="mt-8 flex flex-col sm:flex-row gap-3 justify-center lg:justify-start">
                        <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="btn-primary">
                            Ir para o Início
                        </Link>
                        <template v-else-if="canRegister">
                            <Link :href="route('register')" class="btn-primary">Criar conta</Link>
                            <Link :href="route('login')" class="btn-secondary">Entrar</Link>
                        </template>
                        <Link v-else :href="route('login')" class="btn-primary">Entrar</Link>
                    </div>
                </section>

                <section aria-labelledby="recursos">
                    <h2 id="recursos" class="sr-only">O que o app faz</h2>
                    <ul class="panel overflow-hidden divide-y divide-[var(--border)]">
                        <li v-for="feature in features" :key="feature.title" class="flex gap-4 p-4 sm:p-5">
                            <ion-icon :name="feature.icon" class="w-6 h-6 shrink-0 text-primary" aria-hidden="true"></ion-icon>
                            <div class="min-w-0">
                                <h3 class="font-semibold text-surface">{{ feature.title }}</h3>
                                <p class="mt-1 text-sm text-secondary">{{ feature.text }}</p>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>
        </PageContainer>
    </main>
</template>
