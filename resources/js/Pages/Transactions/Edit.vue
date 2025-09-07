<template>
    <AppLayout :title="`Editar: ${transaction.description}`">
        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <!-- Breadcrumb Global -->
                <Breadcrumb :items="breadcrumbItems" />
                
                <div class="mt-8">
                <!-- Status da Transação -->
                <div class="mb-6 card overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-8">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div 
                                    class="w-12 h-12 rounded-full flex items-center justify-center text-white text-xl"
                                    :style="{ backgroundColor: transaction.category?.color || '#6B7280' }"
                                >
                                    {{ transaction.category?.icon || '💰' }}
                                </div>
                                <div>
                                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                        {{ transaction.description }}
                                    </h3>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ transaction.category?.name }}
                                    </p>
                                </div>
                            </div>
                            <span 
                                class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                                :class="getStatusClass(transaction.status)"
                            >
                                {{ getStatusText(transaction.status) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Formulário de Edição -->
                <div class="card overflow-hidden shadow-sm sm:rounded-lg">
                    <form @submit.prevent="submit" class="p-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Descrição -->
                            <div class="md:col-span-2">
                                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Descrição *
                                </label>
                                <input
                                    id="description"
                                    v-model="form.description"
                                    type="text"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                    :class="{ 'border-red-500': form.errors.description }"
                                    placeholder="Ex: Supermercado, Salário, etc."
                                >
                                <div v-if="form.errors.description" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.description }}
                                </div>
                            </div>

                            <!-- Valor -->
                            <div>
                                <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Valor *
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-gray-500 dark:text-gray-400 sm:text-sm">R$</span>
                                    </div>
                                    <input
                                        id="amount"
                                        v-model="form.amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        class="w-full pl-8 pr-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md focus:border-indigo-500 focus:ring-indigo-500"
                                        :class="{ 'border-red-500': form.errors.amount }"
                                        placeholder="0,00"
                                    >
                                </div>
                                <div v-if="form.errors.amount" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.amount }}
                                </div>
                            </div>

                            <!-- Data -->
                            <div>
                                <label for="date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Data *
                                </label>
                                <input
                                    id="date"
                                    v-model="form.date"
                                    type="date"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                    :class="{ 'border-red-500': form.errors.date }"
                                >
                                <div v-if="form.errors.date" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.date }}
                                </div>
                            </div>

                            <!-- Tipo -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Tipo *
                                </label>
                                <div class="grid grid-cols-2 gap-4">
                                    <label class="relative">
                                        <input
                                            v-model="form.type"
                                            type="radio"
                                            value="income"
                                            class="sr-only"
                                        >
                                        <div 
                                            class="p-4 border-2 rounded-lg cursor-pointer transition-colors"
                                            :class="form.type === 'income' ? 'border-green-500 bg-green-50 dark:bg-green-900' : 'border-gray-300 dark:border-gray-600'"
                                        >
                                            <div class="flex items-center justify-center">
                                                <span class="text-2xl mr-2">💰</span>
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
                                        >
                                        <div 
                                            class="p-4 border-2 rounded-lg cursor-pointer transition-colors"
                                            :class="form.type === 'expense' ? 'border-red-500 bg-red-50 dark:bg-red-900' : 'border-gray-300 dark:border-gray-600'"
                                        >
                                            <div class="flex items-center justify-center">
                                                <span class="text-2xl mr-2">💸</span>
                                                <span class="font-medium text-red-700 dark:text-red-300">Despesa</span>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                                <div v-if="form.errors.type" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.type }}
                                </div>
                            </div>

                            <!-- Categoria -->
                            <div>
                                <label for="category_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Categoria *
                                </label>
                                <select
                                    id="category_id"
                                    v-model="form.category_id"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                    :class="{ 'border-red-500': form.errors.category_id }"
                                >
                                    <option value="">Selecione uma categoria</option>
                                    <optgroup 
                                        v-if="categories.income" 
                                        label="Receitas"
                                    >
                                        <option 
                                            v-for="category in categories.income" 
                                            :key="category.id" 
                                            :value="category.id"
                                        >
                                            {{ category.icon }} {{ category.name }}
                                        </option>
                                    </optgroup>
                                    <optgroup 
                                        v-if="categories.expense" 
                                        label="Despesas"
                                    >
                                        <option 
                                            v-for="category in categories.expense" 
                                            :key="category.id" 
                                            :value="category.id"
                                        >
                                            {{ category.icon }} {{ category.name }}
                                        </option>
                                    </optgroup>
                                </select>
                                <div v-if="form.errors.category_id" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.category_id }}
                                </div>
                            </div>

                            <!-- Observações -->
                            <div class="md:col-span-2">
                                <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Observações
                                </label>
                                <textarea
                                    id="notes"
                                    v-model="form.notes"
                                    rows="3"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                    :class="{ 'border-red-500': form.errors.notes }"
                                    placeholder="Informações adicionais sobre a transação..."
                                ></textarea>
                                <div v-if="form.errors.notes" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.notes }}
                                </div>
                            </div>
                        </div>

                        <!-- Botões -->
                        <div class="mt-8 flex justify-end space-x-4">
                            <Link
                                :href="route('transactions.show', transaction.id)"
                                class="btn-secondary"
                            >
                                Cancelar
                            </Link>
                            <button
                                type="submit"
                                class="btn-primary"
                                :disabled="form.processing"
                            >
                                <svg v-if="form.processing" class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                {{ form.processing ? 'Salvando...' : 'Salvar Alterações' }}
                            </button>
                        </div>
                    </form>
                </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Breadcrumb from '@/Components/Breadcrumb.vue'

const props = defineProps({
    transaction: Object,
    categories: Object,
    form: Object,
})

const breadcrumbItems = computed(() => [
    {
        label: 'Dashboard',
        url: route('dashboard'),
        icon: 'home'
    },
    {
        label: 'Transações',
        url: route('transactions.index'),
        icon: 'transactions'
    },
    {
        label: 'Editar',
        url: '#',
        icon: 'transactions'
    }
])

const form = useForm({
    description: props.form.description,
    amount: props.form.amount,
    type: props.form.type,
    category_id: props.form.category_id,
    date: props.form.date,
    notes: props.form.notes,
})

const submit = () => {
    form.put(route('transactions.update', props.transaction.id))
}

const getStatusClass = (status) => {
    const classes = {
        pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
        approved: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
        rejected: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
    }
    return classes[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-300'
}

const getStatusText = (status) => {
    const texts = {
        pending: 'Pendente',
        approved: 'Aprovado',
        rejected: 'Rejeitado',
    }
    return texts[status] || status
}
</script>


