<template>
    <form ref="root" class="w-[34rem] max-w-full bg-surface" novalidate :aria-labelledby="`${uid}-title`" @submit.prevent="submit">
        <div class="flex items-center gap-3 border-b border-theme px-4 py-3 sm:px-6">
            <h2 :id="`${uid}-title`" class="min-w-0 flex-1 text-xl font-bold text-surface">{{ title }}</h2>
            <span v-if="transaction" class="inline-flex rounded-full px-2.5 py-0.5 text-xs" :class="getStatusClass(transaction.status)">
                {{ getStatusText(transaction.status) }}
            </span>
            <button type="button" class="icon-btn" aria-label="Fechar" @click="emit('close')">
                <ion-icon name="close" class="h-6 w-6" aria-hidden="true"></ion-icon>
            </button>
        </div>

        <div class="space-y-5 px-4 py-5 sm:px-6">
            <!-- Tipo: vem primeiro porque define as categorias -->
            <fieldset>
                <legend class="sr-only">Tipo</legend>
                <div class="grid grid-cols-2 gap-3">
                    <label v-for="option in typeOptions" :key="option.value" class="relative">
                        <input v-model="form.type" type="radio" :name="`${uid}-type`" :value="option.value" class="sr-only" />
                        <span class="type-option type-option--compact" :class="`type-option--${option.value}`">
                            <ion-icon :name="option.icon" class="h-5 w-5" aria-hidden="true"></ion-icon>
                            {{ option.label }}
                        </span>
                    </label>
                </div>
                <InputError :message="form.errors.type" class="mt-2" />
            </fieldset>

            <div>
                <InputLabel :for="`${uid}-amount`" value="Valor" />
                <div class="relative mt-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-lg font-semibold text-secondary" aria-hidden="true">R$</span>
                    <!-- autofocus só ao criar: na edição, abriria o teclado do celular à toa -->
                    <input
                        :id="`${uid}-amount`"
                        v-model="form.amount"
                        type="number"
                        inputmode="decimal"
                        step="0.01"
                        min="0.01"
                        placeholder="0,00"
                        required
                        :autofocus="!transaction"
                        class="input-theme block min-h-[56px] w-full pl-12 text-2xl font-bold"
                        :class="form.type === 'income' ? 'text-income' : 'text-expense'"
                    />
                </div>
                <InputError :message="form.errors.amount" class="mt-2" />
            </div>

            <div>
                <InputLabel :for="`${uid}-description`" value="Descrição" />
                <TextInput
                    :id="`${uid}-description`"
                    v-model="form.description"
                    type="text"
                    maxlength="255"
                    required
                    class="mt-1 block min-h-[44px] w-full"
                    :placeholder="form.type === 'income' ? 'Ex.: Salário' : 'Ex.: Supermercado'"
                />
                <InputError :message="form.errors.description" class="mt-2" />
            </div>

            <fieldset :aria-describedby="form.errors.category_id ? `${uid}-category-error` : undefined">
                <legend class="text-sm font-semibold text-surface">Categoria</legend>
                <div v-if="availableCategories.length" class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <label v-for="category in availableCategories" :key="category.id" class="relative min-w-0">
                        <input v-model="form.category_id" type="radio" :name="`${uid}-category`" :value="category.id" class="sr-only" />
                        <span class="category-option">
                            <CategoryIcon :icon="category.icon" :color="category.color" size="sm" />
                            <span class="min-w-0 break-words">
                                {{ category.name }}<template v-if="category.is_active === false"> (inativa)</template>
                            </span>
                        </span>
                    </label>
                </div>
                <p v-else class="mt-2 text-sm text-secondary">
                    Nenhuma categoria de {{ typeName }} ativa.
                    <Link :href="route('categories.index')" class="link-theme">Ver categorias</Link>
                </p>
                <div :id="`${uid}-category-error`">
                    <InputError :message="form.errors.category_id" class="mt-2" />
                </div>
            </fieldset>

            <div>
                <InputLabel :for="`${uid}-date`" value="Data" />
                <div class="mt-1 flex flex-wrap gap-2">
                    <button
                        v-for="shortcut in dateShortcuts"
                        :key="shortcut.label"
                        type="button"
                        class="date-option"
                        :aria-pressed="form.date === shortcut.value"
                        @click="form.date = shortcut.value"
                    >
                        {{ shortcut.label }}
                    </button>
                    <input
                        :id="`${uid}-date`"
                        v-model="form.date"
                        type="date"
                        :max="today"
                        required
                        class="input-theme min-h-[44px] min-w-[9rem] flex-1"
                    />
                </div>
                <InputError :message="form.errors.date" class="mt-2" />
            </div>

            <button v-if="!showNotes" type="button" class="link-theme focus-ring inline-flex min-h-[44px] items-center gap-2 text-sm" @click="openNotes">
                <ion-icon name="add-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                Adicionar observação
            </button>
            <div v-else>
                <InputLabel :for="`${uid}-notes`" value="Observação (opcional)" />
                <textarea
                    :id="`${uid}-notes`"
                    ref="notesField"
                    v-model="form.notes"
                    rows="3"
                    :maxlength="MAX_NOTES_LENGTH"
                    class="input-theme mt-1 block w-full"
                ></textarea>
                <p v-if="form.notes.length > MAX_NOTES_LENGTH - 100" class="mt-1 text-xs text-secondary">
                    {{ form.notes.length }} de {{ MAX_NOTES_LENGTH }} caracteres
                </p>
                <InputError :message="form.errors.notes" class="mt-2" />
            </div>
        </div>

        <div class="flex gap-3 border-t border-theme bg-[var(--gray-50)] px-4 py-3 sm:justify-end sm:px-6">
            <SecondaryButton :disabled="form.processing" @click="emit('close')">Cancelar</SecondaryButton>
            <PrimaryButton :disabled="form.processing" class="flex-1 sm:flex-none">
                {{ submitLabel }}
            </PrimaryButton>
        </div>
    </form>
