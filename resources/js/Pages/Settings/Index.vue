<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Tabs from '@/Components/Tabs.vue';
import GeneralSettings from '@/Components/Settings/GeneralSettings.vue';
import NotificationSettings from '@/Components/Settings/NotificationSettings.vue';
import ApprovalSettings from '@/Components/Settings/ApprovalSettings.vue';
import ThemeSettings from '@/Components/Settings/ThemeSettings.vue';

defineProps({
    user: Object,
});

const tabs = [
    { id: 'general', label: 'Geral', icon: 'settings-outline', component: GeneralSettings },
    { id: 'notifications', label: 'Notificações', icon: 'notifications-outline', component: NotificationSettings },
    { id: 'approval', label: 'Aprovação', icon: 'checkmark-circle-outline', component: ApprovalSettings },
    { id: 'theme', label: 'Tema', icon: 'color-palette-outline', component: ThemeSettings },
];

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard') },
    { label: 'Configurações' },
];
</script>

<template>
    <AppLayout title="Configurações">
        <Head title="Configurações">
            <meta name="description" content="Preferências da conta, notificações, aprovação e tema." />
        </Head>

        <PageContainer>
            <div class="mx-auto max-w-3xl space-y-6">
                <PageHeader
                    title="Configurações"
                    subtitle="Gerencie suas preferências e configurações do sistema"
                    :breadcrumbs="breadcrumbItems"
                />

                <Tabs v-slot="{ activeTab }" :tabs="tabs" label="Seções das configurações">
                    <!-- v-show mantém as abas montadas: o que não foi salvo (e o envio do tema) sobrevive à troca -->
                    <div class="panel p-4 sm:p-6">
                        <component
                            :is="tab.component"
                            v-for="tab in tabs"
                            v-show="activeTab === tab.id"
                            :key="tab.id"
                            :user="user"
                        />
                    </div>
                </Tabs>
            </div>
        </PageContainer>
    </AppLayout>
</template>
