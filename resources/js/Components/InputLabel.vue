<script setup>
defineProps({
    value: String,
});
</script>

<template>
    <label class="block text-[13px] leading-[18px] font-semibold text-surface">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>
