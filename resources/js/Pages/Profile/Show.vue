<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DeleteUserForm from '@/Pages/Profile/Partials/DeleteUserForm.vue';
import LogoutOtherBrowserSessionsForm from '@/Pages/Profile/Partials/LogoutOtherBrowserSessionsForm.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SectionBorder from '@/Components/SectionBorder.vue';
import TwoFactorAuthenticationForm from '@/Pages/Profile/Partials/TwoFactorAuthenticationForm.vue';
import UpdatePasswordForm from '@/Pages/Profile/Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from '@/Pages/Profile/Partials/UpdateProfileInformationForm.vue';

defineProps({
    confirmsTwoFactorAuthentication: Boolean,
    sessions: Array,
});

const breadcrumbs = [{ label: 'Início', url: route('dashboard') }, { label: 'Perfil' }];
</script>

<template>
    <AppLayout title="Perfil">
        <PageContainer>
            <PageHeader title="Perfil" subtitle="Seus dados e a segurança da sua conta." :breadcrumbs="breadcrumbs" />

            <div class="space-y-10 sm:space-y-0">
                <div v-if="$page.props.jetstream.canUpdateProfileInformation">
                    <UpdateProfileInformationForm :user="$page.props.auth.user" />

                    <SectionBorder />
                </div>

                <div v-if="$page.props.jetstream.canUpdatePassword">
                    <UpdatePasswordForm />

                    <SectionBorder />
                </div>

                <div v-if="$page.props.jetstream.canManageTwoFactorAuthentication">
                    <TwoFactorAuthenticationForm :requires-confirmation="confirmsTwoFactorAuthentication" />

                    <SectionBorder />
                </div>

                <LogoutOtherBrowserSessionsForm :sessions="sessions" />
            </div>

            <!-- Exclusão separada do resto por uma linha na cor de erro. Fora do bloco
                 acima, cujo space-y zeraria a margem; aqui vale o respiro do PageContainer -->
            <div v-if="$page.props.jetstream.hasAccountDeletionFeatures" class="pt-8 border-t-2 border-error">
                <DeleteUserForm />
            </div>
        </PageContainer>
    </AppLayout>
</template>
