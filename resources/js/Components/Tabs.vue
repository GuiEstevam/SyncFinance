<script setup>
import { computed, ref, useId, watch } from 'vue';

const props = defineProps({
    /** Cada aba: { id, label, icon? (nome do Ionicons), component? } */
    tabs: {
        type: Array,
        required: true,
    },
    /** Aba selecionada (v-model). Sem ela, o componente controla sozinho. */
    modelValue: {
        type: [String, Number],
        default: null,
    },
    defaultTab: {
        type: [String, Number],
        default: null,
    },
    /** Nome do grupo de abas para leitores de tela */
    label: {
        type: String,
        default: 'Seções',
    },
});

const emit = defineEmits(['update:modelValue', 'tab-change']);

const uid = useId();
const buttons = ref({});
const activeTab = ref(props.modelValue ?? props.defaultTab ?? props.tabs[0]?.id);

watch(() => props.modelValue, (value) => {
    if (value !== null) activeTab.value = value;
});

const activeTabContent = computed(() => props.tabs.find((tab) => tab.id === activeTab.value));

const setActiveTab = (tabId) => {
    if (tabId === activeTab.value) return;
    activeTab.value = tabId;
    emit('update:modelValue', tabId);
    emit('tab-change', tabId);
};

const onKeydown = (event, index) => {
    const last = props.tabs.length - 1;
    const next = {
        ArrowRight: index === last ? 0 : index + 1,
        ArrowLeft: index === 0 ? last : index - 1,
        Home: 0,
        End: last,
    }[event.key];

    if (next === undefined) return;
    event.preventDefault();

    const { id } = props.tabs[next];
    setActiveTab(id);
    buttons.value[id]?.focus();
};
</script>

<template>
    <div class="w-full">
        <div role="tablist" :aria-label="label" class="flex gap-4 overflow-x-auto border-b border-theme mb-6">
            <button
                v-for="(tab, index) in tabs"
                :id="`${uid}-tab-${tab.id}`"
                :key="tab.id"
                :ref="(el) => (buttons[tab.id] = el)"
                type="button"
                role="tab"
                class="tab-btn"
                :aria-selected="activeTab === tab.id"
                :aria-controls="`${uid}-panel`"
                :tabindex="activeTab === tab.id ? 0 : -1"
                @click="setActiveTab(tab.id)"
                @keydown="onKeydown($event, index)"
            >
                <ion-icon v-if="tab.icon" :name="tab.icon" class="hidden sm:block w-5 h-5" aria-hidden="true"></ion-icon>
                {{ tab.label }}
            </button>
        </div>

        <div :id="`${uid}-panel`" role="tabpanel" :aria-labelledby="`${uid}-tab-${activeTab}`" tabindex="0" class="focus-ring rounded-md">
            <slot :activeTab="activeTab" :activeTabContent="activeTabContent">
                <component :is="activeTabContent.component" v-if="activeTabContent?.component" />
            </slot>
        </div>
    </div>
</template>
