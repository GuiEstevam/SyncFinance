<template>
    <form ref="root" class="w-[34rem] max-w-full bg-surface" novalidate :aria-labelledby="titleId" @submit.prevent="submit">
        <div class="flex items-center gap-3 border-b border-theme px-4 py-3 sm:px-6">
            <h2 :id="titleId" class="min-w-0 flex-1 text-xl font-bold text-surface">{{ goal ? 'Editar meta' : 'Nova meta' }}</h2>
            <button type="button" class="icon-btn" aria-label="Fechar" @click="emit('close')">
                <ion-icon name="close" class="h-6 w-6" aria-hidden="true"></ion-icon>
            </button>
        </div>

        <div class="space-y-5 px-4 py-5 sm:px-6">
            <div>
                <InputLabel :for="`${uid}-name`" value="Nome" />
                <TextInput
                    :id="`${uid}-name`"
                    v-model="form.name"
                    type="text"
                    maxlength="255"
                    required
                    :autofocus="!goal"
                    class="mt-1 block min-h-[44px] w-full"
                    placeholder="Ex.: Reserva de emergência"
                />
                <InputError :message="form.errors.name" class="mt-2" />
            </div>

            <div>
                <InputLabel :for="`${uid}-target_amount`" value="Quanto quer juntar" />
                <CurrencyInput :id="`${uid}-target_amount`" v-model="form.target_amount" large required />
                <InputError :message="form.errors.target_amount" class="mt-2" />
            </div>

            <div>
                <InputLabel :for="`${uid}-target_date`" value="Prazo (opcional)" />
                <TextInput
                    :id="`${uid}-target_date`"
                    v-model="form.target_date"
                    type="date"
                    :min="goal ? undefined : toDateInputValue()"
                    class="mt-1 block min-h-[44px] w-full"
                />
                <InputError :message="form.errors.target_date" class="mt-2" />
            </div>

            <div v-if="goal">
                <InputLabel :for="`${uid}-status`" value="Situação" />
                <select :id="`${uid}-status`" v-model="form.status" class="input-theme mt-1 block min-h-[44px] w-full">
                    <option value="active">Ativa</option>
                    <option value="paused">Pausada</option>
                    <option value="completed">Concluída</option>
                    <option value="cancelled">Cancelada</option>
                </select>
                <InputError :message="form.errors.status" class="mt-2" />
            </div>

            <div>
                <button
                    type="button"
                    class="focus-ring flex min-h-[56px] w-full items-center gap-3 rounded-lg border border-theme px-3 text-left"
                    :aria-expanded="showIcons"
                    :aria-controls="`${uid}-icons`"
                    @click="showIcons = !showIcons"
                >
                    <ion-icon :name="storedIconName(form.icon, 'flag-outline')" class="h-6 w-6 shrink-0" :style="{ color: goal?.color || 'var(--primary)' }" aria-hidden="true"></ion-icon>
                    <span class="flex-1 text-sm font-semibold text-surface">Ícone</span>
                    <span class="text-sm text-secondary">{{ showIcons ? 'Fechar' : 'Trocar' }}</span>
                </button>
                <IconSelector v-if="showIcons" :id="`${uid}-icons`" v-model="form.icon" class="mt-3" />
                <InputError :message="form.errors.icon" class="mt-2" />
            </div>

            <button v-if="!showMore" type="button" class="link-theme focus-ring inline-flex min-h-[44px] items-center gap-2 text-sm" @click="showMore = true">
                <ion-icon name="add-outline" class="h-5 w-5" aria-hidden="true"></ion-icon>
                Prioridade e descrição
            </button>
            <template v-else>
                <fieldset>
                    <legend class="text-sm font-semibold text-surface">Prioridade</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="option in priorities"
                            :key="option.value"
                            type="button"
                            class="date-option"
                            :aria-pressed="form.priority === option.value"
                            @click="form.priority = option.value"
                        >
                            {{ option.label }}
                        </button>
                    </div>
                    <InputError :message="form.errors.priority" class="mt-2" />
                </fieldset>

                <div>
                    <InputLabel :for="`${uid}-description`" value="Descrição (opcional)" />
                    <textarea
                        :id="`${uid}-description`"
                        v-model="form.description"
                        rows="3"
                        :maxlength="MAX_DESCRIPTION_LENGTH"
                        class="input-theme mt-1 block w-full"
                    ></textarea>
                    <InputError :message="form.errors.description" class="mt-2" />
                </div>
            </template>
        </div>

        <div class="flex gap-3 border-t border-theme bg-[var(--gray-50)] px-4 py-3 sm:justify-end sm:px-6">
            <SecondaryButton :disabled="form.processing" @click="emit('close')">Cancelar</SecondaryButton>
            <PrimaryButton :disabled="form.processing" class="flex-1 sm:flex-none">{{ submitLabel }}</PrimaryButton>
        </div>
    </form>
</template>

<script setup>
import { computed, nextTick, ref, useId, inject } from 'vue';
import { MODAL_TITLE_ID } from '@/Components/Modal.vue';
import { useForm } from '@inertiajs/vue3';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import IconSelector from '@/Components/IconSelector.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { toDateInputValue } from '@/utils/formatters';
import { outlineIconName } from '@/utils/iconHelper';
import { storedIconName } from '@/icons';

const props = defineProps({
    /** Meta em edição; null para criar */
    goal: {
        type: Object,
        default: null,
    },
});

/** `saved` leva a meta gravada */
const emit = defineEmits(['close', 'saved']);

const MAX_DESCRIPTION_LENGTH = 1000;

const priorities = [
    { value: 'low', label: 'Baixa' },
    { value: 'medium', label: 'Média' },
    { value: 'high', label: 'Alta' },
];

const uid = useId();
// Dentro de um modal, o título usa o id que nomeia o dialog
const titleId = inject(MODAL_TITLE_ID, `${uid}-title`);
const root = ref(null);

const form = useForm({
    name: props.goal?.name || '',
    target_amount: props.goal?.target_amount ?? '',
    target_date: toDateInputValue(props.goal?.target_date ?? null),
    ...(props.goal ? { status: props.goal.status || 'active' } : {}),
    icon: outlineIconName(props.goal?.icon) ? props.goal.icon : 'ion-flag-outline',
    priority: props.goal?.priority || 'medium',
    description: props.goal?.description || '',
});

const showIcons = ref(false);
// Na edição, o que foge do padrão já aparece aberto
const showMore = ref(form.priority !== 'medium' || Boolean(form.description));

const submitLabel = computed(() => {
    if (form.processing) return 'Salvando...';
    return props.goal ? 'Salvar alterações' : 'Criar meta';
});

const focusFirstError = async (errors) => {
    if (errors.priority || errors.description) showMore.value = true;
    await nextTick();
    const field = ['name', 'target_amount', 'target_date', 'status', 'description'].find((name) => errors[name]);
    if (field) root.value?.querySelector(`[id="${uid}-${field}"]`)?.focus();
};

const submit = () => {
    if (form.processing) return;

    const options = {
        preserveScroll: true,
        onSuccess: (page) => {
            window.showToast(props.goal ? 'Meta atualizada com sucesso!' : 'Meta criada com sucesso!', 'success');
            emit('saved', props.goal ? page.props.flash?.updatedGoal : page.props.flash?.newGoal);
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast('Confira os campos destacados.', 'error');
            focusFirstError(errors);
        },
    };

    if (props.goal) {
        form.put(route('goals.update', props.goal.id), options);
    } else {
        form.post(route('goals.store'), options);
    }
};
</script>