</template>

<script setup>
import { computed, nextTick, ref, useId, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import CategoryIcon from '@/Components/CategoryIcon.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { toDateInputValue } from '@/utils/formatters';
import { getStatusClass, getStatusText } from '@/utils/transactionStatus';

const props = defineProps({
    /** Transação em edição; null para criar */
    transaction: {
        type: Object,
        default: null,
    },
    /** Categorias ativas agrupadas: { income: [], expense: [] } */
    categories: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close', 'saved']);

const MAX_NOTES_LENGTH = 1000;

const typeOptions = [
    { value: 'expense', label: 'Despesa', icon: 'arrow-up-circle' },
    { value: 'income', label: 'Receita', icon: 'arrow-down-circle' },
];

const uid = useId();
const root = ref(null);
const notesField = ref(null);

// No fuso do aparelho: em UTC, depois das 21h já seria amanhã e o servidor recusaria
const now = new Date();
const today = toDateInputValue(now);
const yesterday = toDateInputValue(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1));
const dateShortcuts = [
    { label: 'Hoje', value: today },
    { label: 'Ontem', value: yesterday },
];

const form = useForm({
    type: props.transaction?.type || 'expense',
    amount: props.transaction?.amount ?? '',
    description: props.transaction?.description || '',
    category_id: props.transaction?.category_id || props.transaction?.category?.id || '',
    date: toDateInputValue(props.transaction?.date) || today,
    notes: props.transaction?.notes || '',
});

const showNotes = ref(Boolean(form.notes));

const typeName = computed(() => (form.type === 'income' ? 'receita' : 'despesa'));
const title = computed(() => `${props.transaction ? 'Editar' : 'Nova'} ${typeName.value}`);
const submitLabel = computed(() => {
    if (form.processing) return 'Salvando...';
    return props.transaction ? 'Salvar alterações' : `Salvar ${typeName.value}`;
});

// Só as do tipo marcado, mais a que a transação já usa, mesmo fora da lista (ex.: inativa)
const availableCategories = computed(() => {
    const list = props.categories[form.type] || [];
    const current = props.transaction?.category;
    const isMissing = current?.type === form.type && !list.some(({ id }) => id === current.id);
    return isMissing ? [current, ...list] : list;
});

watch(() => form.type, () => {
    if (!availableCategories.value.some(({ id }) => id === form.category_id)) form.category_id = '';
    form.clearErrors('category_id');
});

const openNotes = async () => {
    showNotes.value = true;
    await nextTick();
    notesField.value.focus();
};

const focusFirstError = async (errors) => {
    if (errors.notes) showNotes.value = true;
    await nextTick();
    const field = ['type', 'amount', 'description', 'category_id', 'date', 'notes'].find((name) => errors[name]);
    const selector = {
        type: `[name="${uid}-type"]`,
        category_id: `[name="${uid}-category"]`,
    }[field] || `[id="${uid}-${field}"]`;
    root.value?.querySelector(selector)?.focus();
};

const submit = () => {
    if (form.processing) return;

    const options = {
        preserveScroll: true,
        onSuccess: (page) => {
            window.showToast(page.props.flash?.success || 'Transação salva com sucesso!', 'success');
            emit('saved');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Confira os campos destacados.', 'error');
            focusFirstError(errors);
        },
    };

    if (props.transaction) {
        form.put(route('transactions.update', props.transaction.id), options);
    } else {
        form.post(route('transactions.store'), options);
    }
};
</script>
