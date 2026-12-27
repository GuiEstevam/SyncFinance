<script setup>
/** Origem (padrão ou própria) e situação da categoria, sempre com ícone e texto */
defineProps({
    isCustom: {
        type: Boolean,
        default: false,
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
            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs"
            :class="isCustom ? 'badge-info' : 'badge-inactive'"
        >
            <ion-icon :name="isCustom ? 'person-outline' : 'globe-outline'" class="h-3.5 w-3.5" aria-hidden="true"></ion-icon>
            {{ isCustom ? 'Própria' : 'Padrão' }}
        </span>
        <span v-if="!isActive" class="badge-warning inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs">
            <ion-icon name="pause-circle-outline" class="h-3.5 w-3.5" aria-hidden="true"></ion-icon>
            Desativada
        </span>
    </span>
</template>
