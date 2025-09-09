<script setup>
import { Link, router } from '@inertiajs/vue3';
import ThemeSelector from '@/Components/ThemeSelector.vue';
import { ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: false,
    },
    canRegister: {
        type: Boolean,
        default: false,
    },
    user: {
        type: Object,
        default: null,
    },
});


const logout = () => {
    router.post(route('logout'));
};

// Estados dos menus
const isUserMenuOpen = ref(false);
const isMobileMenuOpen = ref(false);

// Função para fechar menus ao clicar fora
const handleClickOutside = (event) => {
    if (!event.target.closest('.user-menu-container')) {
        isUserMenuOpen.value = false;
    }
    if (!event.target.closest('.mobile-menu-container')) {
        isMobileMenuOpen.value = false;
    }
};

// Função para alternar menu do usuário
const toggleUserMenu = () => {
    isUserMenuOpen.value = !isUserMenuOpen.value;
    isMobileMenuOpen.value = false; // Fechar menu mobile se estiver aberto
};

// Função para alternar menu mobile
const toggleMobileMenu = () => {
    isMobileMenuOpen.value = !isMobileMenuOpen.value;
    isUserMenuOpen.value = false; // Fechar menu do usuário se estiver aberto
};

// Função para fechar todos os menus
const closeAllMenus = () => {
    isUserMenuOpen.value = false;
    isMobileMenuOpen.value = false;
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

const logoSvg = `
    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
    </svg>
`;
</script>

<template>
    <nav class="bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo e Título -->
                <div class="flex items-center">
                    <Link :href="props.user ? route('dashboard') : route('welcome')" class="flex items-center">
                        <div class="w-10 h-10 bg-gradient-to-r from-primary-500 to-secondary-500 rounded-lg flex items-center justify-center">
                            <div v-html="logoSvg"></div>
                        </div>
                        <div class="ml-3">
                            <h1 class="text-xl font-bold text-gray-900">GJ Finance HUB</h1>
                            <p class="text-xs text-gray-600">Para Casais</p>
                        </div>
                    </Link>
                </div>

                <!-- Links de Navegação (Desktop) -->
                <div v-if="props.user" class="hidden md:flex items-center space-x-8">
                    <Link :href="route('dashboard')" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Dashboard
                    </Link>
                    <Link :href="route('categories.index')" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Categorias
                    </Link>
                    <Link :href="route('transactions.index')" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Transações
                    </Link>
                    <Link href="#" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Metas
                    </Link>
                </div>

                <!-- Lado Direito -->
                <div class="flex items-center">
                    <!-- Links de Autenticação (Desktop - Usuários não logados) -->
                    <div v-if="!props.user && props.canLogin" class="hidden md:flex items-center space-x-4">
                        <Link :href="route('login')" class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                            Entrar
                        </Link>
                        <Link v-if="props.canRegister" :href="route('register')" class="bg-gradient-to-r from-primary-500 to-secondary-500 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-secondary-600 transition-all duration-300 shadow-sm">
                            Cadastrar
                        </Link>
                    </div>

                    <!-- Menu do Usuário (Desktop) -->
                    <div v-if="props.user" class="hidden md:block relative user-menu-container">
                        <button 
                            @click="toggleUserMenu"
                            class="flex items-center text-sm border-2 border-transparent rounded-full focus:outline-none focus:border-gray-300 transition"
                        >
                            <div class="flex items-center space-x-3 px-3 py-2">
                                <div class="w-8 h-8 bg-gradient-to-r from-primary-500 to-secondary-500 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-medium">
                                        {{ props.user.name ? props.user.name.charAt(0).toUpperCase() : 'U' }}
                                    </span>
                                </div>
                                <div class="text-left">
                                    <p class="text-sm font-medium text-gray-900">Olá, {{ props.user.name || 'Usuário' }}</p>
                                    <p class="text-xs text-gray-500">{{ props.user.email }}</p>
                                </div>
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </button>

                            <!-- Dropdown do Usuário -->
                            <div 
                                v-show="isUserMenuOpen"
                                class="absolute right-0 mt-2 w-80 bg-white rounded-md shadow-lg py-1 z-[99999] border border-gray-200"
                            >
                            <!-- Informações do Usuário -->
                            <div class="px-4 py-3 border-b border-gray-200">
                                <p class="text-sm font-medium text-gray-900">{{ props.user.name }}</p>
                                <p class="text-sm text-gray-500">{{ props.user.email }}</p>
                            </div>

                            <!-- Seletor de Temas -->
                            <div class="px-4 py-4 border-b border-gray-200">
                                <ThemeSelector />
                            </div>

                            <!-- Links da Conta -->
                            <div class="block px-4 py-2 text-xs text-gray-400 uppercase tracking-wider">
                                Conta
                            </div>

                            <Link :href="route('profile.show')" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                Perfil
                            </Link>

                            <Link :href="route('partner.index')" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                </svg>
                                Parceiro
                            </Link>

                            <Link v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1721 9z"></path>
                                </svg>
                                API Tokens
                            </Link>

                            <div class="border-t border-gray-200" />

                            <!-- Logout -->
                            <form @submit.prevent="logout">
                                <button type="submit" class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                    </svg>
                                    Sair
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Botão do Menu Mobile -->
                    <div class="md:hidden mobile-menu-container">
                        <button 
                            @click="toggleMobileMenu"
                            class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out"
                        >
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path
                                    :class="{'hidden': isMobileMenuOpen, 'inline-flex': !isMobileMenuOpen }"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h16"
                                />
                                <path
                                    :class="{'hidden': !isMobileMenuOpen, 'inline-flex': isMobileMenuOpen }"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menu Mobile -->
        <div v-show="isMobileMenuOpen" class="md:hidden mobile-menu-container">
            <div class="pt-2 pb-3 space-y-1 bg-white border-t border-gray-200">
                <!-- Links de Navegação Mobile -->
                <div v-if="props.user" class="px-2 space-y-1">
                    <Link :href="route('dashboard')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50">
                        Dashboard
                    </Link>
                    <Link :href="route('categories.index')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50">
                        Categorias
                    </Link>
                    <Link :href="route('transactions.index')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50">
                        Transações
                    </Link>
                    <Link href="#" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50">
                        Metas
                    </Link>
                </div>

                <!-- Links de Autenticação Mobile (Usuários não logados) -->
                <div v-if="!props.user && props.canLogin" class="px-2 space-y-1">
                    <Link :href="route('login')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50">
                        Entrar
                    </Link>
                    <Link v-if="props.canRegister" :href="route('register')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium bg-gradient-to-r from-primary-500 to-secondary-500 text-white">
                        Cadastrar
                    </Link>
                </div>

                <!-- Informações do Usuário Mobile -->
                <div v-if="props.user" class="pt-4 pb-1 border-t border-gray-200">
                    <div class="flex items-center px-4">
                        <div class="w-10 h-10 bg-gradient-to-r from-primary-500 to-secondary-500 rounded-full flex items-center justify-center mr-3">
                            <span class="text-white font-medium">
                                {{ props.user.name ? props.user.name.charAt(0).toUpperCase() : 'U' }}
                            </span>
                        </div>
                        <div>
                            <div class="font-medium text-base text-gray-800">{{ props.user.name }}</div>
                            <div class="font-medium text-sm text-gray-500">{{ props.user.email }}</div>
                        </div>
                    </div>

                    <!-- Seletor de Temas Mobile -->
                    <div class="px-4 py-4 border-t border-gray-200">
                        <ThemeSelector />
                    </div>

                    <!-- Links da Conta Mobile -->
                    <div class="mt-3 space-y-1">
                        <Link :href="route('profile.show')" @click="closeAllMenus" class="block px-4 py-2 text-base font-medium text-gray-500 hover:text-gray-800 hover:bg-gray-100">
                            Perfil
                        </Link>

                        <Link :href="route('partner.index')" @click="closeAllMenus" class="block px-4 py-2 text-base font-medium text-gray-500 hover:text-gray-800 hover:bg-gray-100">
                            Parceiro
                        </Link>

                        <Link v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')" @click="closeAllMenus" class="block px-4 py-2 text-base font-medium text-gray-500 hover:text-gray-800 hover:bg-gray-100">
                            API Tokens
                        </Link>

                        <!-- Logout Mobile -->
                        <form method="POST" @submit.prevent="logout">
                            <button type="submit" class="block w-full text-left px-4 py-2 text-base font-medium text-gray-500 hover:text-gray-800 hover:bg-gray-100">
                                Sair
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</template>

<style scoped>
/* Estilos específicos para garantir funcionamento */
.user-menu-container {
    position: relative;
}

.mobile-menu-container {
    position: relative;
}

/* Garantir que os dropdowns apareçam acima de outros elementos */
.z-50 {
    z-index: 50;
}

/* Transições suaves */
.transition {
    transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 150ms;
}
</style>