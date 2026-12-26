<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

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

watch(() => props.show, async (newValue) => {
    if (newValue) {
        document.body.style.overflow = 'hidden';
        showSlot.value = true;
        // Aguardar próximo tick para garantir que o DOM foi atualizado
        await nextTick();
        // Aguardar mais um pouco para garantir que o ref está definido
        setTimeout(() => {
            if (dialog.value) {
                try {
                    dialog.value.showModal();
                } catch (error) {
                    console.error('Erro ao abrir modal:', error);
                }
            }
        }, 10);
    } else {
        document.body.style.overflow = null;
        setTimeout(() => {
            if (dialog.value) {
                dialog.value.close();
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

const closeOnEscape = (e) => {
    if (e.key === 'Escape') {
        e.preventDefault();

        if (props.show) {
            close();
        }
    }
};

onMounted(() => {
    document.addEventListener('keydown', closeOnEscape);
    // Se o modal já deve estar aberto ao montar
    if (props.show && dialog.value) {
        nextTick(() => {
            setTimeout(() => {
                if (dialog.value) {
                    dialog.value.showModal();
                }
            }, 10);
        });
    }
});

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);
    document.body.style.overflow = null;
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
    <dialog class="z-50 m-0 min-h-full min-w-full overflow-y-auto bg-transparent backdrop:bg-transparent" ref="dialog">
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
                <div v-show="show" class="mb-6 bg-surface rounded-lg overflow-hidden shadow-xl transform transition-all mx-auto border border-theme" :class="maxWidthClass" :style="{ width: props.maxWidth === 'wide' || props.maxWidth === 'full' ? '100%' : 'fit-content', maxWidth: '100%' }">
                    <slot v-if="showSlot"/>
                </div>
            </transition>
        </div>
    </dialog>
</template>
