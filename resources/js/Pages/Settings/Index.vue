<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import GeneralSettings from '@/Components/Settings/GeneralSettings.vue';
import NotificationSettings from '@/Components/Settings/NotificationSettings.vue';
import ApprovalSettings from '@/Components/Settings/ApprovalSettings.vue';
import ThemeSettings from '@/Components/Settings/ThemeSettings.vue';

const props = defineProps({
    user: Object,
});

const activeTab = ref('general');

const tabs = [
    { id: 'general', label: 'Geral', icon: 'settings', component: GeneralSettings },
    { id: 'notifications', label: 'Notificações', icon: 'notifications', component: NotificationSettings },
    { id: 'approval', label: 'Aprovação', icon: 'checkmark-circle', component: ApprovalSettings },
    { id: 'theme', label: 'Tema', icon: 'color-palette', component: ThemeSettings },
];

const breadcrumbItems = [
    {
        label: 'Dashboard',
        url: route('dashboard'),
        icon: 'home',
    },
    {
        label: 'Configurações',
        url: '#',
        icon: 'settings',
    },
];
</script>

<template>
    <AppLayout title="Configurações">
        <Head title="Configurações" />

        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <!-- Breadcrumb Global -->
                <Breadcrumb :items="breadcrumbItems" />

                <div class="mt-8">
                    <div class="mb-6">
                        <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100">
                            Configurações
                        </h1>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            Gerencie suas preferências e configurações do sistema
                        </p>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700">
                        <!-- Abas -->
                        <div class="border-b border-gray-200 dark:border-gray-700">
                            <nav class="-mb-px flex space-x-8 px-6" aria-label="Tabs">
                                <button
                                    v-for="tab in tabs"
                                    :key="tab.id"
                                    @click="activeTab = tab.id"
                                    :class="[
                                        activeTab === tab.id
                                            ? 'border-blue-500 text-blue-600 dark:text-blue-400'
                                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300',
                                        'whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center space-x-2'
                                    ]"
                                >
                                    <ion-icon :name="tab.icon" class="w-5 h-5"></ion-icon>
                                    <span>{{ tab.label }}</span>
                                </button>
                            </nav>
                        </div>

                        <!-- Conteúdo das Abas -->
                        <div class="p-6">
                            <component
                                :is="tabs.find(t => t.id === activeTab)?.component"
                                :user="user"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
