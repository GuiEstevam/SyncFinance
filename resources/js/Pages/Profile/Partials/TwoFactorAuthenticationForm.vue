<script setup>
import { ref, computed, watch, nextTick } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import ActionSection from '@/Components/ActionSection.vue';
import ConfirmsPassword from '@/Components/ConfirmsPassword.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    requiresConfirmation: Boolean,
});

const page = usePage();
const enabling = ref(false);
const confirming = ref(false);
const disabling = ref(false);
const qrCode = ref(null);
const setupKey = ref(null);
const recoveryCodes = ref([]);

const confirmationForm = useForm({
    code: '',
});

const twoFactorEnabled = computed(
    () => ! enabling.value && page.props.auth.user?.two_factor_enabled,
);

watch(twoFactorEnabled, () => {
    if (! twoFactorEnabled.value) {
        confirmationForm.reset();
        confirmationForm.clearErrors();
    }
});

// As chamadas por axios não passam pelo aviso global: carregamento e falha aparecem na tela
const loading = ref(false);
const loadError = ref('');
const regenerating = ref(false);
const regenerateButton = ref(null);
let retry = null;

const load = (request) => {
    loading.value = true;
    loadError.value = '';
    retry = () => load(request);

    return request()
        .catch(() => {
            loadError.value = 'Não foi possível carregar os dados da verificação em duas etapas.';
        })
        .finally(() => {
            loading.value = false;
        });
};

const enableTwoFactorAuthentication = () => {
    enabling.value = true;

    router.post(route('two-factor.enable'), {}, {
        preserveScroll: true,
        onSuccess: () => load(() => Promise.all([
            showQrCode(),
            showSetupKey(),
            showRecoveryCodes(),
        ])),
        onFinish: () => {
            enabling.value = false;
            confirming.value = props.requiresConfirmation;
        },
    });
};

const showQrCode = () => {
    return axios.get(route('two-factor.qr-code')).then(response => {
        qrCode.value = response.data.svg;
    });
};

const showSetupKey = () => {
    return axios.get(route('two-factor.secret-key')).then(response => {
        setupKey.value = response.data.secretKey;
    });
};

const showRecoveryCodes = () => {
    return axios.get(route('two-factor.recovery-codes')).then(response => {
        recoveryCodes.value = response.data;
    });
};

const loadRecoveryCodes = () => load(showRecoveryCodes);

const confirmTwoFactorAuthentication = () => {
    if (confirmationForm.processing) return;

    confirmationForm.post(route('two-factor.confirm'), {
        errorBag: "confirmTwoFactorAuthentication",
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            confirming.value = false;
            qrCode.value = null;
            setupKey.value = null;
        },
    });
};

const regenerateRecoveryCodes = () => {
    regenerating.value = true;
    loadError.value = '';
    retry = null;

    axios
        .post(route('two-factor.recovery-codes'))
        .then(() => {
            // Os códigos da tela deixaram de valer, mesmo que a releitura falhe
            recoveryCodes.value = [];

            return loadRecoveryCodes();
        })
        .catch(() => {
            loadError.value = 'Não foi possível gerar novos códigos. Os atuais continuam valendo.';
        })
        .finally(async () => {
            regenerating.value = false;
            await nextTick();
            // O botão desabilitado perde o foco que o modal tinha devolvido
            if (document.activeElement === document.body) regenerateButton.value?.$el.focus();
        });
};

const disableTwoFactorAuthentication = () => {
    disabling.value = true;

    router.delete(route('two-factor.disable'), {
        preserveScroll: true,
        onSuccess: () => {
            confirming.value = false;
            loadError.value = '';
        },
        onFinish: () => {
            disabling.value = false;
        },
    });
};
</script>

