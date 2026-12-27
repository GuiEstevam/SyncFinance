<script setup>
import { computed } from 'vue';
import Modal from './Modal.vue';

const emit = defineEmits(['close']);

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
    /** Tom da ação: 'danger' (excluir, recusar), 'success' (aprovar) ou 'info' (pedir revisão) */
    tone: {
        type: String,
        default: 'danger',
        validator: (value) => ['danger', 'success', 'info'].includes(value),
    },
});

const toneStyle = computed(() => ({
    danger: { icon: 'warning-outline', color: 'var(--error)' },
    success: { icon: 'checkmark-circle-outline', color: 'var(--success)' },
    info: { icon: 'help-circle-outline', color: 'var(--info)' },
}[props.tone]));

const close = () => {
    emit('close');
};
</script>

<template>
    <Modal
        :show="show"
        :max-width="maxWidth"
        :closeable="closeable"
        @close="close"
        v-slot="{ titleId }"
    >
        <div class="bg-surface px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
            <div class="sm:flex sm:items-start">
                <!-- Só o fundo é translúcido: com opacity no círculo, o ícone sumia -->
                <div
                    class="mx-auto shrink-0 flex items-center justify-center size-12 rounded-full sm:mx-0 sm:size-10"
                    :style="{ color: toneStyle.color, background: `color-mix(in srgb, ${toneStyle.color} 15%, transparent)` }"
                    aria-hidden="true"
                >
                    <ion-icon :name="toneStyle.icon" class="w-6 h-6"></ion-icon>
                </div>

                <div class="mt-3 text-center sm:mt-0 sm:ms-4 sm:text-start">
                    <h2 :id="titleId" class="text-lg font-semibold text-surface">
                        <slot name="title" />
                    </h2>

                    <div class="mt-4 text-sm text-secondary">
                        <slot name="content" />
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-y-2 px-6 py-4 bg-[var(--gray-50)] border-t border-theme text-end">
            <slot name="footer" />
        </div>
    </Modal>
</template>
