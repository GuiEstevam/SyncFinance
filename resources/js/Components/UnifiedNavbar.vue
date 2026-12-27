<script setup>
import { Link, router } from '@inertiajs/vue3';
import ThemeSelector from '@/Components/ThemeSelector.vue';
import SyncFinanceLogo from '@/Components/SyncFinanceLogo.vue';
import NotificationDropdown from '@/Components/NotificationDropdown.vue';
import { ref, onMounted, onUnmounted, computed, useId } from 'vue';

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


const loggingOut = ref(false);

const logout = () => {
    router.post(route('logout'), {}, {
        onStart: () => { loggingOut.value = true; },
        onFinish: () => { loggingOut.value = false; },
    });
};

const uid = useId();
const userMenuButton = ref();
const mobileMenuButton = ref();
const notificationButton = ref();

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

// Escape fecha o menu aberto e devolve o foco ao botão dele
const closeOnEscape = (event) => {
    if (event.key !== 'Escape' || event.defaultPrevented) return;

    const openMenu = [
        [isUserMenuOpen, userMenuButton],
        [isNotificationDropdownOpen, notificationButton],
        [isMobileMenuOpen, mobileMenuButton],
    ].find(([isOpen]) => isOpen.value);

    if (!openMenu) return;
    const [isOpen, button] = openMenu;

    event.preventDefault();
    isOpen.value = false;
    button.value?.focus();
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
    document.addEventListener('keydown', closeOnEscape);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
    document.removeEventListener('keydown', closeOnEscape);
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
                            ref="notificationButton"
                            :aria-label="unreadCount > 0 ? `Notificações: ${unreadCount} não lidas` : 'Notificações'"
                            :aria-expanded="isNotificationDropdownOpen"
                            :aria-controls="`${uid}-notifications`"
                            @click="toggleNotificationDropdown"
                        >
                            <ion-icon name="notifications-outline" class="w-6 h-6" aria-hidden="true"></ion-icon>
                            <span
                                v-if="unreadCount > 0"
                                class="absolute top-0 right-0 flex items-center justify-center min-w-[18px] h-[18px] px-1 text-xs font-semibold text-[var(--surface)] bg-error rounded-full"
                            >
                                {{ unreadCount > 99 ? '99+' : unreadCount }}
                            </span>
                        </button>
                        <NotificationDropdown
                            :id="`${uid}-notifications`"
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
                            ref="userMenuButton"
                            type="button"
                            :aria-controls="`${uid}-user-menu`"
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
                                <ion-icon name="chevron-down-outline" class="w-4 h-4 text-secondary" aria-hidden="true"></ion-icon>
                            </div>
                        </button>

                            <!-- Dropdown do Usuário -->
                            <div 
                                :id="`${uid}-user-menu`"
                                v-show="isUserMenuOpen"
                                class="absolute right-0 mt-2 w-80 max-h-[calc(100vh-5rem)] overflow-y-auto bg-surface rounded-xl shadow-[var(--shadow-float)] py-1 z-[99999] border border-theme"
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

                            <Link :href="route('profile.show')" class="focus-ring focus-visible:!-outline-offset-2 flex items-center px-4 py-2 text-sm text-surface hover:bg-[var(--gray-100)]">
                                <ion-icon name="person-outline" class="w-4 h-4 mr-2" aria-hidden="true"></ion-icon>
                                Perfil
                            </Link>

                            <Link :href="route('partner.index')" class="focus-ring focus-visible:!-outline-offset-2 flex items-center px-4 py-2 text-sm text-surface hover:bg-[var(--gray-100)]">
                                <ion-icon name="heart-outline" class="w-4 h-4 mr-2" aria-hidden="true"></ion-icon>
                                Parceiro
                            </Link>

                            <Link v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')" class="focus-ring focus-visible:!-outline-offset-2 flex items-center px-4 py-2 text-sm text-surface hover:bg-[var(--gray-100)]">
                                <ion-icon name="key-outline" class="w-4 h-4 mr-2" aria-hidden="true"></ion-icon>
                                API Tokens
                            </Link>

                            <div class="border-t border-theme" />

                            <!-- Logout -->
                            <form @submit.prevent="logout">
                                <button type="submit" :disabled="loggingOut" class="focus-ring focus-visible:!-outline-offset-2 disabled:opacity-50 flex items-center w-full px-4 py-2 text-sm text-surface hover:bg-[var(--gray-100)]">
                                    <ion-icon name="log-out-outline" class="w-4 h-4 mr-2" aria-hidden="true"></ion-icon>
                                    Sair
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Botão do Menu Mobile -->
                    <div class="md:hidden mobile-menu-container">
                        <button
                            ref="mobileMenuButton"
                            type="button"
                            :aria-controls="`${uid}-mobile-menu`"
                            aria-label="Menu"
                            :aria-expanded="isMobileMenuOpen"
                            @click="toggleMobileMenu"
                            class="focus-ring min-w-[44px] min-h-[44px] inline-flex items-center justify-center p-2 rounded-md text-secondary hover:bg-[var(--gray-100)] transition duration-150 ease-in-out"
                        >
                            <ion-icon :name="isMobileMenuOpen ? 'close-outline' : 'menu-outline'" class="w-6 h-6" aria-hidden="true"></ion-icon>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menu Mobile -->
        <div v-show="isMobileMenuOpen" :id="`${uid}-mobile-menu`" class="md:hidden mobile-menu-container">
            <div class="pt-2 pb-3 space-y-1 bg-surface border-t border-theme">
                <!-- Links de Navegação Mobile -->
                <div v-if="props.user" class="px-2 space-y-1">
                    <template v-if="!props.hasBottomBar">
                        <Link :href="route('dashboard')" @click="closeAllMenus" class="focus-ring block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                            Início
                        </Link>
                        <Link :href="route('categories.index')" @click="closeAllMenus" class="focus-ring block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                            Categorias
                        </Link>
                        <Link :href="route('transactions.index')" @click="closeAllMenus" class="focus-ring block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                            Transações
                        </Link>
                        <Link :href="route('goals.index')" @click="closeAllMenus" class="focus-ring block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                            Metas
                        </Link>
                    </template>
                    <Link :href="route('notifications.index')" @click="closeAllMenus" class="focus-ring flex items-center justify-between px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
                        Notificações
                        <span v-if="unreadCount > 0" class="bg-error text-[var(--surface)] text-xs font-semibold rounded-full min-w-[20px] h-5 px-1.5 flex items-center justify-center">{{ unreadCount > 99 ? '99+' : unreadCount }}</span>
                    </Link>
                </div>

                <!-- Links de Autenticação Mobile (Usuários não logados) -->
                <div v-if="!props.user && props.canLogin" class="px-2 space-y-1">
                    <Link :href="route('login')" @click="closeAllMenus" class="focus-ring block px-3 py-2 rounded-md text-base font-medium text-surface hover:text-primary hover:bg-[var(--gray-50)]">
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
                        <Link :href="route('profile.show')" @click="closeAllMenus" class="focus-ring block px-4 py-2 text-base font-medium text-secondary hover:text-primary hover:bg-[var(--gray-100)]">
                            Perfil
                        </Link>

                        <Link :href="route('partner.index')" @click="closeAllMenus" class="focus-ring block px-4 py-2 text-base font-medium text-secondary hover:text-primary hover:bg-[var(--gray-100)]">
                            Parceiro
                        </Link>

                        <Link v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')" @click="closeAllMenus" class="focus-ring block px-4 py-2 text-base font-medium text-secondary hover:text-primary hover:bg-[var(--gray-100)]">
                            API Tokens
                        </Link>

                        <!-- Logout Mobile -->
                        <form method="POST" @submit.prevent="logout">
                            <button type="submit" :disabled="loggingOut" class="focus-ring disabled:opacity-50 block w-full text-left px-4 py-2 text-base font-medium text-secondary hover:text-primary hover:bg-[var(--gray-100)]">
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

/* Transições suaves */
.transition {
    transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 150ms;
}
</style>