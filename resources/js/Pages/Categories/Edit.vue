<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import CategoryForm from '@/Components/CategoryForm.vue';
import { outlineIconName } from '@/utils/iconHelper';

const props = defineProps({
    category: {
        type: Object,
        required: true,
    },
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard') },
    { label: 'Categorias', url: route('categories.index') },
    { label: 'Editar categoria' },
];

const form = useForm({
    name: props.category.name,
    type: props.category.type,
    icon: outlineIconName(props.category.icon) ? props.category.icon : 'ion-pricetag-outline',
    description: props.category.description || '',
});

const submit = () => {
    form.put(route('categories.update', props.category.id), {
        onSuccess: () => window.showToast('Categoria atualizada com sucesso!', 'success'),
    });
};
</script>

<template>
    <AppLayout :title="`Editar: ${category.name}`">
        <PageContainer>
            <div class="mx-auto max-w-3xl space-y-6">
                <PageHeader title="Editar categoria" :subtitle="category.name" :breadcrumbs="breadcrumbItems" />
                <CategoryForm
                    :form="form"
                    is-editing
                    :is-active="category.is_active"
                    :color="category.color"
                    @submit="submit"
                />
            </div>
        </PageContainer>
    </AppLayout>
</template>
