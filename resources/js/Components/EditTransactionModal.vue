<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from './Modal.vue';
import InputLabel from './InputLabel.vue';
import TextInput from './TextInput.vue';
import InputError from './InputError.vue';
import PrimaryButton from './PrimaryButton.vue';
import SecondaryButton from './SecondaryButton.vue';
import { formatCurrency, formatDate } from '@/utils/formatters';
import { getStatusClass, getStatusText } from '@/utils/transactionStatus';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    transaction: {
        type: Object,
        required: true,
    },
    categories: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close', 'updated']);

const MAX_NOTES_LENGTH = 1000;

// <option> só aceita texto: mostra o emoji, nunca o nome do ícone (ion-...).
const optionLabel = ({ icon, name }) => (icon && !icon.startsWith('ion-') ? `${icon} ${name}` : name);

const form = useForm({
    description: props.transaction.description || '',
    amount: props.transaction.amount || '',
    type: props.transaction.type || 'expense',
    category_id: props.transaction.category_id || props.transaction.category?.id || '',
    date: props.transaction.date || new Date().toISOString().split('T')[0],
    notes: props.transaction.notes || '',
});

// Só as categorias ativas chegam na lista; a inativa já usada vem na própria transação
const inactiveCategory = computed(() => {
    const category = props.transaction.category;
    return category?.is_active === false ? category : null;
});

const notesLength = computed(() => {
    return (form.notes || '').length;
});

const remainingChars = computed(() => {
    return MAX_NOTES_LENGTH - notesLength.value;
});

const close = () => {
    emit('close');
    // Reset form when closing
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.put(route('transactions.update', props.transaction.id), {
        preserveScroll: true,
        onSuccess: (page) => {
            window.showToast(
                page.props.flash?.success || 'Transação atualizada com sucesso!',
                'success'
            );
            close();
            const id = page.props.flash?.open_transaction_id || props.transaction.id;
            emit('updated', { id });
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao atualizar transação', 'error');
        },
    });
};

// Watch para resetar categoria quando tipo mudar
watch(() => form.type, () => {
    // Só limpar categoria se não houver categoria selecionada do tipo atual
    if (form.category_id) {
        const allCategories = [...(props.categories.income || []), ...(props.categories.expense || []), inactiveCategory.value].filter(Boolean);
        const selectedCategory = allCategories.find(c => c.id == form.category_id);
        if (selectedCategory && selectedCategory.type !== form.type) {
            form.category_id = '';
        }
    }
});

// Watch for show changes to reset form with transaction data
watch(() => props.show, (newValue) => {
    if (newValue && props.transaction) {
        form.reset();
        form.clearErrors();
        form.description = props.transaction.description || '';
        form.amount = props.transaction.amount || '';
        form.type = props.transaction.type || 'expense';
        form.category_id = props.transaction.category_id || props.transaction.category?.id || '';
        form.date = props.transaction.date || new Date().toISOString().split('T')[0];
        form.notes = props.transaction.notes || '';
    }
}, { immediate: true });

// Watch para atualizar formulário quando transaction mudar
watch(() => props.transaction, (newTransaction) => {
    if (props.show && newTransaction) {
        form.description = newTransaction.description || '';
        form.amount = newTransaction.amount || '';
        form.type = newTransaction.type || 'expense';
        form.category_id = newTransaction.category_id || newTransaction.category?.id || '';
        form.date = newTransaction.date || new Date().toISOString().split('T')[0];
        form.notes = newTransaction.notes || '';
    }
}, { deep: true });
</script>

