<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from './Modal.vue';
import InputLabel from './InputLabel.vue';
import TextInput from './TextInput.vue';
import InputError from './InputError.vue';
import PrimaryButton from './PrimaryButton.vue';
import SecondaryButton from './SecondaryButton.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    categories: {
        type: Object,
        required: true,
    },
    initialType: {
        type: String,
        default: 'expense',
    },
});

const emit = defineEmits(['close', 'created']);

const MAX_NOTES_LENGTH = 1000;

// <option> só aceita texto: mostra o emoji, nunca o nome do ícone (ion-...).
const optionLabel = ({ icon, name }) => (icon && !icon.startsWith('ion-') ? `${icon} ${name}` : name);

const form = useForm({
    description: '',
    amount: '',
    type: props.initialType,
    category_id: '',
    date: new Date().toISOString().split('T')[0],
    notes: '',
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
    form.date = new Date().toISOString().split('T')[0];
    form.type = props.initialType;
    form.category_id = '';
};

const submit = () => {
    form.post(route('transactions.store'), {
        preserveScroll: true,
        onSuccess: (page) => {
            window.showToast(
                page.props.flash?.success || 'Transação criada com sucesso!',
                'success'
            );
            close();
            const id = page.props.flash?.open_transaction_id;
            if (id) {
                emit('created', { id });
            }
        },
        onError: () => {
            window.showToast('Erro ao criar transação', 'error');
        },
    });
};

// Watch para resetar categoria quando tipo mudar
watch(() => form.type, () => {
    form.category_id = '';
});

// Watch for show changes to reset form
watch(() => props.show, (newValue) => {
    if (newValue) {
        form.reset();
        form.clearErrors();
        form.date = new Date().toISOString().split('T')[0];
        form.type = props.initialType;
        form.category_id = '';
    }
});

// Watch para atualizar tipo quando initialType mudar
watch(() => props.initialType, (newType) => {
    if (props.show) {
        form.type = newType;
        form.category_id = '';
    }
});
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
                        :class="form.type === 'income' ? 'bg-green-500' : 'bg-red-500'"
                    >
                        <ion-icon :name="form.type === 'income' ? 'arrow-up-circle' : 'arrow-down-circle'" class="w-5 h-5 sm:w-6 sm:h-6 text-white"></ion-icon>
                    </div>
                    
                    <!-- Título -->
                    <h2 class="text-lg sm:text-2xl font-bold text-surface flex-1">
                        Criar Nova Transação
                    </h2>
                    
                    <button
                        @click="close"
                        class="text-secondary hover:text-surface transition-colors flex-shrink-0"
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
                                    <div
                                        class="p-4 border-2 rounded-lg cursor-pointer transition-colors text-center"
                                        :class="form.type === 'income' ? 'border-green-500 bg-green-50 dark:bg-green-900/30' : 'border-theme'"
                                    >
                                        <div class="flex items-center justify-center gap-2">
                                            <ion-icon name="arrow-up-circle" class="w-5 h-5 text-green-600 dark:text-green-400"></ion-icon>
                                            <span class="font-medium text-green-700 dark:text-green-300">Receita</span>
                                        </div>
                                    </div>
                                </label>
                                <label class="relative">
                                    <input
                                        v-model="form.type"
                                        type="radio"
                                        value="expense"
                                        class="sr-only"
                                    />
                                    <div
                                        class="p-4 border-2 rounded-lg cursor-pointer transition-colors text-center"
                                        :class="form.type === 'expense' ? 'border-red-500 bg-red-50 dark:bg-red-900/30' : 'border-theme'"
                                    >
                                        <div class="flex items-center justify-center gap-2">
                                            <ion-icon name="arrow-down-circle" class="w-5 h-5 text-red-600 dark:text-red-400"></ion-icon>
                                            <span class="font-medium text-red-700 dark:text-red-300">Despesa</span>
                                        </div>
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
                                class="mt-1 block w-full rounded-md border-theme bg-surface text-surface focus:border-primary focus:ring-primary"
                                :class="{ 'border-red-500': form.errors.category_id }"
                                required
                            >
                                <option value="">Selecione uma categoria</option>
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
                                class="mt-1 block w-full rounded-md border-theme bg-surface text-surface focus:border-primary focus:ring-primary"
                                :class="{ 'border-red-500': form.errors.notes }"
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
                                <div v-if="form.description" class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                    <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Descrição</p>
                                    <p class="text-sm font-semibold text-surface">{{ form.description }}</p>
                                </div>
                                
                                <div v-if="form.amount" class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                    <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Valor</p>
                                    <p class="text-lg font-bold" :class="form.type === 'income' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'">
                                        {{ form.type === 'income' ? '+' : '-' }}R$ {{ form.amount ? parseFloat(form.amount).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '0,00' }}
                                    </p>
                                </div>
                                
                                <div v-if="form.date" class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                    <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Data</p>
                                    <p class="text-sm font-semibold text-surface">{{ form.date ? new Date(form.date).toLocaleDateString('pt-BR') : '-' }}</p>
                                </div>
                                
                                <div v-if="form.category_id" class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme">
                                    <p class="text-xs font-bold text-secondary mb-1 uppercase tracking-wide">Categoria</p>
                                    <p class="text-sm font-semibold text-surface">
                                        {{ 
                                            [...(categories.income || []), ...(categories.expense || [])]
                                                .find(c => c.id == form.category_id)?.name || '-'
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-4 sm:px-6 py-3 border-t border-theme bg-gray-50 dark:bg-gray-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3">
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
                            <span v-if="form.processing">Criando...</span>
                            <span v-else>Criar Transação</span>
                        </span>
                    </PrimaryButton>
                </div>
            </div>
        </div>
    </Modal>
</template>

