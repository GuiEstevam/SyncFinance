<template>
    <div
        class="flex items-center justify-center flex-shrink-0 category-icon-container"
        :class="containerClass"
        :style="{ '--cat': color || null }"
        aria-hidden="true"
    >
        <ion-icon :name="outlineIconName(icon) || 'pricetag-outline'" class="category-icon-ion" :class="iconClass"></ion-icon>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { outlineIconName } from '@/utils/iconHelper'

const props = defineProps({
    /** Ícone da categoria: "ion-cash-outline"; vazio ou inválido usa o padrão */
    icon: {
        type: String,
        default: null,
    },
    /** Cor da categoria, escolhida pelo app; sem ela, o ícone fica neutro */
    color: {
        type: String,
        default: null,
    },
    /** Tamanho: 'sm' (dashboard), 'md' (lista transações), 'lg' (editar), 'xl' (detalhe) */
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['sm', 'md', 'lg', 'xl'].includes(v),
    },
})

const containerClass = computed(() => {
    const sizes = {
        sm: 'w-9 h-9',
        md: 'w-10 h-10 sm:w-12 sm:h-12',
        lg: 'w-14 h-14',
        xl: 'w-16 h-16',
    }
    return sizes[props.size] || sizes.md
})

const iconClass = computed(() => {
    const sizes = {
        sm: 'w-6 h-6',
        md: 'w-6 h-6 sm:w-7 sm:h-7',
        lg: 'w-8 h-8',
        xl: 'w-10 h-10',
    }
    return sizes[props.size] || sizes.md
})
</script>
