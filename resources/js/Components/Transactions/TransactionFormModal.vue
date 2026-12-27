<template>
    <Modal :show="show" max-width="xl" @close="emit('close')">
        <TransactionForm
            :key="openings"
            :transaction="transaction"
            :categories="categories"
            @close="emit('close')"
            @saved="emit('saved')"
        />
    </Modal>
</template>

<script setup>
import { ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import TransactionForm from '@/Components/Transactions/TransactionForm.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    /** Transação em edição; sem ela, o formulário cria */
    transaction: {
        type: Object,
        default: null,
    },
    categories: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close', 'saved']);

// Cada abertura começa com um formulário novo
const openings = ref(0);
watch(() => props.show, (show) => {
    if (show) openings.value++;
});
</script>
