<script setup>
import { Link, router } from '@inertiajs/vue3';
import ThemeSelector from '@/Components/ThemeSelector.vue';
import SyncFinanceLogo from '@/Components/SyncFinanceLogo.vue';
import NotificationDropdown from '@/Components/NotificationDropdown.vue';
import { ref, onMounted, onUnmounted, computed } from 'vue';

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
    /** Nas telas internas a barra do celular já tem Início, Transações, Metas e Categorias */
    hasBottomBar: {
        type: Boolean,
        default: false,
    },
    unreadNotificationsCount: {
        type: Number,
        default: 0,
    },
});

const unreadCount = computed(() => props.unreadNotificationsCount ?? 0);


const logout = () => {
    router.post(route('logout'));
};

// Estados dos menus
const isUserMenuOpen = ref(false);
const isMobileMenuOpen = ref(false);
const isNotificationDropdownOpen = ref(false);

// Função para fechar menus ao clicar fora
const handleClickOutside = (event) => {
    if (!event.target.closest('.user-menu-container')) {
        isUserMenuOpen.value = false;
    }
    if (!event.target.closest('.mobile-menu-container')) {
        isMobileMenuOpen.value = false;
    }
    if (!event.target.closest('.notification-bell-container')) {
        isNotificationDropdownOpen.value = false;
    }
};

// Função para alternar menu do usuário
const toggleUserMenu = () => {
    isUserMenuOpen.value = !isUserMenuOpen.value;
    isMobileMenuOpen.value = false;
    isNotificationDropdownOpen.value = false;
};

const toggleNotificationDropdown = () => {
    isNotificationDropdownOpen.value = !isNotificationDropdownOpen.value;
    isUserMenuOpen.value = false;
    isMobileMenuOpen.value = false;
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
    isNotificationDropdownOpen.value = false;
};

