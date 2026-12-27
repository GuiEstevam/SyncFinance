<template>
    <Modal :show="show" max-width="xl" @close="emit('close')">
        <GoalForm :key="openings" :goal="goal" @close="emit('close')" @saved="onSaved" />
    </Modal>
</template>

<script setup>
import { ref, watch } from 'vue';
import GoalForm from '@/Components/GoalForm.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    /** Meta em edição; sem ela, o formulário cria */
    goal: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close', 'saved']);

// Cada abertura começa com um formulário novo
const openings = ref(0);
watch(() => props.show, (show) => {
    if (show) openings.value++;
});

const onSaved = (goal) => {
    emit('close');
    emit('saved', goal);
};
</script>
