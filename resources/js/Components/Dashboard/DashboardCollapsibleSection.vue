<template>
    <section class="dashboard-collapsible-section">
        <button
            :id="`${sectionId}-header`"
            type="button"
            @click="isExpanded = !isExpanded"
            class="w-full flex items-center justify-between py-2 text-left focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 rounded-lg min-h-[40px]"
            :aria-expanded="isExpanded"
            :aria-controls="sectionId"
        >
            <slot name="header">
                <h3 class="text-base font-semibold text-surface">{{ title }}</h3>
            </slot>
            <span class="flex items-center gap-1 text-sm font-medium text-primary shrink-0">
                <ion-icon
                    :name="isExpanded ? 'chevron-up-outline' : 'chevron-down-outline'"
                    class="w-5 h-5"
                    aria-hidden="true"
                ></ion-icon>
                {{ isExpanded ? 'Ver menos' : 'Ver mais' }}
            </span>
        </button>
        <div
            :id="sectionId"
            class="overflow-hidden transition-all duration-300 ease-in-out"
            :class="isExpanded ? 'max-h-[5000px] opacity-100' : 'max-h-0 opacity-0'"
            role="region"
            :aria-labelledby="`${sectionId}-header`"
        >
            <div class="pt-2 pb-4">
                <slot />
            </div>
        </div>
    </section>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'

const props = defineProps({
    title: {
        type: String,
        default: '',
    },
    defaultExpanded: {
        type: Boolean,
        default: true,
    },
    storageKey: {
        type: String,
        default: null,
    },
})

const isExpanded = ref(props.defaultExpanded)
const sectionId = `dashboard-section-${Math.random().toString(36).slice(2, 9)}`

const STORAGE_PREFIX = 'dashboard-collapse-'

function loadFromStorage() {
    if (props.storageKey && typeof localStorage !== 'undefined') {
        try {
            const stored = localStorage.getItem(STORAGE_PREFIX + props.storageKey)
            if (stored !== null) {
                isExpanded.value = stored === 'true'
            }
        } catch (_) {
            // ignore
        }
    }
}

function saveToStorage() {
    if (props.storageKey && typeof localStorage !== 'undefined') {
        try {
            localStorage.setItem(STORAGE_PREFIX + props.storageKey, String(isExpanded.value))
        } catch (_) {
            // ignore
        }
    }
}

onMounted(() => {
    loadFromStorage()
})

watch(isExpanded, () => {
    saveToStorage()
})
</script>