const onNotificationMarkRead = () => {
    router.reload({ only: ['unreadNotificationsCount'] });
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

</script>

<template>
    <nav class="bg-surface border-b border-theme shadow-sm">
        <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo e Título -->
                <div class="flex items-center">
                    <Link :href="props.user ? route('dashboard') : route('welcome')" class="flex items-center rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary">
                        <SyncFinanceLogo size="small" />
                    </Link>
                </div>

                <!-- Links de Navegação (Desktop) -->
                <div v-if="props.user" class="hidden md:flex items-center space-x-1 lg:space-x-4 xl:space-x-8">
                    <Link :href="route('dashboard')" class="focus-ring text-surface hover:text-primary px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Início
                    </Link>
                    <Link :href="route('categories.index')" class="focus-ring text-surface hover:text-primary px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Categorias
                    </Link>
                    <Link :href="route('transactions.index')" class="focus-ring text-surface hover:text-primary px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Transações
                    </Link>
                    <Link :href="route('goals.index')" class="focus-ring text-surface hover:text-primary px-3 py-2 rounded-md text-sm font-medium transition-colors">
                        Metas
                    </Link>
                    <!-- Sino de Notificações -->
                    <div class="relative notification-bell-container">
                        <button
                            type="button"
                            class="focus-ring relative p-2 text-surface hover:bg-[var(--gray-100)] rounded-md transition"
                            aria-label="Notificações"
                            @click="toggleNotificationDropdown"
                        >
                            <ion-icon name="notifications-outline" class="w-6 h-6"></ion-icon>
                            <span
                                v-if="unreadCount > 0"
                                class="absolute top-0 right-0 flex items-center justify-center min-w-[18px] h-[18px] px-1 text-xs font-semibold text-[var(--surface)] bg-error rounded-full"
                            >
                                {{ unreadCount > 99 ? '99+' : unreadCount }}
                            </span>
                        </button>
                        <NotificationDropdown
                            :unread-count="unreadCount"
                            :is-open="isNotificationDropdownOpen"
                            @close="isNotificationDropdownOpen = false"
                            @mark-read="onNotificationMarkRead"
                        />
                    </div>
                </div>

                <!-- Lado Direito -->
                <div class="flex items-center">
                    <!-- Links de Autenticação (Desktop - Usuários não logados) -->
                    <div v-if="!props.user && props.canLogin" class="hidden md:flex items-center space-x-4">
                        <Link :href="route('login')" class="focus-ring text-surface hover:text-primary px-3 py-2 rounded-md text-sm font-medium transition-colors">
                            Entrar
                        </Link>
                        <Link v-if="props.canRegister" :href="route('register')" class="btn-primary">
                            Cadastrar
                        </Link>
                    </div>

                    <!-- Menu do Usuário (Desktop) -->
                    <div v-if="props.user" class="hidden md:block relative user-menu-container">
                        <button
                            type="button"
                            :aria-label="`Menu da conta de ${props.user.name || 'Usuário'}`"
                            :aria-expanded="isUserMenuOpen"
                            @click="toggleUserMenu"
                            class="focus-ring flex items-center text-sm border-2 border-transparent rounded-full transition"
                        >
                            <div class="flex items-center space-x-3 px-3 py-2">
                                <div class="w-8 h-8 bg-primary rounded-full flex items-center justify-center">
                                    <span class="text-[var(--surface)] text-sm font-semibold">
                                        {{ props.user.name ? props.user.name.charAt(0).toUpperCase() : 'U' }}
                                    </span>
                                </div>
                                <div class="hidden lg:block text-left max-w-[12rem]">
                                    <p class="text-sm font-medium text-surface truncate">Olá, {{ props.user.name || 'Usuário' }}</p>
                                    <p class="text-xs text-secondary truncate">{{ props.user.email }}</p>
                                </div>
                                <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </button>

                            <!-- Dropdown do Usuário -->
                            <div 
                                v-show="isUserMenuOpen"
                                class="absolute right-0 mt-2 w-80 bg-surface rounded-md shadow-lg py-1 z-[99999] border border-theme"
                            >
                            <!-- Informações do Usuário -->
                            <div class="px-4 py-3 border-b border-theme">
                                <p class="text-sm font-medium text-surface">{{ props.user.name }}</p>
                                <p class="text-sm text-secondary">{{ props.user.email }}</p>
                            </div>

                            <!-- Seletor de Temas -->
                            <div class="px-4 py-4 border-b border-theme">
                                <ThemeSelector />
                            </div>

                            <!-- Links da Conta -->
                            <div class="block px-4 py-2 text-xs text-secondary uppercase tracking-wider">
                                Conta
                            </div>

                            <Link :href="route('profile.show')" class="flex items-center px-4 py-2 text-sm text-surface hover:bg-[var(--gray-100)]">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                Perfil
                            </Link>

                            <Link :href="route('partner.index')" class="flex items-center px-4 py-2 text-sm text-surface hover:bg-[var(--gray-100)]">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                </svg>
                                Parceiro
                            </Link>

                            <Link v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')" class="flex items-center px-4 py-2 text-sm text-surface hover:bg-[var(--gray-100)]">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1721 9z"></path>
                                </svg>
                                API Tokens
                            </Link>

                            <div class="border-t border-theme" />

                            <!-- Logout -->
                            <form @submit.prevent="logout">
                                <button type="submit" class="flex items-center w-full px-4 py-2 text-sm text-surface hover:bg-[var(--gray-100)]">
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
                            type="button"
                            aria-label="Menu"
                            :aria-expanded="isMobileMenuOpen"
                            @click="toggleMobileMenu"
                            class="focus-ring min-w-[44px] min-h-[44px] inline-flex items-center justify-center p-2 rounded-md text-secondary hover:bg-[var(--gray-100)] transition duration-150 ease-in-out"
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
            <div class="pt-2 pb-3 space-y-1 bg-surface border-t border-theme">
                <!-- Links de Navegação Mobile -->
                <div v-if="props.user" class="px-2 space-y-1">
                    <template v-if="!props.hasBottomBar">
                        <Link :href="route('dashboard')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                            Início
                        </Link>
                        <Link :href="route('categories.index')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                            Categorias
                        </Link>
                        <Link :href="route('transactions.index')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                            Transações
                        </Link>
                        <Link :href="route('goals.index')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                            Metas
                        </Link>
                    </template>
                    <Link :href="route('notifications.index')" @click="closeAllMenus" class="flex items-center justify-between px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                        Notificações
                        <span v-if="unreadCount > 0" class="bg-error text-[var(--surface)] text-xs font-semibold rounded-full min-w-[20px] h-5 px-1.5 flex items-center justify-center">{{ unreadCount > 99 ? '99+' : unreadCount }}</span>
                    </Link>
                </div>

                <!-- Links de Autenticação Mobile (Usuários não logados) -->
                <div v-if="!props.user && props.canLogin" class="px-2 space-y-1">
                    <Link :href="route('login')" @click="closeAllMenus" class="block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                        Entrar
                    </Link>
                    <Link v-if="props.canRegister" :href="route('register')" @click="closeAllMenus" class="btn-primary w-full">
                        Cadastrar
                    </Link>
                </div>

                <!-- Informações do Usuário Mobile -->
                <div v-if="props.user" class="pt-4 pb-1 border-t border-theme">
                    <div class="flex items-center px-4">
                        <div class="w-10 h-10 bg-primary rounded-full flex items-center justify-center mr-3">
                            <span class="text-[var(--surface)] font-semibold">
                                {{ props.user.name ? props.user.name.charAt(0).toUpperCase() : 'U' }}
                            </span>
                        </div>
                        <div>
                            <div class="font-medium text-base text-surface">{{ props.user.name }}</div>
                            <div class="font-medium text-sm text-secondary">{{ props.user.email }}</div>
                        </div>
                    </div>

                    <!-- Seletor de Temas Mobile -->
                    <div class="px-4 py-4 border-t border-theme">
                        <ThemeSelector />
                    </div>

                    <!-- Links da Conta Mobile -->
                    <div class="mt-3 space-y-1">
                        <Link :href="route('profile.show')" @click="closeAllMenus" class="block px-4 py-2 text-base font-medium text-secondary hover:text-primary hover:bg-[var(--gray-100)]">
                            Perfil
                        </Link>

                        <Link :href="route('partner.index')" @click="closeAllMenus" class="block px-4 py-2 text-base font-medium text-secondary hover:text-primary hover:bg-[var(--gray-100)]">
                            Parceiro
                        </Link>

                        <Link v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')" @click="closeAllMenus" class="block px-4 py-2 text-base font-medium text-secondary hover:text-primary hover:bg-[var(--gray-100)]">
                            API Tokens
                        </Link>

                        <!-- Logout Mobile -->
                        <form method="POST" @submit.prevent="logout">
                            <button type="submit" class="block w-full text-left px-4 py-2 text-base font-medium text-secondary hover:text-primary hover:bg-[var(--gray-100)]">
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