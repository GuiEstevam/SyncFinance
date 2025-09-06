<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    tabs: {
        type: Array,
        required: true,
    },
    defaultTab: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['tab-change']);

const activeTab = ref(props.defaultTab || props.tabs[0]?.id);

const setActiveTab = (tabId) => {
    activeTab.value = tabId;
    emit('tab-change', tabId);
};

const activeTabContent = computed(() => {
    return props.tabs.find(tab => tab.id === activeTab.value);
});
</script>

<template>
    <div class="tabs-container">
        <!-- Tab Navigation -->
        <div class="tabs-nav">
            <button
                v-for="tab in tabs"
                :key="tab.id"
                @click.prevent="setActiveTab(tab.id)"
                type="button"
                :class="[
                    'tab-button',
                    activeTab === tab.id ? 'tab-active' : 'tab-inactive'
                ]"
            >
                <span v-if="tab.icon" class="tab-icon">{{ tab.icon }}</span>
                <span class="tab-label">{{ tab.label }}</span>
            </button>
        </div>

        <!-- Tab Content -->
        <div class="tab-content">
            <slot :activeTab="activeTab" :activeTabContent="activeTabContent">
                <component v-if="activeTabContent?.component" :is="activeTabContent.component" />
            </slot>
        </div>
    </div>
</template>

<style scoped>
.tabs-container {
    @apply w-full;
}

.tabs-nav {
    @apply flex space-x-1 bg-gray-100 p-1 rounded-lg mb-6;
}

.tab-button {
    @apply flex items-center space-x-2 px-4 py-3 rounded-md font-medium text-sm transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2;
}

.tab-active {
    @apply bg-white text-indigo-600 shadow-sm;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
}

.tab-inactive {
    @apply text-gray-600 hover:text-gray-900 hover:bg-gray-50;
}

.tab-icon {
    @apply text-lg;
}

.tab-label {
    @apply font-medium;
}

.tab-content {
    @apply min-h-[400px];
}

/* Dark mode support */
[data-theme="dark"] .tabs-nav {
    @apply bg-gray-800;
}

[data-theme="dark"] .tab-active {
    @apply bg-gray-700 text-indigo-400;
}

[data-theme="dark"] .tab-inactive {
    @apply text-gray-400 hover:text-gray-200 hover:bg-gray-600;
}
</style>
