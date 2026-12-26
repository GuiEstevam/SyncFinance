<script setup>
import { computed } from 'vue';

const props = defineProps({
    size: {
        type: String,
        default: 'default',
        validator: (value) => ['small', 'default', 'large', 'xlarge'].includes(value)
    },
    // 'auto' segue o tema claro/escuro; 'light' e 'dark' são para fundos que não mudam com o tema
    background: {
        type: String,
        default: 'auto',
        validator: (value) => ['auto', 'light', 'dark'].includes(value)
    }
});

const sizeClass = computed(() => ({
    small: 'h-8 w-8',
    default: 'h-10 w-10',
    large: 'h-16 w-16',
    xlarge: 'h-24 w-24'
})[props.size]);
</script>

<template>
    <span class="inline-flex shrink-0" :class="sizeClass">
        <img
            v-if="background !== 'dark'"
            src="/images/logo/simbolo-ameixa.svg"
            alt="SyncFinance"
            class="h-full w-full object-contain"
            :class="{ 'dark:hidden': background === 'auto' }"
        />
        <img
            v-if="background !== 'light'"
            src="/images/logo/simbolo-clara.svg"
            alt="SyncFinance"
            class="h-full w-full object-contain"
            :class="{ 'hidden dark:block': background === 'auto' }"
        />
    </span>
</template>
