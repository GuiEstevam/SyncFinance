<script setup>
/** Linha com chave de liga e desliga: a linha inteira é a área de toque. */
defineProps({
    modelValue: Boolean,
    id: {
        type: String,
        required: true,
    },
    label: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <label :for="id" class="flex min-h-[56px] cursor-pointer items-center justify-between gap-4 py-3">
        <span class="min-w-0">
            <span :id="`${id}-label`" class="block text-sm font-semibold text-surface">{{ label }}</span>
            <span v-if="description" :id="`${id}-description`" class="block text-sm text-secondary">{{ description }}</span>
        </span>
        <input
            :id="id"
            type="checkbox"
            role="switch"
            class="switch-theme"
            :checked="modelValue"
            :aria-labelledby="`${id}-label`"
            :aria-describedby="description ? `${id}-description` : undefined"
            @change="$emit('update:modelValue', $event.target.checked)"
        />
    </label>
</template>
