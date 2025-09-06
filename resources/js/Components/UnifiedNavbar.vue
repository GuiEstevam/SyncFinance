<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ThemeSelector from '@/Components/ThemeSelector.vue';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    user: {
        type: Object,
        default: null,
    },
});
</script>

<template>
    <Head title="Sistema Financeiro para Casais" />
    
    <!-- Navbar Unificada -->
    <nav class="bg-white border-b border-gray-100 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex items-center">
                    <Link :href="user ? route('dashboard') : route('welcome')" class="flex items-center">
                        <div class="w-10 h-10 bg-gradient-to-r from-pink-500 to-purple-600 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h1 class="text-xl font-bold text-gray-900">Sistema Financeiro</h1>
                            <p class="text-xs text-gray-600">Para Casais</p>
                        </div>
                    </Link>
                </div>

                <!-- Navigation Links (apenas para usuários logados) -->
                <div v-if="user" class="hidden sm:flex sm:items-center sm:space-x-8">
                    <Link :href="route('dashboard')" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Dashboard
                    </Link>
                    <Link href="#" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Transações
                    </Link>
                    <Link href="#" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Metas
                    </Link>
                </div>

                <!-- Right Side -->
                <div class="flex items-center space-x-4">
                    <!-- Theme Selector -->
                    <ThemeSelector />
                    
                    <!-- Auth Links -->
                    <div v-if="!user && canLogin" class="flex items-center space-x-4">
                        <Link :href="route('login')" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                            Entrar
                        </Link>
                        <Link v-if="canRegister" :href="route('register')" class="bg-gradient-to-r from-pink-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-pink-600 hover:to-purple-700 transition-all duration-300 shadow-sm">
                            Cadastrar
                        </Link>
                    </div>

                    <!-- User Menu (apenas para usuários logados) -->
                    <div v-if="user" class="flex items-center space-x-4">
                        <span class="text-sm text-gray-700">Olá, {{ user.name }}!</span>
                        <Link :href="route('profile.show')" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                            Perfil
                        </Link>
                        <form @submit.prevent="logout" class="inline">
                            <button type="submit" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                                Sair
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</template>

<script>
import { router } from '@inertiajs/vue3';

export default {
    methods: {
        logout() {
            router.post(route('logout'));
        }
    }
};
</script>
