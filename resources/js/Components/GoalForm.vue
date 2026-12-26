<script setup>
import { ref, computed } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import ColorSelector from '@/Components/ColorSelector.vue';
import IconSelector from '@/Components/IconSelector.vue';
import { toDateInputValue } from '@/utils/formatters';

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

const emit = defineEmits(['update:form']);

const MAX_DESCRIPTION_LENGTH = 1000;

const updateField = (field, value) => {
    emit('update:form', { ...props.form, [field]: value });
};

const descriptionLength = computed(() => {
    return (props.form.description || '').length;
});

const remainingChars = computed(() => {
    return MAX_DESCRIPTION_LENGTH - descriptionLength.value;
});

const handleDescriptionInput = (event) => {
    const value = event.target.value;
    if (value.length <= MAX_DESCRIPTION_LENGTH) {
        updateField('description', value);
    } else {
        // Limitar ao máximo
        updateField('description', value.substring(0, MAX_DESCRIPTION_LENGTH));
        event.target.value = value.substring(0, MAX_DESCRIPTION_LENGTH);
    }
};
</script>

<template>
    <div class="space-y-6">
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
                autofocus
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
                rows="3"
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
        </div>

        <!-- Valor Alvo e Data Alvo -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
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
                    :min="toDateInputValue()"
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
            <div class="mt-2 grid grid-cols-3 gap-4">
                <label class="relative">
                    <input
                        v-model="form.priority"
                        type="radio"
                        value="low"
                        class="sr-only"
                    />
                    <div
                        class="p-4 border-2 rounded-lg cursor-pointer transition-colors text-center priority-option"
                        :class="form.priority === 'low' ? 'priority-low-selected border-theme' : 'priority-low border-theme'"
                    >
                        <div class="font-medium text-surface">Baixa</div>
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
                        class="p-4 border-2 rounded-lg cursor-pointer transition-colors text-center priority-option"
                        :class="form.priority === 'medium' ? 'priority-medium-selected border-warning' : 'priority-medium border-theme'"
                    >
                        <div class="font-medium text-surface">Média</div>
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
                        class="p-4 border-2 rounded-lg cursor-pointer transition-colors text-center priority-option"
                        :class="form.priority === 'high' ? 'priority-high-selected border-error' : 'priority-high border-theme'"
                    >
                        <div class="font-medium text-surface">Alta</div>
                    </div>
                </label>
            </div>
            <InputError :message="form.errors.priority" class="mt-2" />
        </div>

        <!-- Cor e Ícone -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <ColorSelector
                    v-model="form.color"
                    class="mt-2"
                />
                <InputError :message="form.errors.color" class="mt-2" />
            </div>

            <div>
                <IconSelector
                    v-model="form.icon"
                    class="mt-2"
                />
                <InputError :message="form.errors.icon" class="mt-2" />
            </div>
        </div>

        <!-- Status (apenas na edição) -->
        <div v-if="isEditing">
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
</template>
