<template>
    <div ref="root" class="dock-wrap">
        <div v-if="isOpen" id="dock-menu" class="dock-menu" role="group" aria-label="Criar">
            <template v-for="shortcut in shortcuts" :key="shortcut.type">
                <button
                    v-if="onCreate && !shortcut.href"
                    type="button"
                    class="quick-action-pill focus-ring"
                    :class="`quick-action-pill-${shortcut.type}`"
                    @click="create(shortcut.type)"
                >
                    <ion-icon :name="shortcut.icon" class="w-5 h-5" aria-hidden="true"></ion-icon>
                    {{ shortcut.label }}
                </button>
                <Link
                    v-else
                    :href="shortcut.href || route('transactions.index', { create: shortcut.type })"
                    class="quick-action-pill focus-ring"
                    :class="`quick-action-pill-${shortcut.type}`"
                >
                    <ion-icon :name="shortcut.icon" class="w-5 h-5" aria-hidden="true"></ion-icon>
                    {{ shortcut.label }}
                </Link>
            </template>
        </div>

        <nav class="dock" aria-label="Navegação principal">
            <Link
                v-for="item in items.slice(0, 2)"
                :key="item.route"
                :href="route(item.route)"
                :aria-current="route().current(item.match) ? 'page' : undefined"
            >
                <ion-icon :name="item.icon" aria-hidden="true"></ion-icon>
                {{ item.label }}
            </Link>
            <button
                type="button"
                class="dock-add"
                aria-label="Criar"
                aria-controls="dock-menu"
                :aria-expanded="isOpen"
                @click="isOpen = !isOpen"
            >
                <ion-icon :name="isOpen ? 'close-outline' : 'add-outline'" class="w-6 h-6" aria-hidden="true"></ion-icon>
            </button>
            <Link
                v-for="item in items.slice(2)"
                :key="item.route"
                :href="route(item.route)"
                :aria-current="route().current(item.match) ? 'page' : undefined"
            >
                <ion-icon :name="item.icon" aria-hidden="true"></ion-icon>
                {{ item.label }}
            </Link>
        </nav>
    </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    /** Abre o modal da própria tela; sem ele, o atalho leva a Transações já com o modal aberto. */
    onCreate: {
        type: Function,
        default: null,
    },
});

const items = [
    { label: 'Início', route: 'dashboard', match: 'dashboard', icon: 'home-outline' },
    { label: 'Transações', route: 'transactions.index', match: 'transactions.*', icon: 'list-outline' },
    { label: 'Metas', route: 'goals.index', match: 'goals.*', icon: 'flag-outline' },
    { label: 'Categorias', route: 'categories.index', match: 'categories.*', icon: 'pricetag-outline' },
];

const shortcuts = [
    { type: 'income', label: 'Nova receita', icon: 'arrow-down-outline' },
    { type: 'expense', label: 'Nova despesa', icon: 'arrow-up-outline' },
    { type: 'info', label: 'Nova meta', icon: 'flag-outline', href: route('goals.index', { create: 1 }) },
];

const root = ref(null);
const isOpen = ref(false);

const create = (type) => {
    isOpen.value = false;
    props.onCreate(type);
};

const closeOnOutsideClick = (event) => {
    if (!root.value?.contains(event.target)) {
        isOpen.value = false;
    }
};

const closeOnEscape = (event) => {
    if (event.key === 'Escape') {
        isOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', closeOnOutsideClick);
    document.addEventListener('keydown', closeOnEscape);
});

onUnmounted(() => {
    document.removeEventListener('click', closeOnOutsideClick);
    document.removeEventListener('keydown', closeOnEscape);
});
</script>
