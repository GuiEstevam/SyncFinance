<script>
// Pilha dos modais abertos: o último é o de cima. A rolagem só volta quando ela esvazia.
const openStack = [];

// Origem de cada dialog ({ el, parent }), para devolver o foco no fechamento
const openers = new WeakMap();

/** Id que o título do modal deve usar (quem está dentro do modal usa inject) */
export const MODAL_TITLE_ID = Symbol('modalTitleId');
</script>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, onUnmounted, provide, ref, useId, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);
const dialog = ref();
const showSlot = ref(props.show);

const titleId = useId();
provide(MODAL_TITLE_ID, titleId);

const instance = Symbol();
let opener = null;

const setStacked = (stacked) => {
    const index = openStack.indexOf(instance);
    if (stacked && index === -1) openStack.push(instance);
    if (!stacked && index !== -1) openStack.splice(index, 1);
    document.body.style.overflow = openStack.length > 0 ? 'hidden' : '';
};

// Guarda o botão junto do modal onde ele está: quando esse modal fecha, o conteúdo sai do DOM
const rememberOpener = () => {
    const active = document.activeElement;
    if (active && dialog.value?.contains(active)) return;

    if (active && active !== document.body) {
        opener = { el: active, parent: active.closest('dialog') };
        return;
    }

    // Foco no body durante a troca de um modal por outro: herda a origem do que ainda está aberto
    const other = [...document.querySelectorAll('dialog[open]')].filter((item) => item !== dialog.value).pop();
    opener = (other && openers.get(other)) || null;
};

// Se o botão sumiu ou está num modal já fechado (ver -> editar), sobe até o botão original
const restoreFocus = () => {
    const seen = new Set();
    let entry = opener;

    while (entry && !seen.has(entry)) {
        seen.add(entry);
        const { el, parent } = entry;

        if (el.isConnected && (!parent || parent.open)) {
            el.focus();
            return;
        }

        entry = parent && openers.get(parent);
    }
};

const openDialog = () => {
    // O modal pode ter sido fechado ou desmontado durante a espera
    if (!props.show || !dialog.value) return;
    if (!dialog.value.open) {
        // Trocado por v-if: o anterior só devolve o foco depois de este ser criado
        if (!opener) rememberOpener();
        openers.set(dialog.value, opener);
        dialog.value.showModal();
    }
    window.toastManager.enterDialog(dialog.value);
};

watch(() => props.show, async (newValue) => {
    if (newValue) {
        rememberOpener();
        setStacked(true);
        showSlot.value = true;
        // Aguardar o DOM e o ref do dialog
        await nextTick();
        setTimeout(openDialog, 10);
    } else {
        setStacked(false);
        setTimeout(() => {
            // Reaberto durante a animação de saída
            if (props.show) return;
            if (dialog.value) {
                window.toastManager.leaveDialog(dialog.value);
                dialog.value.close();
                restoreFocus();
            }
            showSlot.value = false;
        }, 200);
    }
}, { immediate: true });

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

// Só o modal de cima responde ao Escape. Menus internos que já trataram a tecla ficam de fora.
const closeOnEscape = (e) => {
    if (e.key !== 'Escape' || e.defaultPrevented) return;
    if (openStack[openStack.length - 1] !== instance) return;

    e.preventDefault();
    close();
};

onMounted(() => {
    document.addEventListener('keydown', closeOnEscape);
});

// Antes de o dialog sair do DOM, para não levar os avisos junto
onBeforeUnmount(() => {
    if (dialog.value) window.toastManager.leaveDialog(dialog.value);
});

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);
    setStacked(false);
    // Fechado por v-if, sem passar por show = false
    if (props.show) restoreFocus();
});

const maxWidthClass = computed(() => {
    return {
        'sm': 'sm:max-w-sm',
        'md': 'sm:max-w-md',
        'lg': 'sm:max-w-lg',
        'xl': 'sm:max-w-xl',
        '2xl': 'sm:max-w-2xl',
        '3xl': 'sm:max-w-3xl',
        '4xl': 'sm:max-w-4xl',
        '5xl': 'sm:max-w-5xl',
        '6xl': 'sm:max-w-6xl',
        '7xl': 'sm:max-w-7xl',
        'full': 'max-w-[95vw]',
        'wide': 'max-w-[85vw]',
    }[props.maxWidth];
});
</script>

<template>
    <dialog class="z-50 m-0 min-h-full min-w-full overflow-y-auto bg-transparent backdrop:bg-transparent" ref="dialog" :aria-labelledby="titleId" @cancel.self.prevent="close">
        <div class="fixed inset-0 overflow-y-auto py-6 px-4 sm:px-6 z-50" scroll-region>
            <transition
                enter-active-class="ease-out duration-300"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="ease-in duration-200"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div v-show="show" class="fixed inset-0 transform transition-all" @click="close">
                    <div class="absolute inset-0 modal-backdrop-overlay" />
                </div>
            </transition>

            <transition
                enter-active-class="ease-out duration-300"
                enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                leave-active-class="ease-in duration-200"
                leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            >
                <div v-show="show" class="mb-6 bg-surface rounded-2xl overflow-hidden shadow-[var(--shadow-modal)] transform transition-all mx-auto border border-theme" :class="maxWidthClass" :style="{ width: props.maxWidth === 'wide' || props.maxWidth === 'full' ? '100%' : 'fit-content', maxWidth: '100%' }">
                    <slot v-if="showSlot" :title-id="titleId" />
                </div>
            </transition>
        </div>
    </dialog>
</template>
