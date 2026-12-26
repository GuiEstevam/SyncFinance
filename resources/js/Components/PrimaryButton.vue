<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
});
</script>

<template>
    <button :type="type" class="btn-primary" :disabled="$attrs.disabled">
        <slot />
    </button>
</template>
