<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import CategoryForm from '@/Components/CategoryForm.vue';

defineProps({
    /** Cor que o app dará à categoria nova */
    color: {
        type: String,
        default: null,
    },
});

const form = useForm({
    name: '',
    type: 'expense',
    icon: 'ion-pricetag-outline',
    description: '',
});

const submit = () => {
    form.post(route('categories.store'));
};
</script>

<template>
    <AppLayout title="Nova Categoria">
        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="card overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-8">
                        <CategoryForm 
                            :form="form" 
                            :is-editing="false"
                            :color="color"
                            @submit="submit"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>