<template>
    <div class="relative mt-1">
        <span
            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 font-semibold text-secondary"
            :class="large ? 'text-lg' : 'text-base'"
            aria-hidden="true"
        >R$</span>
        <input
            v-bind="$attrs"
            ref="input"
            :value="display"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            placeholder="0,00"
            class="input-theme block w-full tabular-nums"
            :class="large ? 'min-h-[56px] pl-12 text-2xl font-bold' : 'min-h-[44px] pl-11'"
            @input="onInput"
            @paste="onPaste"
            @focus="caretToEnd"
            @click="caretToEnd"
        />
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { formatCurrencyNumber } from '@/utils/formatters';

/**
 * Campo de valor em reais: os números entram pelos centavos (1 → 0,01 → 0,12 → 1,23).
 * O v-model continua no formato do servidor: "1234.56", ou vazio quando é zero.
 */
defineOptions({ inheritAttrs: false });

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    large: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

// 99.999.999,99 é o máximo das colunas decimal(10,2)
const MAX_DIGITS = 10;

const input = ref(null);

const toCents = (value) => Math.round((Number(value) || 0) * 100);
const format = (cents) => (cents ? formatCurrencyNumber(cents / 100) : '');
const display = computed(() => format(toCents(props.modelValue)));

const caretToEnd = () => {
    const field = input.value;
    // Uma seleção feita pela pessoa fica como está
    if (field.selectionStart !== field.selectionEnd) return;
    field.setSelectionRange(field.value.length, field.value.length);
};

const setCents = (cents) => {
    emit('update:modelValue', cents ? (cents / 100).toFixed(2) : '');
    // Direto no campo: se o valor não mudou (ex.: digitou uma letra), o Vue não redesenha
    input.value.value = format(cents);
    input.value.setSelectionRange(input.value.value.length, input.value.value.length);
};

const digitsToCents = (text) => Number(text.replace(/\D/g, '').replace(/^0+/, '').slice(0, MAX_DIGITS));

const onInput = (event) => setCents(digitsToCents(event.target.value));

// Valor colado vem em reais: "1.234,5", "1234.50" e "1234" não passam pelos centavos
const onPaste = (event) => {
    event.preventDefault();
    const text = event.clipboardData.getData('text').replace(/[^\d.,]/g, '');
    if (!/\d/.test(text)) return;
    const [, whole, decimals = ''] = text.match(/^(.*?)(?:[.,](\d{1,2}))?$/);
    setCents(digitsToCents(whole.replace(/\D/g, '') + decimals.padEnd(2, '0')));
};
</script>
