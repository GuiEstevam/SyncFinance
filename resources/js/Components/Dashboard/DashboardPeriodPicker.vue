<template>
    <div ref="root" class="flex flex-wrap items-center gap-2" role="group" aria-label="Período dos números" @keydown.esc="closeMenu(true)">
        <div class="relative flex items-center w-full sm:w-auto">
            <button
                v-if="info.month"
                type="button"
                class="icon-btn flex-shrink-0"
                aria-label="Mês anterior"
                @click="goToMonth(-1)"
            >
                <ion-icon name="chevron-back-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            </button>

            <button
                ref="trigger"
                type="button"
                class="focus-ring flex-1 sm:flex-none inline-flex items-center justify-center gap-2 min-h-[44px] px-3 rounded-lg text-lg font-semibold text-surface hover:bg-[var(--gray-100)]"
                aria-controls="dashboard-period-menu"
                :aria-expanded="isOpen"
                @click="toggleMenu"
            >
                <span class="sr-only">Período:</span>
                <span aria-live="polite">{{ title }}</span>
                <ion-icon
                    :name="loading ? 'sync-outline' : 'chevron-down-outline'"
                    class="w-4 h-4 text-secondary"
                    :class="{ 'animate-spin': loading }"
                    aria-hidden="true"
                ></ion-icon>
            </button>

            <button
                v-if="info.month"
                type="button"
                class="icon-btn flex-shrink-0"
                aria-label="Próximo mês"
                :disabled="info.month >= info.current_month"
                @click="goToMonth(1)"
            >
                <ion-icon name="chevron-forward-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
            </button>

            <div
                v-if="isOpen"
                id="dashboard-period-menu"
                class="absolute left-0 top-full z-30 mt-2 w-full sm:w-72 rounded-xl border border-theme bg-surface p-2 shadow-lg"
            >
                <button
                    v-for="option in options"
                    :key="option.period"
                    type="button"
                    class="focus-ring flex w-full items-center justify-between min-h-[44px] px-3 rounded-lg text-left text-sm font-medium text-surface hover:bg-[var(--gray-100)]"
                    :aria-pressed="isSelected(option.period)"
                    @click="select({ period: option.period })"
                >
                    {{ option.label }}
                    <ion-icon v-if="isSelected(option.period)" name="checkmark-outline" class="w-5 h-5 text-primary" aria-hidden="true"></ion-icon>
                </button>

                <form class="mt-2 border-t border-theme px-3 pb-2 pt-3" @submit.prevent="applyDates">
                    <p class="mb-2 text-sm font-semibold text-surface">Escolher datas</p>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="min-w-0 text-xs text-secondary">
                            De
                            <input v-model="startDate" type="date" required class="input-theme mt-1 block w-full min-h-[44px] px-2 text-sm" />
                        </label>
                        <label class="min-w-0 text-xs text-secondary">
                            Até
                            <input v-model="endDate" type="date" required class="input-theme mt-1 block w-full min-h-[44px] px-2 text-sm" />
                        </label>
                    </div>
                    <p v-if="dateError" role="alert" class="mt-2 text-[13px] font-medium text-error">{{ dateError }}</p>
                    <button type="submit" class="btn-primary mt-3 w-full">Aplicar</button>
                </form>
            </div>
        </div>

        <span v-if="title !== info.description" class="text-sm text-secondary">{{ info.description }}</span>

        <button
            v-if="info.month !== info.current_month"
            type="button"
            class="link-theme focus-ring min-h-[44px] px-2 text-sm"
            @click="backToCurrent"
        >
            Voltar para este mês
        </button>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    /** periodInfo do servidor: description, start_date e end_date (d/m/Y), month (Y-m ou null), current_month */
    info: {
        type: Object,
        required: true,
    },
    period: {
        type: String,
        default: 'current',
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

/** Parâmetros para a URL do Início: { period, start_date?, end_date? } */
const emit = defineEmits(['change']);

const options = [
    { period: 'current', label: 'Este mês' },
    { period: 'last3', label: 'Últimos 3 meses' },
    { period: 'last6', label: 'Últimos 6 meses' },
    { period: 'year', label: 'Este ano' },
];

const root = ref(null);
const trigger = ref(null);
const isOpen = ref(false);
const startDate = ref('');
const endDate = ref('');
const dateError = ref('');

const title = computed(() => {
    const option = options.find(({ period }) => period === props.period);
    return props.info.month || !option ? props.info.description : option.label;
});

const isSelected = (period) =>
    period === 'current' ? props.info.month === props.info.current_month : period === props.period;

const toInputDate = (date) => date.split('/').reverse().join('-');

const closeMenu = (returnFocus = false) => {
    if (!isOpen.value) return;
    isOpen.value = false;
    if (returnFocus) trigger.value?.focus();
};

const toggleMenu = () => {
    if (isOpen.value) return closeMenu();
    startDate.value = toInputDate(props.info.start_date);
    endDate.value = toInputDate(props.info.end_date);
    dateError.value = '';
    isOpen.value = true;
};

const select = (params) => {
    closeMenu(true);
    // Sem desativar os botões, para o foco do teclado não se perder
    if (props.loading) return;
    emit('change', params);
};

const backToCurrent = () => {
    // Este botão some ao voltar: o foco vai para o seletor
    trigger.value?.focus();
    select({ period: 'current' });
};

const goToMonth = (offset) => {
    const [year, month] = props.info.month.split('-').map(Number);
    // Em UTC, para o fuso não trocar o dia; o dia 0 do mês seguinte é o último deste
    const iso = (monthIndex, day) => new Date(Date.UTC(year, monthIndex, day)).toISOString().slice(0, 10);
    const start = iso(month - 1 + offset, 1);

    select(
        start.slice(0, 7) === props.info.current_month
            ? { period: 'current' }
            : { period: 'custom', start_date: start, end_date: iso(month + offset, 0) }
    );
};

const applyDates = () => {
    if (startDate.value > endDate.value) {
        dateError.value = 'A data inicial deve ser anterior à data final.';
        return;
    }
    select({ period: 'custom', start_date: startDate.value, end_date: endDate.value });
};

const closeOnOutsideClick = (event) => {
    if (!root.value?.contains(event.target)) closeMenu();
};

onMounted(() => document.addEventListener('click', closeOnOutsideClick));
onBeforeUnmount(() => document.removeEventListener('click', closeOnOutsideClick));
</script>
