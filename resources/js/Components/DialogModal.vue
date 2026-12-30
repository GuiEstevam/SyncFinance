<script setup>
import Modal from './Modal.vue';

const emit = defineEmits(['close']);

defineProps({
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
        <div class="px-6 py-4 bg-surface">
            <h2 :id="titleId" class="text-lg font-semibold text-surface">
                <slot name="title" />
            </h2>

            <div class="mt-4 text-sm text-secondary">
                <slot name="content" />
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-y-2 px-6 py-4 bg-[var(--gray-50)] border-t border-theme text-end">
            <slot name="footer" />
        </div>
    </Modal>
</template>
