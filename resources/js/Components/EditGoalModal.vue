<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from './Modal.vue';
import InputLabel from './InputLabel.vue';
import TextInput from './TextInput.vue';
import InputError from './InputError.vue';
import ColorSelector from './ColorSelector.vue';
import IconSelector from './IconSelector.vue';
import PrimaryButton from './PrimaryButton.vue';
import SecondaryButton from './SecondaryButton.vue';
import { goalIconName } from '@/utils/iconHelper';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    goal: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close', 'updated']);

const MAX_DESCRIPTION_LENGTH = 1000;
const DESCRIPTION_PREVIEW_LENGTH = 200;

const form = useForm({
    name: props.goal.name || '',
    description: props.goal.description || '',
    target_amount: props.goal.target_amount || '',
    target_date: props.goal.target_date || '',
    status: props.goal.status || 'active',
    priority: props.goal.priority || 'medium',
    color: props.goal.color || '#10B981',
    icon: props.goal.icon || 'ion-bookmark',
});

const showFullDescription = ref(false);

const descriptionLength = computed(() => {
    return (form.description || '').length;
});

const remainingChars = computed(() => {
    return MAX_DESCRIPTION_LENGTH - descriptionLength.value;
});

const shouldTruncateDescription = computed(() => {
    return form.description && form.description.length > DESCRIPTION_PREVIEW_LENGTH;
});

const displayedDescription = computed(() => {
    if (!form.description) return '';
    if (!shouldTruncateDescription.value || showFullDescription.value) {
        return form.description;
    }
    return form.description.substring(0, DESCRIPTION_PREVIEW_LENGTH) + '...';
});

const handleDescriptionInput = (event) => {
    const value = event.target.value;
    if (value.length <= MAX_DESCRIPTION_LENGTH) {
        form.description = value;
    } else {
        // Limitar ao máximo
        form.description = value.substring(0, MAX_DESCRIPTION_LENGTH);
        event.target.value = value.substring(0, MAX_DESCRIPTION_LENGTH);
    }
};

const close = () => {
    emit('close');
    form.reset();
    form.clearErrors();
    showFullDescription.value = false;
};

const submit = () => {
    form.put(route('goals.update', props.goal.id), {
        preserveScroll: true,
        onSuccess: (page) => {
            window.showToast('Meta atualizada com sucesso!', 'success');
            close();
            // Emitir evento com a meta atualizada
            // Tenta pegar da flash message primeiro, senão busca na lista
            const updatedGoal = page.props.flash?.updatedGoal || 
                              (page.props.goals && page.props.goals.length > 0 
                                  ? page.props.goals.find(g => g.id === props.goal.id) 
                                  : null);
            if (updatedGoal) {
                emit('updated', updatedGoal);
            } else {
                emit('updated');
            }
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Erro ao atualizar meta', 'error');
        },
    });
};

// Watch for show changes to reset form with goal data
watch(() => props.show, (newValue) => {
    if (newValue && props.goal) {
        form.name = props.goal.name || '';
        form.description = props.goal.description || '';
        form.target_amount = props.goal.target_amount || '';
        form.target_date = props.goal.target_date || '';
        form.status = props.goal.status || 'active';
        form.priority = props.goal.priority || 'medium';
        form.color = props.goal.color || '#10B981';
        form.icon = props.goal.icon || 'ion-bookmark';
        form.clearErrors();
        showFullDescription.value = false;
    }
});
</script>

