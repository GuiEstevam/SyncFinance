<template>
    <div class="panel p-4 sm:p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="filter-type" class="block text-sm font-semibold text-surface mb-1.5">Tipo</label>
                <select
                    id="filter-type"
                    :value="filters.type"
                    class="input-theme w-full min-h-[44px]"
                    @change="update('type', $event.target.value)"
                >
                    <option value="">Todos</option>
                    <option value="income">Receitas</option>
                    <option value="expense">Despesas</option>
                </select>
            </div>
            <div>
                <label for="filter-status" class="block text-sm font-semibold text-surface mb-1.5">Status</label>
                <select
                    id="filter-status"
                    :value="filters.status"
                    class="input-theme w-full min-h-[44px]"
                    @change="update('status', $event.target.value)"
                >
                    <option value="">Todos</option>
                    <option value="pending">Pendente</option>
                    <option value="approved">Aprovado</option>
                    <option value="under_review">Em revisão</option>
                </select>
            </div>
            <div>
                <label for="filter-start-date" class="block text-sm font-semibold text-surface mb-1.5">Data inicial</label>
                <input
                    id="filter-start-date"
                    type="date"
                    :value="filters.start_date"
                    class="input-theme w-full min-h-[44px]"
                    @change="update('start_date', $event.target.value)"
                >
            </div>
            <div>
                <label for="filter-end-date" class="block text-sm font-semibold text-surface mb-1.5">Data final</label>
                <input
                    id="filter-end-date"
                    type="date"
                    :value="filters.end_date"
                    class="input-theme w-full min-h-[44px]"
                    @change="update('end_date', $event.target.value)"
                >
            </div>
        </div>
    </div>
</template>

<script setup>
const props = defineProps({
    filters: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['change']);

const update = (key, value) => {
    props.filters[key] = value;
    emit('change');
};
</script>
