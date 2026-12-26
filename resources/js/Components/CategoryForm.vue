<script setup>
import { ref, computed } from 'vue';
import ColorSelector from '@/Components/ColorSelector.vue';
import IconSelector from '@/Components/IconSelector.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    isEditing: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['submit', 'update:form']);

const currentTab = ref('basic');

const tabs = [
    {
        id: 'basic',
        label: 'Informações Básicas',
        icon: 'ion-document-text',
    },
    {
        id: 'appearance',
        label: 'Aparência',
        icon: 'ion-color-palette',
    },
    {
        id: 'details',
        label: 'Detalhes',
        icon: 'ion-list',
    },
];

const breadcrumbItems = computed(() => {
    const baseItems = [
        {
            label: 'Dashboard',
            url: route('dashboard'),
            icon: 'home'
        },
        {
            label: 'Categorias',
            url: route('categories.index'),
            icon: 'categories'
        }
    ];

    if (props.isEditing) {
        baseItems.push({
            label: 'Editar Categoria',
            url: '#',
            icon: null
        });
    } else {
        baseItems.push({
            label: 'Nova Categoria',
            url: '#',
            icon: null
        });
    }

    return baseItems;
});

const nextTab = () => {
    const currentIndex = tabs.findIndex(tab => tab.id === currentTab.value);
    if (currentIndex < tabs.length - 1) {
        currentTab.value = tabs[currentIndex + 1].id;
    }
};

const prevTab = () => {
    const currentIndex = tabs.findIndex(tab => tab.id === currentTab.value);
    if (currentIndex > 0) {
        currentTab.value = tabs[currentIndex - 1].id;
    }
};

const handleSubmit = (event) => {
    event.preventDefault();
    emit('submit');
};

const updateForm = (field, value) => {
    emit('update:form', { ...props.form, [field]: value });
};
</script>

