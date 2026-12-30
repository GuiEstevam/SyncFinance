<script setup>
import { Link } from '@inertiajs/vue3';
import IconSelector from '@/Components/IconSelector.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import CategoryIcon from '@/Components/CategoryIcon.vue';
import CategoryBadges from '@/Components/CategoryBadges.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    isEditing: {
        type: Boolean,
        default: false,
    },
    isActive: {
        type: Boolean,
        default: true,
    },
    /** Cor da categoria na prévia; quem escolhe é o servidor */
    color: {
        type: String,
        default: null,
    },
});

defineEmits(['submit']);

const types = [
    { value: 'income', label: 'Receita', hint: 'Dinheiro que entra', icon: 'trending-up-outline' },
    { value: 'expense', label: 'Despesa', hint: 'Dinheiro que sai', icon: 'trending-down-outline' },
];
</script>

<template>
    <form class="panel" :aria-busy="form.processing" @submit.prevent="$emit('submit')">
        <div class="space-y-6 p-4 sm:p-5">
            <div>
                <InputLabel for="name" value="Nome" />
                <TextInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="mt-1.5 block min-h-[44px] w-full"
                    placeholder="Ex.: Alimentação, Salário, Lazer"
                    maxlength="255"
                    required
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <fieldset>
                <legend class="text-[13px] font-semibold leading-[18px] text-surface">Tipo</legend>
                <div class="mt-1.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label v-for="type in types" :key="type.value">
                        <input v-model="form.type" type="radio" name="type" :value="type.value" class="sr-only" />
                        <span class="type-option h-full !justify-start" :class="`type-option--${type.value}`">
                            <ion-icon :name="type.icon" class="h-6 w-6 shrink-0" aria-hidden="true"></ion-icon>
                            <span class="min-w-0 flex-1">
                                <span class="block">{{ type.label }}</span>
                                <span class="block text-sm font-medium text-secondary">{{ type.hint }}</span>
                            </span>
                            <ion-icon
                                name="checkmark-circle"
                                class="h-5 w-5 shrink-0"
                                :class="{ invisible: form.type !== type.value }"
                                aria-hidden="true"
                            ></ion-icon>
                        </span>
                    </label>
                </div>
                <p v-if="isEditing" class="mt-2 text-sm text-secondary">
                    O tipo não pode mudar se a categoria já tiver transações.
                </p>
                <InputError class="mt-2" :message="form.errors.type" />
            </fieldset>

            <fieldset>
                <legend class="mb-1.5 text-[13px] font-semibold leading-[18px] text-surface">Ícone</legend>
                <IconSelector v-model="form.icon" />
                <InputError class="mt-2" :message="form.errors.icon" />
            </fieldset>

            <div>
                <InputLabel for="description" value="Descrição (opcional)" />
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="3"
                    maxlength="500"
                    class="input-theme mt-1.5 block w-full"
                    placeholder="Quando usar esta categoria"
                ></textarea>
                <InputError class="mt-2" :message="form.errors.description" />
            </div>
        </div>

        <div class="border-t border-theme p-4 sm:p-5">
            <p class="text-sm font-medium text-secondary">Prévia</p>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <CategoryIcon :icon="form.icon" :color="color" size="sm" />
                <span class="min-w-0 flex-1 break-words text-[15px] font-semibold text-surface">
                    {{ form.name || 'Nome da categoria' }}
                </span>
                <span class="text-sm text-secondary">{{ form.type === 'income' ? 'Receita' : 'Despesa' }}</span>
                <CategoryBadges is-custom :is-active="isActive" />
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-theme p-4 sm:flex-row sm:justify-end sm:p-5">
            <Link :href="route('categories.index')" class="btn-secondary">
                Cancelar
            </Link>
            <button type="submit" class="btn-primary" :disabled="form.processing">
                <ion-icon
                    :name="form.processing ? 'sync-outline' : 'checkmark-outline'"
                    class="h-5 w-5"
                    :class="{ 'animate-spin': form.processing }"
                    aria-hidden="true"
                ></ion-icon>
                {{ form.processing ? 'Salvando...' : isEditing ? 'Salvar categoria' : 'Criar categoria' }}
            </button>
        </div>
    </form>
</template>
