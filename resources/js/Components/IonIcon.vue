<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: {
        type: String,
        required: true,
    },
    size: {
        type: String,
        default: 'default', // small, default, large
    },
});

const sizeClasses = computed(() => {
    const sizes = {
        small: 'w-4 h-4',
        default: 'w-5 h-5',
        large: 'w-6 h-6',
    };
    return sizes[props.size] || sizes.default;
});
</script>

<template>
    <ion-icon :name="name" :class="[sizeClasses, 'inline-block']"></ion-icon>
</template>