<template>
    <form @submit="handleSubmit" class="space-y-8">
        <!-- Breadcrumb Global -->
        <Breadcrumb :items="breadcrumbItems" />

        <!-- Container Principal com Abas -->
        <div class="card rounded-lg overflow-hidden">
            <!-- Cabeçalho das Abas -->
            <div class="px-6 py-4 border-b" style="background: var(--background); border-color: var(--border)">
                <div class="flex items-center justify-between">
                    <div class="flex items-center justify-center flex-1">
                        <div class="flex items-center space-x-1 p-1 rounded-lg shadow-sm" style="background: var(--surface)">
                            <button
                                v-for="tab in tabs"
                                :key="tab.id"
                                type="button"
                                @click="currentTab = tab.id"
                                :class="[
                                    'flex items-center space-x-2 px-6 py-3 rounded-md font-medium text-sm transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2',
                                    currentTab === tab.id 
                                        ? 'shadow-sm border' 
                                        : ''
                                ]"
                                :style="currentTab === tab.id 
                                    ? 'background: var(--gradient-primary); color: var(--surface); border-color: var(--primary)' 
                                    : 'color: var(--text-secondary)'"
                            >
                                <ion-icon v-if="tab.icon && tab.icon.startsWith('ion-')" :name="tab.icon.replace('ion-', '')" class="w-5 h-5"></ion-icon>
                                <span v-else class="text-lg">{{ tab.icon }}</span>
                                <span>{{ tab.label }}</span>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Botão Voltar ao Início (só aparece quando não está na primeira aba) -->
                    <button
                        v-if="currentTab !== 'basic'"
                        type="button"
                        @click="currentTab = 'basic'"
                        class="ml-4 inline-flex items-center px-4 py-2 border rounded-md font-medium text-sm focus:outline-none focus:ring-2 focus:ring-offset-2 transition duration-150 ease-in-out"
                        style="background: var(--gradient-surface); border-color: var(--border); color: var(--text)"
                    >
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                        Voltar ao Início
                    </button>
                </div>
                
                <!-- Progresso das Abas -->
                <div class="mt-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium" style="color: var(--text)">Progresso</span>
                        <span class="text-sm" style="color: var(--text-secondary)">
                            {{ tabs.findIndex(tab => tab.id === currentTab) + 1 }} de {{ tabs.length }}
                        </span>
                    </div>
                    <div class="w-full rounded-full h-2" style="background: var(--border)">
                        <div 
                            class="h-2 rounded-full transition-all duration-300"
                            :style="{ 
                                width: ((tabs.findIndex(tab => tab.id === currentTab) + 1) / tabs.length) * 100 + '%',
                                background: 'var(--gradient-primary)'
                            }"
                        ></div>
                    </div>
                </div>
            </div>

            <!-- Conteúdo das Abas -->
            <div class="p-6" style="background: var(--surface); color: var(--text)">
                <div class="min-h-[400px]">
                    <!-- Aba: Informações Básicas -->
                    <div v-if="currentTab === 'basic'" class="space-y-6">
                        <div>
                            <InputLabel for="name" value="Nome da Categoria" />
                            <TextInput
                                id="name"
                                v-model="form.name"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="Ex: Alimentação, Salário, Lazer..."
                                required
                            />
                            <InputError class="mt-2" :message="form.errors.name" />
                        </div>

                        <div>
                            <InputLabel for="type" value="Tipo da Categoria" />
                            <div class="mt-2 grid grid-cols-2 gap-4">
                                <label class="relative">
                                    <input
                                        type="radio"
                                        v-model="form.type"
                                        value="income"
                                        class="sr-only"
                                    />
                                    <div :class="[
                                        'p-4 border-2 rounded-lg cursor-pointer transition-all duration-200',
                                        form.type === 'income' 
                                            ? 'border-green-500' 
                                            : ''
                                    ]" :style="form.type === 'income' 
                                        ? 'background: rgba(16, 185, 129, 0.1); border-color: var(--success)' 
                                        : 'border-color: var(--border); background: var(--surface)'">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center mr-3">
                                                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                                </svg>
                                            </div>
                                            <div>
                                                <div class="font-medium" style="color: var(--text)">Receita</div>
                                                <div class="text-sm" style="color: var(--text-secondary)">Dinheiro que entra</div>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                                <label class="relative">
                                    <input
                                        type="radio"
                                        v-model="form.type"
                                        value="expense"
                                        class="sr-only"
                                    />
                                    <div :class="[
                                        'p-4 border-2 rounded-lg cursor-pointer transition-all duration-200',
                                        form.type === 'expense' 
                                            ? 'border-red-500' 
                                            : ''
                                    ]" :style="form.type === 'expense' 
                                        ? 'background: rgba(239, 68, 68, 0.1); border-color: var(--error)' 
                                        : 'border-color: var(--border); background: var(--surface)'">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center mr-3">
                                                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0-2.08-.402-2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                                </svg>
                                            </div>
                                            <div>
                                                <div class="font-medium" style="color: var(--text)">Despesa</div>
                                                <div class="text-sm" style="color: var(--text-secondary)">Dinheiro que sai</div>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <InputError class="mt-2" :message="form.errors.type" />
                        </div>
                    </div>

                    <!-- Aba: Aparência -->
                    <div v-if="currentTab === 'appearance'" class="space-y-6">
                        <div>
                            <InputLabel value="Cor da Categoria" />
                            <ColorSelector 
                                v-model="form.color"
                                class="mt-2"
                            />
                            <InputError class="mt-2" :message="form.errors.color" />
                        </div>

                        <div>
                            <InputLabel value="Ícone da Categoria" />
                            <IconSelector 
                                v-model="form.icon"
                                :type="form.type"
                                class="mt-2"
                            />
                            <InputError class="mt-2" :message="form.errors.icon" />
                        </div>
                    </div>

                    <!-- Aba: Detalhes -->
                    <div v-if="currentTab === 'details'" class="space-y-6">
                        <div>
                            <InputLabel for="description" value="Descrição (Opcional)" />
                            <textarea
                                id="description"
                                v-model="form.description"
                                rows="4"
                                class="mt-1 block w-full rounded-md shadow-sm"
                                style="border-color: var(--border); background: var(--surface); color: var(--text)"
                                placeholder="Descreva quando usar esta categoria..."
                            ></textarea>
                            <p class="mt-2 text-sm" style="color: var(--text-secondary)">
                                Esta descrição ajudará você e seu parceiro a entender melhor quando usar esta categoria.
                            </p>
                            <InputError class="mt-2" :message="form.errors.description" />
                        </div>
                    </div>
                </div>

                <!-- Navegação entre Abas -->
                <div class="flex items-center justify-between mt-6 pt-6" style="border-color: var(--border)">
                    <button
                        v-if="currentTab !== 'basic'"
                        type="button"
                        @click="prevTab"
                        class="btn-secondary"
                    >
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                        Anterior
                    </button>
                    <div v-else></div>

                    <button
                        v-if="currentTab !== 'details'"
                        type="button"
                        @click="nextTab"
                        class="btn-primary"
                    >
                        Próximo
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>
                    <div v-else></div>
                </div>
            </div>
        </div>

        <!-- Preview da Categoria -->
        <div class="card rounded-lg p-6">
            <h3 class="text-lg font-semibold mb-4 flex items-center" style="color: var(--text)">
                <span class="text-2xl mr-3">👁️</span>
                Prévia da Categoria
            </h3>
            <div class="flex items-center space-x-4 p-4 rounded-lg border" style="background: var(--surface); border-color: var(--border)">
                <div 
                    class="w-12 h-12 rounded-lg flex items-center justify-center text-2xl"
                    :style="{ backgroundColor: form.color + '20' }"
                >
                    <span v-if="form.icon">{{ form.icon }}</span>
                    <span v-else>📁</span>
                </div>
                <div class="flex-1">
                    <h4 class="font-medium" style="color: var(--text)">
                        {{ form.name || 'Nome da categoria' }}
                    </h4>
                    <div class="flex items-center space-x-2 mt-1">
                        <span 
                            class="px-2 py-1 rounded-full text-xs font-medium"
                            :style="{
                                backgroundColor: form.type === 'income' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)',
                                color: form.type === 'income' ? 'var(--success)' : 'var(--error)',
                                border: `1px solid ${form.type === 'income' ? 'rgba(16, 185, 129, 0.2)' : 'rgba(239, 68, 68, 0.2)'}`
                            }"
                        >
                            {{ form.type === 'income' ? 'Receita' : 'Despesa' }}
                        </span>
                        <span 
                            class="px-2 py-1 rounded-full text-xs font-medium"
                            style="background-color: rgba(59, 130, 246, 0.1); color: var(--info); border: 1px solid rgba(59, 130, 246, 0.2)"
                        >
                            Personalizada
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botões de Ação -->
        <div class="flex items-center justify-between pt-6" style="border-color: var(--border)">
            <!-- Botão Cancelar -->
            <button
                type="button"
                @click="$inertia.visit(route('categories.index'))"
                class="btn-secondary"
            >
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                Cancelar
            </button>

            <!-- Botão de Envio -->
            <button
                type="submit"
                :disabled="form.processing"
                @click="handleSubmit"
                class="btn-success disabled:opacity-50"
            >
                <svg v-if="form.processing" class="animate-spin -ml-1 mr-3 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <svg v-else class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                {{ isEditing ? 'Atualizar Categoria' : 'Criar Categoria' }}
            </button>
        </div>
    </form>
</template>