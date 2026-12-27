<script setup>
import { computed, onMounted, onUpdated, ref, useId, watch } from 'vue';

const props = defineProps({
    align: {
        type: String,
        default: 'right',
    },
    width: {
        type: String,
        default: '48',
    },
    contentClasses: {
        type: Array,
        default: () => ['py-1', 'bg-surface'],
    },
});

const open = ref(false);
const root = ref();
const triggerWrapper = ref();
const panelId = useId();

// O gatilho vem por slot: os atributos vão no elemento focável dentro dele
const focusableTrigger = () => triggerWrapper.value?.querySelector('button, a[href], input, [tabindex]');

const syncTrigger = () => {
    const trigger = focusableTrigger();
    trigger?.setAttribute('aria-expanded', String(open.value));
    trigger?.setAttribute('aria-controls', panelId);
};

onMounted(syncTrigger);
onUpdated(syncTrigger);
watch(open, syncTrigger, { flush: 'post' });

const toggle = () => {
    open.value = !open.value;
    // O Safari não foca botões no clique, e o Escape precisa partir de dentro do menu
    if (open.value) focusableTrigger()?.focus();
};

const closeAndReturnFocus = () => {
    open.value = false;
    focusableTrigger()?.focus();
};

const onEscape = (event) => {
    if (!open.value) return;
    // Impede que um modal em volta feche junto
    event.preventDefault();
    event.stopPropagation();
    closeAndReturnFocus();
};

const onFocusOut = (event) => {
    if (event.relatedTarget && !root.value.contains(event.relatedTarget)) open.value = false;
};

const widthClass = computed(() => {
    return {
        '48': 'w-48',
    }[props.width.toString()];
});

const alignmentClasses = computed(() => {
    if (props.align === 'left') {
        return 'ltr:origin-top-left rtl:origin-top-right start-0';
    }

    if (props.align === 'right') {
        return 'ltr:origin-top-right rtl:origin-top-left end-0';
    }

    return 'origin-top';
});
</script>

<template>
    <div ref="root" class="relative" @keydown.escape="onEscape" @focusout="onFocusOut">
        <div ref="triggerWrapper" @click="toggle">
            <slot name="trigger" :open="open" />
        </div>

        <!-- Camada que fecha o menu no clique fora -->
        <div v-show="open" class="fixed inset-0 z-40" @click="open = false" />

        <transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="transform opacity-0 scale-95"
            enter-to-class="transform opacity-100 scale-100"
            leave-active-class="transition ease-in duration-75"
            leave-from-class="transform opacity-100 scale-100"
            leave-to-class="transform opacity-0 scale-95"
        >
            <div
                v-show="open"
                :id="panelId"
                class="absolute z-50 mt-2 rounded-xl shadow-[var(--shadow-float)]"
                :class="[widthClass, alignmentClasses]"
                style="display: none;"
                @click="closeAndReturnFocus"
            >
                <div class="rounded-xl border border-theme overflow-hidden" :class="contentClasses">
                    <slot name="content" />
                </div>
            </div>
        </transition>
    </div>
</template>
