<script setup>
/** Origem (padrão, própria ou do parceiro) e situação da categoria, sempre com ícone e texto */
defineProps({
    isCustom: {
        type: Boolean,
        default: false,
    },
    /** Nome de quem criou, quando a categoria é do parceiro */
    partnerName: {
        type: String,
        default: null,
    },
    isActive: {
        type: Boolean,
        default: true,
    },
});
</script>

<template>
    <span class="inline-flex flex-wrap items-center gap-2">
        <span
            class="inline-flex min-w-0 items-center gap-1 rounded-full px-2.5 py-1 text-xs"
            :class="isCustom ? 'badge-info' : 'badge-inactive'"
        >
            <ion-icon :name="partnerName ? 'people-outline' : isCustom ? 'person-outline' : 'globe-outline'" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></ion-icon>
            <span class="min-w-0 break-words">{{ partnerName ? `De ${partnerName}` : isCustom ? 'Própria' : 'Padrão' }}</span>
        </span>
        <span v-if="!isActive" class="badge-warning inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs">
            <ion-icon name="pause-circle-outline" class="h-3.5 w-3.5" aria-hidden="true"></ion-icon>
            Desativada
        </span>
    </span>
</template>
