<script setup>
import { Head, Link } from '@inertiajs/vue3';
import UnifiedNavbar from '@/Components/UnifiedNavbar.vue';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Head title="Sistema Financeiro para Casais" />
    <div class="min-h-screen">
        <!-- Navbar Unificada -->
        <UnifiedNavbar 
            :can-login="canLogin" 
            :can-register="canRegister" 
            :user="$page.props.auth.user" 
        />

        <!-- Main Content -->
        <main>
            <!-- Hero Section -->
            <section class="bg-gradient-to-br from-pink-50 via-purple-50 to-pink-50 py-20">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="text-center">
                        <h1 class="text-4xl md:text-6xl font-bold text-gray-900 mb-6">
                            Sistema Financeiro
                            <span class="block text-transparent bg-clip-text bg-gradient-to-r from-pink-500 to-purple-600">
                                Para Casais
                            </span>
                        </h1>
                        <p class="text-xl text-gray-600 mb-8 max-w-3xl mx-auto">
                            Gerencie suas finanças em conjunto com transparência, organização e planejamento para seus objetivos futuros.
                        </p>
                        
                        <div v-if="canLogin" class="flex flex-col sm:flex-row gap-4 justify-center">
                            <Link
                                v-if="$page.props.auth.user"
                                :href="route('dashboard')"
                                class="btn-primary text-lg px-8 py-4"
                            >
                                Acessar Dashboard
                            </Link>
                            <template v-else>
                                <Link
                                    :href="route('login')"
                                    class="btn-primary text-lg px-8 py-4"
                                >
                                    Começar Agora
                                </Link>
                                <Link
                                    v-if="canRegister"
                                    :href="route('register')"
                                    class="btn-secondary text-lg px-8 py-4"
                                >
                                    Criar Conta
                                </Link>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Features Section -->
            <section class="py-20 bg-white">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="text-center mb-16">
                        <h2 class="text-3xl font-bold text-gray-900 mb-4">
                            Funcionalidades Principais
                        </h2>
                        <p class="text-lg text-gray-600">
                            Tudo que vocês precisam para organizar suas finanças
                        </p>
                    </div>

                    <div class="grid md:grid-cols-3 gap-8">
                        <!-- Feature 1 -->
                        <div class="text-center p-6 rounded-xl bg-gradient-to-br from-pink-50 to-purple-50">
                            <div class="w-16 h-16 bg-gradient-to-r from-pink-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-semibold text-gray-900 mb-2">Controle de Gastos</h3>
                            <p class="text-gray-600">
                                Registre e categorize todas as despesas com aprovação automática baseada em valores configuráveis.
                            </p>
                        </div>

                        <!-- Feature 2 -->
                        <div class="text-center p-6 rounded-xl bg-gradient-to-br from-purple-50 to-pink-50">
                            <div class="w-16 h-16 bg-gradient-to-r from-purple-500 to-pink-600 rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-semibold text-gray-900 mb-2">Metas Financeiras</h3>
                            <p class="text-gray-600">
                                Defina objetivos como casamento, móveis ou viagens e acompanhe o progresso em tempo real.
                            </p>
                        </div>

                        <!-- Feature 3 -->
                        <div class="text-center p-6 rounded-xl bg-gradient-to-br from-pink-50 to-purple-50">
                            <div class="w-16 h-16 bg-gradient-to-r from-pink-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-semibold text-gray-900 mb-2">Relatórios Inteligentes</h3>
                            <p class="text-gray-600">
                                Visualize gráficos e indicadores para entender padrões de gastos e melhorar a economia.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- CTA Section -->
            <section class="py-20 bg-gradient-to-r from-pink-500 to-purple-600">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                    <h2 class="text-3xl font-bold text-white mb-4">
                        Pronto para começar?
                    </h2>
                    <p class="text-xl text-pink-100 mb-8">
                        Organize suas finanças em conjunto e alcance seus objetivos
                    </p>
                    
                    <div v-if="canLogin" class="flex flex-col sm:flex-row gap-4 justify-center">
                        <Link
                            v-if="$page.props.auth.user"
                            :href="route('dashboard')"
                            class="bg-white text-purple-600 hover:bg-gray-50 px-8 py-4 rounded-lg font-semibold text-lg transition-colors shadow-lg"
                        >
                            Acessar Dashboard
                        </Link>
                        <template v-else>
                            <Link
                                :href="route('register')"
                                class="bg-white text-purple-600 hover:bg-gray-50 px-8 py-4 rounded-lg font-semibold text-lg transition-colors shadow-lg"
                            >
                                Criar Conta Gratuita
                            </Link>
                        </template>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="bg-gray-900 text-white py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center">
                    <div class="flex items-center justify-center mb-4">
                        <div class="w-8 h-8 bg-gradient-to-r from-pink-500 to-purple-600 rounded-lg flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold">Sistema Financeiro para Casais</h3>
                    </div>
                    <p class="text-gray-400 mb-4">
                        Desenvolvido com Laravel, Vue.js e muito amor ❤️
                    </p>
                    <p class="text-sm text-gray-500">
                        Laravel v{{ laravelVersion }} (PHP v{{ phpVersion }})
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>