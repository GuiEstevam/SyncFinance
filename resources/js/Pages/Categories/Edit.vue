<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import CategoryForm from '@/Components/CategoryForm.vue';

const props = defineProps({
    category: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: props.category.name,
    type: props.category.type,
    color: props.category.color,
    icon: props.category.icon,
    description: props.category.description || '',
});

const submit = () => {
    form.put(route('categories.update', props.category.id));
};
</script>

<template>
    <AppLayout :title="`Editar: ${category.name}`">
        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="card overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-8">
                        <CategoryForm 
                            :form="form" 
                            :is-editing="true"
                            @submit="submit"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>