<template>
    <ActionSection>
        <template #title>
            Verificação em duas etapas
        </template>

        <template #description>
            Uma segunda proteção: além da senha, um código do seu celular.
        </template>

        <template #content>
            <h3 class="text-lg font-semibold text-surface">
                <template v-if="twoFactorEnabled && ! confirming">A verificação em duas etapas está ativada.</template>
                <template v-else-if="twoFactorEnabled">Termine de ativar a verificação em duas etapas.</template>
                <template v-else>A verificação em duas etapas está desativada.</template>
            </h3>

            <p class="mt-3 max-w-2xl text-sm text-secondary">
                Com ela ativada, ao entrar você informa também um código gerado por um aplicativo autenticador, como o
                Google Authenticator.
            </p>

            <div v-if="twoFactorEnabled">
                <div v-if="qrCode">
                    <p class="mt-4 max-w-2xl text-sm font-semibold text-surface">
                        <template v-if="confirming">
                            Para terminar, leia o QR code com o aplicativo autenticador (ou digite a chave) e informe o
                            código de 6 números que ele mostrar.
                        </template>
                        <template v-else>
                            Leia o QR code com o aplicativo autenticador ou digite a chave.
                        </template>
                    </p>

                    <!-- Fundo branco próprio, em qualquer tema: o leitor precisa do contraste -->
                    <div
                        role="img"
                        aria-label="QR code para o aplicativo autenticador"
                        class="mt-4 p-4 inline-block max-w-full rounded-lg bg-white [&_svg]:max-w-full [&_svg]:h-auto"
                        v-html="qrCode"
                    />

                    <p v-if="setupKey" class="mt-4 text-sm text-secondary">
                        Chave: <span class="font-mono font-semibold text-surface break-all">{{ setupKey }}</span>
                    </p>

                    <div v-if="confirming" class="mt-4 max-w-xs">
                        <InputLabel for="code" value="Código do aplicativo" />

                        <TextInput
                            id="code"
                            v-model="confirmationForm.code"
                            type="text"
                            name="code"
                            class="block mt-1 w-full"
                            inputmode="numeric"
                            autofocus
                            autocomplete="one-time-code"
                            @keyup.enter="confirmTwoFactorAuthentication"
                        />

                        <InputError :message="confirmationForm.errors.code" class="mt-2" />
                    </div>
                </div>

                <div v-if="recoveryCodes.length > 0 && ! confirming">
                    <p class="mt-4 max-w-2xl text-sm font-semibold text-surface">
                        Guarde estes códigos de recuperação em um gerenciador de senhas. Eles permitem entrar se você
                        perder o celular.
                    </p>

                    <ul class="surface-muted grid gap-2 sm:grid-cols-2 max-w-xl mt-4 p-4 font-mono text-sm text-surface">
                        <li v-for="code in recoveryCodes" :key="code" class="break-all">
                            {{ code }}
                        </li>
                    </ul>
                </div>

                <p v-if="loading" role="status" class="mt-4 text-sm text-secondary">Carregando...</p>

                <div v-if="loadError" class="mt-4 flex flex-wrap items-center gap-3">
                    <p role="alert" class="text-sm font-medium text-error">{{ loadError }}</p>

                    <SecondaryButton v-if="retry" :disabled="loading" @click="retry()">
                        Tentar de novo
                    </SecondaryButton>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-y-2">
                <div v-if="! twoFactorEnabled">
                    <ConfirmsPassword @confirmed="enableTwoFactorAuthentication">
                        <PrimaryButton type="button" :disabled="enabling">
                            {{ enabling ? 'Ativando...' : 'Ativar' }}
                        </PrimaryButton>
                    </ConfirmsPassword>
                </div>

                <template v-else>
                    <ConfirmsPassword @confirmed="confirmTwoFactorAuthentication">
                        <PrimaryButton
                            v-if="confirming && qrCode"
                            type="button"
                            class="me-3"
                            :disabled="enabling || confirmationForm.processing"
                        >
                            {{ confirmationForm.processing ? 'Confirmando...' : 'Confirmar' }}
                        </PrimaryButton>
                    </ConfirmsPassword>

                    <ConfirmsPassword @confirmed="regenerateRecoveryCodes">
                        <SecondaryButton
                            v-if="(recoveryCodes.length > 0 || regenerating) && ! confirming"
                            ref="regenerateButton"
                            class="me-3"
                            :disabled="regenerating || loading"
                        >
                            {{ regenerating ? 'Gerando...' : 'Gerar novos códigos' }}
                        </SecondaryButton>
                    </ConfirmsPassword>

                    <ConfirmsPassword @confirmed="loadRecoveryCodes">
                        <SecondaryButton
                            v-if="recoveryCodes.length === 0 && ! regenerating && ! confirming"
                            class="me-3"
                            :disabled="loading"
                        >
                            Ver códigos de recuperação
                        </SecondaryButton>
                    </ConfirmsPassword>

                    <ConfirmsPassword @confirmed="disableTwoFactorAuthentication">
                        <SecondaryButton v-if="confirming" :disabled="disabling">
                            Cancelar
                        </SecondaryButton>
                    </ConfirmsPassword>

                    <ConfirmsPassword @confirmed="disableTwoFactorAuthentication">
                        <DangerButton v-if="! confirming" :disabled="disabling">
                            {{ disabling ? 'Desativando...' : 'Desativar' }}
                        </DangerButton>
                    </ConfirmsPassword>
                </template>
            </div>
        </template>
    </ActionSection>
</template>
