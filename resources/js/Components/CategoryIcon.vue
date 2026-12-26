<template>
    <div
        class="rounded-full flex items-center justify-center flex-shrink-0 category-icon-container"
        :class="containerClass"
        :style="{ backgroundColor: color || '#6B7280' }"
    >
        <ion-icon
            v-if="ionIconName"
            :name="ionIconName"
            class="category-icon-ion text-white"
            :class="iconClass"
            aria-hidden="false"
        ></ion-icon>
        <span v-else-if="displayEmoji" class="category-icon-emoji text-white leading-none" :class="emojiClass">{{ displayEmoji }}</span>
        <ion-icon v-else name="cash" class="category-icon-ion text-white" :class="iconClass" aria-hidden="false"></ion-icon>
    </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
    /** Ícone da categoria: "ion-cash-outline", emoji "💰", ou null para padrão */
    icon: {
        type: String,
        default: null,
    },
    /** Cor de fundo do círculo (hex ou CSS) */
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
        sm: 'w-10 h-10',
        md: 'w-12 h-12 sm:w-14 sm:h-14',
        lg: 'w-16 h-16',
        xl: 'w-20 h-20',
    }
    return sizes[props.size] || sizes.md
})

const iconClass = computed(() => {
    const sizes = {
        sm: 'w-5 h-5',
        md: 'w-6 h-6 sm:w-7 sm:h-7',
        lg: 'w-8 h-8',
        xl: 'w-10 h-10',
    }
    return sizes[props.size] || sizes.md
})

const emojiClass = computed(() => {
    const sizes = {
        sm: 'text-lg',
        md: 'text-lg sm:text-xl',
        lg: 'text-xl',
        xl: 'text-2xl',
    }
    return sizes[props.size] || sizes.md
})
</script>
