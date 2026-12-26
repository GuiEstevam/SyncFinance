<script setup>
import { computed } from 'vue';

const props = defineProps({
    size: {
        type: String,
        default: 'medium',
        validator: (value) => ['small', 'medium', 'large'].includes(value)
    },
    // 'auto' segue o tema claro/escuro; 'light' e 'dark' são para fundos que não mudam com o tema
    background: {
        type: String,
        default: 'auto',
        validator: (value) => ['auto', 'light', 'dark'].includes(value)
    }
});

const sizeClass = computed(() => ({ small: 'h-8', medium: 'h-10', large: 'h-12' })[props.size]);
</script>

<template>
    <span class="inline-flex shrink-0">
        <img
            v-if="background !== 'dark'"
            src="/images/logo/logo-fundo-claro.svg"
            alt="SyncFinance"
            width="304"
            height="60"
            :class="[sizeClass, 'w-auto', { 'dark:hidden': background === 'auto' }]"
        />
        <img
            v-if="background !== 'light'"
            src="/images/logo/logo-fundo-escuro.svg"
            alt="SyncFinance"
            width="304"
            height="60"
            :class="[sizeClass, 'w-auto', { 'hidden dark:block': background === 'auto' }]"
        />
    </span>
</template>