<template>
    <Modal :show="show" :max-width="'wide'" @close="close">
        <div class="bg-surface">
            <!-- Header -->
            <div class="px-4 sm:px-6 py-3 border-b border-theme">
                <div class="flex items-center gap-3 sm:gap-4">
                    <!-- Ícone da Meta -->
                    <div
                        class="w-10 h-10 sm:w-12 sm:h-12 rounded-full flex items-center justify-center flex-shrink-0 goal-icon-container shadow-md"
                        :style="{ '--goal-color': form.color }"
                    >
                        <ion-icon v-if="goalIconName(form.icon)" :name="goalIconName(form.icon)" class="w-5 h-5 sm:w-6 sm:h-6 goal-icon" :style="{ color: form.color }"></ion-icon>
                        <span v-else-if="form.icon" class="text-xl sm:text-2xl">{{ form.icon }}</span>
                        <ion-icon v-else name="bookmark-outline" class="w-5 h-5 sm:w-6 sm:h-6 goal-icon" :style="{ color: form.color }"></ion-icon>
                    </div>
                    
                    <!-- Título -->
                    <h2 class="text-lg sm:text-2xl font-bold text-surface flex-1">
                        Editar Meta Financeira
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
                        <!-- Nome da Meta -->
                        <div>
                            <InputLabel for="name" value="Nome da Meta *" />
                            <TextInput
                                id="name"
                                v-model="form.name"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="Ex: Reserva de Emergência"
                                required
                            />
                            <InputError :message="form.errors.name" class="mt-2" />
                        </div>

                        <!-- Descrição -->
                        <div>
                            <InputLabel for="description" value="Descrição" />
                            <textarea
                                id="description"
                                :value="form.description"
                                @input="handleDescriptionInput"
                                rows="4"
                                :maxlength="MAX_DESCRIPTION_LENGTH"
                                class="mt-1 block w-full rounded-md border-theme bg-surface text-surface focus:border-primary focus:ring-primary"
                                placeholder="Descreva sua meta financeira..."
                            ></textarea>
                            <div class="mt-1 flex items-center justify-between">
                                <InputError :message="form.errors.description" class="mt-0" />
                                <p class="text-xs" :class="remainingChars < 50 ? 'text-warning' : 'text-secondary'">
                                    {{ descriptionLength }} / {{ MAX_DESCRIPTION_LENGTH }} caracteres
                                </p>
                            </div>
                            
                            <!-- Preview da Descrição (se houver texto) -->
                            <div v-if="form.description && shouldTruncateDescription" class="mt-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-theme p-3">
                                <p class="text-xs text-surface leading-relaxed break-words">
                                    {{ displayedDescription }}
                                </p>
                                <button
                                    @click="showFullDescription = !showFullDescription"
                                    class="mt-2 text-xs font-medium text-primary hover:text-primary/80 transition-colors flex items-center gap-1 w-full sm:w-auto"
                                >
                                    <ion-icon :name="showFullDescription ? 'chevron-up-outline' : 'chevron-down-outline'" class="w-3.5 h-3.5"></ion-icon>
                                    {{ showFullDescription ? 'Mostrar menos' : 'Mostrar mais' }}
                                </button>
                            </div>
                        </div>

                        <!-- Valor Alvo e Data Alvo -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="target_amount" value="Valor Alvo (R$) *" />
                                <div class="relative mt-1">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-secondary sm:text-sm">R$</span>
                                    </div>
                                    <TextInput
                                        id="target_amount"
                                        v-model="form.target_amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        class="pl-8 block w-full"
                                        placeholder="0,00"
                                        required
                                    />
                                </div>
                                <InputError :message="form.errors.target_amount" class="mt-2" />
                            </div>

                            <div>
                                <InputLabel for="target_date" value="Data Alvo" />
                                <TextInput
                                    id="target_date"
                                    v-model="form.target_date"
                                    type="date"
                                    class="mt-1 block w-full"
                                    :min="new Date().toISOString().split('T')[0]"
                                />
                                <InputError :message="form.errors.target_date" class="mt-2" />
                                <p class="mt-1 text-xs text-secondary">
                                    Opcional. Deixe em branco para meta sem prazo.
                                </p>
                            </div>
                        </div>

                        <!-- Prioridade -->
                        <div>
                            <InputLabel value="Prioridade *" />
                            <div class="mt-2 grid grid-cols-3 gap-3 sm:gap-4">
                                <label class="relative">
                                    <input
                                        v-model="form.priority"
                                        type="radio"
                                        value="low"
                                        class="sr-only"
                                    />
                                    <div
                                        class="p-3 sm:p-4 border-2 rounded-lg cursor-pointer transition-colors text-center priority-option"
                                        :class="form.priority === 'low' ? 'priority-low-selected border-theme' : 'priority-low border-theme'"
                                    >
                                        <div class="font-medium text-surface text-sm sm:text-base">Baixa</div>
                                    </div>
                                </label>
                                <label class="relative">
                                    <input
                                        v-model="form.priority"
                                        type="radio"
                                        value="medium"
                                        class="sr-only"
                                    />
                                    <div
                                        class="p-3 sm:p-4 border-2 rounded-lg cursor-pointer transition-colors text-center priority-option"
                                        :class="form.priority === 'medium' ? 'priority-medium-selected border-warning' : 'priority-medium border-theme'"
                                    >
                                        <div class="font-medium text-surface text-sm sm:text-base">Média</div>
                                    </div>
                                </label>
                                <label class="relative">
                                    <input
                                        v-model="form.priority"
                                        type="radio"
                                        value="high"
                                        class="sr-only"
                                    />
                                    <div
                                        class="p-3 sm:p-4 border-2 rounded-lg cursor-pointer transition-colors text-center priority-option"
                                        :class="form.priority === 'high' ? 'priority-high-selected border-error' : 'priority-high border-theme'"
                                    >
                                        <div class="font-medium text-surface text-sm sm:text-base">Alta</div>
                                    </div>
                                </label>
                            </div>
                            <InputError :message="form.errors.priority" class="mt-2" />
                        </div>

                        <!-- Status (apenas na edição) -->
                        <div>
                            <InputLabel value="Status *" />
                            <select
                                v-model="form.status"
                                class="mt-1 block w-full rounded-md border-theme bg-surface text-surface focus:border-primary focus:ring-primary"
                            >
                                <option value="active">Ativa</option>
                                <option value="paused">Pausada</option>
                                <option value="completed">Concluída</option>
                                <option value="cancelled">Cancelada</option>
                            </select>
                            <InputError :message="form.errors.status" class="mt-2" />
                        </div>
                    </div>

                    <!-- Coluna 2: Personalização -->
                    <div class="md:col-span-5 space-y-4">
                        <div>
                            <h3 class="text-xs font-bold text-secondary mb-3 uppercase tracking-wide flex items-center gap-2">
                                <ion-icon name="color-palette-outline" class="w-4 h-4"></ion-icon>
                                Personalização
                            </h3>
                            
                            <!-- Cor -->
                            <div class="mb-4">
                                <InputLabel value="Cor *" />
                                <ColorSelector
                                    v-model="form.color"
                                    class="mt-2"
                                />
                                <InputError :message="form.errors.color" class="mt-2" />
                            </div>

                            <!-- Ícone -->
                            <div>
                                <InputLabel value="Ícone *" />
                                <IconSelector
                                    v-model="form.icon"
                                    class="mt-2"
                                />
                                <InputError :message="form.errors.icon" class="mt-2" />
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
                            <span v-if="form.processing">Salvando...</span>
                            <span v-else>Salvar Alterações</span>
                        </span>
                    </PrimaryButton>
                </div>
            </div>
        </div>
    </Modal>
</template>

