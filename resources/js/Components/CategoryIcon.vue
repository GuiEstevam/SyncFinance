<template>
    <div
        class="flex items-center justify-center flex-shrink-0 category-icon-container"
        :class="containerClass"
        :style="{ '--cat': color || undefined }"
        aria-hidden="true"
    >
        <span v-if="displayEmoji" class="category-icon-emoji leading-none" :class="emojiClass">{{ displayEmoji }}</span>
        <ion-icon v-else :name="ionIconName || 'cash-outline'" class="category-icon-ion" :class="iconClass"></ion-icon>
    </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
    /** Ícone da categoria: "ion-cash-outline", emoji escolhido pela pessoa, ou null para o padrão */
    icon: {
        type: String,
        default: null,
    },
    /** Cor da categoria (hex ou CSS), aplicada ao traço do ícone */
    color: {
        type: String,
        default: '#6B7280',
    },
    /** Tamanho: 'sm' (dashboard), 'md' (lista transações), 'lg' (editar), 'xl' (detalhe) */
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['sm', 'md', 'lg', 'xl'].includes(v),
    },
})

const ionIconName = computed(() => {
    if (!props.icon || typeof props.icon !== 'string') return null
    const t = props.icon.trim()
    if (!t || !t.startsWith('ion-')) return null
    return t.replace('ion-', '')
})

const displayEmoji = computed(() => {
    if (!props.icon || typeof props.icon !== 'string') return null
    const t = props.icon.trim()
    if (!t || t.startsWith('ion-')) return null
    return t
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

const emojiClass = computed(() => {
    const sizes = {
        sm: 'text-xl',
        md: 'text-xl sm:text-2xl',
        lg: 'text-2xl',
        xl: 'text-3xl',
    }
    return sizes[props.size] || sizes.md
})
</script>
