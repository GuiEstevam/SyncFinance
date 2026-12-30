<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import CategoryForm from '@/Components/CategoryForm.vue';

defineProps({
    /** Cor que o app dará à categoria nova */
    color: {
        type: String,
        default: null,
    },
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard') },
    { label: 'Categorias', url: route('categories.index') },
    { label: 'Nova categoria' },
];

const form = useForm({
    name: '',
    type: 'expense',
    icon: 'ion-pricetag-outline',
    description: '',
});

const submit = () => {
    form.post(route('categories.store'), {
        onSuccess: () => window.showToast('Categoria criada com sucesso!', 'success'),
    });
};
</script>

<template>
    <AppLayout title="Nova categoria">
        <PageContainer>
            <div class="mx-auto max-w-3xl space-y-6">
                <PageHeader title="Nova categoria" :breadcrumbs="breadcrumbItems" />
                <CategoryForm :form="form" :color="color" @submit="submit" />
            </div>
        </PageContainer>
    </AppLayout>
</template>
