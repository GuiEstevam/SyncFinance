<script setup>
import { computed, onMounted } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: Number,
        required: true,
    },
});

const messages = {
    403: {
        title: 'Acesso negado',
        description: 'Você não tem permissão para abrir esta página. Volte e escolha outra opção.',
    },
    404: {
        title: 'Página não encontrada',
        description: 'O endereço não existe ou o item foi removido. Confira o link ou volte.',
    },
    419: {
        title: 'Sessão expirada',
        description: 'Sua sessão expirou. Volte, atualize a página e tente novamente.',
    },
    429: {
        title: 'Muitas tentativas',
        description: 'Aguarde um momento antes de tentar novamente.',
    },
    500: {
        title: 'Erro no servidor',
        description: 'Algo deu errado do nosso lado. Tente novamente em alguns instantes.',
    },
    503: {
        title: 'Em manutenção',
        description: 'O sistema está temporariamente indisponível. Tente novamente em alguns minutos.',
    },
};

const fallback = {
    title: 'Algo deu errado',
    description: 'Não foi possível abrir esta página. Volte e tente novamente.',
};

const message = computed(() => messages[props.status] ?? fallback);

// As props compartilhadas podem não chegar nas páginas de erro.
const page = usePage();

onMounted(() => {
    const preference = page.props.auth?.user?.theme_preference;

    // A escolha salva no navegador (themeManager) tem prioridade sobre a do cadastro.
    if (['light', 'dark'].includes(preference) && !localStorage.getItem('theme')) {
        window.themeManager?.setTheme(preference);
    }
});

const goBack = () => {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        window.location.assign('/');
    }
};
</script>

<template>
    <Head :title="message.title">
        <meta head-key="robots" name="robots" content="noindex" />
    </Head>

    <main class="flex min-h-screen items-center justify-center bg-[var(--background)] p-4 sm:p-8">
        <div class="w-full max-w-xl rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-6 text-center text-[var(--text)] shadow-sm sm:p-10">
            <p class="text-6xl font-bold tabular-nums text-[var(--text-secondary)] sm:text-7xl">
                {{ status }}
            </p>
            <h1 class="mt-4 text-2xl font-semibold sm:text-3xl">
                {{ message.title }}
            </h1>
            <p class="mx-auto mt-3 max-w-md text-base">
                {{ message.description }}
            </p>

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <button
                    type="button"
                    class="rounded-lg border border-[var(--text)] bg-[var(--text)] px-6 py-3 text-sm font-semibold text-[var(--surface)] transition-opacity hover:opacity-90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--text)]"
                    @click="goBack"
                >
                    Voltar
                </button>
                <a
                    href="/"
                    class="rounded-lg border border-[var(--border)] px-6 py-3 text-sm font-semibold transition-colors hover:bg-[var(--hover)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--text)]"
                >
                    Ir para o início
                </a>
            </div>
        </div>
    </main>
</template>