<template>
    <Modal :show="show" :max-width="'wide'" @close="close">
        <div class="bg-surface">
            <!-- Header -->
            <div class="px-4 sm:px-6 py-3 border-b border-theme">
                <div class="flex items-center gap-3 sm:gap-4">
                    <!-- Ícone -->
                    <div
                        class="w-10 h-10 sm:w-12 sm:h-12 rounded-full flex items-center justify-center flex-shrink-0 shadow-md"
                        :class="form.type === 'income' ? 'bg-income' : 'bg-expense'"
                    >
                        <ion-icon :name="form.type === 'income' ? 'arrow-up-circle' : 'arrow-down-circle'" class="w-5 h-5 sm:w-6 sm:h-6 text-[var(--surface)]" aria-hidden="true"></ion-icon>
                    </div>

                    <!-- Título -->
                    <h2 class="text-lg sm:text-2xl font-bold text-surface flex-1">
                        Editar Transação
                    </h2>

                    <button
                        @click="close"
                        type="button"
                        aria-label="Fechar"
                        class="icon-btn"
                    >
                        <ion-icon name="close" class="w-5 h-5 sm:w-6 sm:h-6"></ion-icon>
                    </button>
                </div>
            </div>

            <!-- Content -->
            <div class="px-4 sm:px-6 py-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <!-- Coluna 1: Informações Básicas -->
                    <div class="md:col-span-7 space-y-4">
                        <!-- Descrição -->
                        <div>
                            <InputLabel for="description" value="Descrição *" />
                            <TextInput
                                id="description"
                                v-model="form.description"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="Ex: Supermercado, Salário, etc."
                                required
                            />
                            <InputError :message="form.errors.description" class="mt-2" />
                        </div>

                        <!-- Valor e Data -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="amount" value="Valor (R$) *" />
                                <div class="relative mt-1">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-secondary sm:text-sm">R$</span>
                                    </div>
                                    <TextInput
                                        id="amount"
                                        v-model="form.amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        class="pl-8 block w-full"
                                        placeholder="0,00"
                                        required
                                    />
                                </div>
                                <InputError :message="form.errors.amount" class="mt-2" />
                            </div>

                            <div>
                                <InputLabel for="date" value="Data *" />
                                <TextInput
                                    id="date"
                                    v-model="form.date"
                                    type="date"
                                    class="mt-1 block w-full"
                                    :max="new Date().toISOString().split('T')[0]"
                                    required
                                />
                                <InputError :message="form.errors.date" class="mt-2" />
                            </div>
                        </div>

                        <!-- Tipo -->
                        <div>
                            <InputLabel value="Tipo *" />
                            <div class="mt-2 grid grid-cols-2 gap-4">
                                <label class="relative">
                                    <input
                                        v-model="form.type"
                                        type="radio"
                                        value="income"
                                        class="sr-only"
                                    />
                                    <div class="type-option type-option--income">
                                        <ion-icon name="arrow-up-circle" class="w-5 h-5" aria-hidden="true"></ion-icon>
                                        <span>Receita</span>
                                    </div>
                                </label>
                                <label class="relative">
                                    <input
                                        v-model="form.type"
                                        type="radio"
                                        value="expense"
                                        class="sr-only"
                                    />
                                    <div class="type-option type-option--expense">
                                        <ion-icon name="arrow-down-circle" class="w-5 h-5" aria-hidden="true"></ion-icon>
                                        <span>Despesa</span>
                                    </div>
                                </label>
                            </div>
                            <InputError :message="form.errors.type" class="mt-2" />
                        </div>

                        <!-- Categoria -->
                        <div>
                            <InputLabel for="category_id" value="Categoria *" />
                            <select
                                id="category_id"
                                v-model="form.category_id"
                                class="input-theme mt-1 block w-full min-h-[44px]"
                                :class="{ 'border-error': form.errors.category_id }"
                                required
                            >
                                <option value="">Selecione uma categoria</option>
                                <option v-if="inactiveCategory?.type === form.type" :value="inactiveCategory.id">
                                    {{ optionLabel(inactiveCategory) }} (inativa)
                                </option>
                                <optgroup v-if="categories.income && categories.income.length > 0" label="Receitas">
                                    <option
                                        v-for="category in categories.income"
                                        :key="category.id"
                                        :value="category.id"
                                    >
                                        {{ optionLabel(category) }}
                                    </option>
                                </optgroup>
                                <optgroup v-if="categories.expense && categories.expense.length > 0" label="Despesas">
                                    <option
                                        v-for="category in categories.expense"
                                        :key="category.id"
                                        :value="category.id"
                                    >
                                        {{ optionLabel(category) }}
                                    </option>
                                </optgroup>
                            </select>
                            <InputError :message="form.errors.category_id" class="mt-2" />
                        </div>

                        <!-- Observações -->
                        <div>
                            <InputLabel for="notes" value="Observações" />
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                rows="3"
                                :maxlength="MAX_NOTES_LENGTH"
                                class="input-theme mt-1 block w-full"
                                :class="{ 'border-error': form.errors.notes }"
                                placeholder="Informações adicionais sobre a transação..."
                            ></textarea>
                            <div class="mt-1 flex items-center justify-between">
                                <InputError :message="form.errors.notes" class="mt-0" />
                                <p class="text-xs" :class="remainingChars < 50 ? 'text-warning' : 'text-secondary'">
                                    {{ notesLength }} / {{ MAX_NOTES_LENGTH }} caracteres
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Coluna 2: Preview/Informações -->
                    <div class="md:col-span-5 space-y-4">
                        <div>
                            <h3 class="text-xs font-bold text-secondary mb-3 uppercase tracking-wide flex items-center gap-2">
                                <ion-icon name="information-circle-outline" class="w-4 h-4"></ion-icon>
                                Informações
                            </h3>

                            <!-- Preview da Transação -->
                            <div class="space-y-3">
                                <div v-if="form.description" class="surface-muted p-3">
                                    <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Descrição</p>
                                    <p class="text-sm font-semibold text-surface">{{ form.description }}</p>
                                </div>

                                <div v-if="form.amount" class="surface-muted p-3">
                                    <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Valor</p>
                                    <p class="text-lg font-bold" :class="form.type === 'income' ? 'text-income' : 'text-expense'">
                                        {{ form.type === 'income' ? '+' : '−' }}{{ formatCurrency(form.amount) }}
                                    </p>
                                </div>

                                <div v-if="form.date" class="surface-muted p-3">
                                    <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Data</p>
                                    <p class="text-sm font-semibold text-surface">{{ formatDate(form.date) }}</p>
                                </div>

                                <div v-if="form.category_id" class="surface-muted p-3">
                                    <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Categoria</p>
                                    <p class="text-sm font-semibold text-surface">
                                        {{
                                            [...(categories.income || []), ...(categories.expense || [])]
                                                .find(c => c.id == form.category_id)?.name
                                                || (inactiveCategory?.id == form.category_id ? `${inactiveCategory.name} (inativa)` : '-')
                                        }}
                                    </p>
                                </div>

                                <!-- Status da Transação -->
                                <div class="surface-muted p-3">
                                    <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Status</p>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs" :class="getStatusClass(transaction.status)">
                                        {{ getStatusText(transaction.status) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-4 sm:px-6 py-3 border-t border-theme bg-[var(--gray-50)] flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3">
                <div class="flex items-center gap-2 sm:gap-3 w-full sm:w-auto justify-end">
                    <SecondaryButton
                        @click="close"
                        :disabled="form.processing"
                        class="inline-flex items-center justify-center text-sm px-3 sm:px-4 py-2.5 min-w-[44px] sm:min-w-0 h-10 sm:h-auto"
                    >
                        <ion-icon name="close" class="w-5 h-5 sm:w-4 sm:h-4 sm:mr-2"></ion-icon>
                        <span class="hidden sm:inline">Cancelar</span>
                    </SecondaryButton>
                    <PrimaryButton
                        @click="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center justify-center text-sm px-3 sm:px-4 py-2.5 min-w-[44px] sm:min-w-0 h-10 sm:h-auto"
                    >
                        <ion-icon name="checkmark" class="w-5 h-5 sm:w-4 sm:h-4 sm:mr-2"></ion-icon>
                        <span class="hidden sm:inline">
                            <span v-if="form.processing">Salvando...</span>
                            <span v-else>Salvar Alterações</span>
                        </span>
                    </PrimaryButton>
                </div>
            </div>
        </div>
    </Modal>
</template>

