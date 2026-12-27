<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    user: Object,
    partner: Object,
    hasPartner: Boolean,
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard') },
    { label: 'Parceiro' },
];

// Estado para busca de usuário
const searchEmail = ref('');
const searchResult = ref(null);
const searchLoading = ref(false);
const searchError = ref('');

// Formulário para vincular parceiro
const linkForm = useForm({
    partner_id: null,
});

// Formulário para configurações de auto-aprovação
const autoApproveForm = useForm({
    auto_approve_limit: props.user.auto_approve_limit || false,
    auto_approve_amount: props.user.auto_approve_amount || 0,
});

// Formulário para desvincular parceiro
const unlinkForm = useForm({});

// Buscar usuário por email
const searchUser = async () => {
    if (!searchEmail.value || searchLoading.value) return;

    searchLoading.value = true;
    searchError.value = '';
    searchResult.value = null;
    linkForm.clearErrors();

    try {
        // O axios envia o cookie XSRF-TOKEN e pede JSON
        const { data } = await window.axios.post(route('partner.search'), { email: searchEmail.value });
        searchResult.value = data.user;
    } catch ({ response }) {
        if (!response) {
            searchError.value = 'Erro de conexão. Tente novamente.';
        } else if ([401, 419].includes(response.status)) {
            searchError.value = 'Sua sessão expirou. Atualize a página e tente novamente.';
        } else {
            searchError.value = response.data?.error || response.data?.errors?.email?.[0] || 'Erro ao buscar usuário';
        }
    } finally {
        searchLoading.value = false;
    }
};

// Vincular parceiro
const linkPartner = (userId) => {
    linkForm.partner_id = userId;
    linkForm.post(route('partner.link'), {
        onSuccess: () => {
            searchResult.value = null;
            searchEmail.value = '';
            window.showToast('Parceiro vinculado com sucesso!', 'success');
        }
    });
};

// Desvincular parceiro
const showUnlinkModal = ref(false);

const confirmUnlink = () => {
    unlinkForm.delete(route('partner.unlink'), {
        onSuccess: () => {
            window.showToast('Parceiro desvinculado com sucesso', 'success');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast(errors.partner || 'Erro ao desvincular parceiro', 'error');
        },
        onFinish: () => {
            showUnlinkModal.value = false;
        },
    });
};

// Salvar configurações de auto-aprovação
const saveAutoApproveSettings = () => {
    autoApproveForm.patch(route('partner.auto-approve-settings'), {
        preserveScroll: true,
        onSuccess: () => window.showToast('Auto-aprovação salva.', 'success'),
    });
};
</script>

<template>
    <AppLayout title="Parceiro">
        <PageContainer>
            <PageHeader
                title="Parceiro"
                subtitle="O vínculo do casal e a aprovação automática das suas transações"
                :breadcrumbs="breadcrumbItems"
            />

            <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
                <div class="space-y-6">
                    <!-- Vinculado -->
                    <section v-if="hasPartner && partner" class="panel p-4 sm:p-5 space-y-4" aria-labelledby="partner-linked-title">
                        <h2 id="partner-linked-title" class="text-lg font-semibold text-surface">Vinculado</h2>

                        <div class="surface-muted flex flex-wrap items-center justify-between gap-4 p-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <img v-if="partner.profile_photo_url" :src="partner.profile_photo_url" alt="" class="size-12 shrink-0 rounded-full object-cover">
                                <span v-else class="flex size-12 shrink-0 items-center justify-center rounded-full bg-primary text-lg font-semibold text-[var(--surface)]" aria-hidden="true">
                                    {{ partner.name.charAt(0).toUpperCase() }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[13px] text-secondary">Seu parceiro</p>
                                    <p class="font-semibold text-surface break-words">{{ partner.name }}</p>
                                </div>
                            </div>
                            <SecondaryButton :disabled="unlinkForm.processing" @click="showUnlinkModal = true">
                                Desvincular
                            </SecondaryButton>
                        </div>
                        <InputError :message="linkForm.errors.partner_id" />

                        <p class="text-sm text-secondary">
                            Vocês compartilham o saldo, as transações e as categorias. As metas continuam individuais.
                        </p>
                    </section>

                    <!-- Sem parceiro -->
                    <template v-else>
                        <section class="panel p-4 sm:p-5 space-y-4" aria-labelledby="partner-search-title">
                            <div class="flex items-start gap-3">
                                <ion-icon name="people-outline" class="w-8 h-8 shrink-0 text-secondary" aria-hidden="true"></ion-icon>
                                <div class="min-w-0">
                                    <h2 id="partner-search-title" class="text-lg font-semibold text-surface">Sem parceiro vinculado</h2>
                                    <p class="text-sm text-secondary">Busque pelo e-mail que a outra pessoa usa para entrar.</p>
                                </div>
                            </div>

                            <form class="max-w-xl" novalidate @submit.prevent="searchUser">
                                <InputLabel for="partner_email" value="E-mail do parceiro" />
                                <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                                    <TextInput
                                        id="partner_email"
                                        v-model="searchEmail"
                                        type="email"
                                        autocomplete="off"
                                        class="min-h-[44px] w-full min-w-0 sm:flex-1"
                                        :aria-invalid="Boolean(searchError)"
                                        :aria-describedby="searchError ? 'partner-search-error' : undefined"
                                    />
                                    <PrimaryButton :disabled="searchLoading || !searchEmail">
                                        {{ searchLoading ? 'Buscando...' : 'Buscar' }}
                                    </PrimaryButton>
                                </div>
                            </form>

                            <p class="sr-only" role="status">{{ searchLoading ? 'Buscando...' : '' }}</p>
                            <p v-if="searchError" id="partner-search-error" role="alert" class="text-sm text-[var(--error)]">
                                {{ searchError }}
                            </p>
                        </section>

                        <!-- Resultado da busca -->
                        <section v-if="searchResult" class="panel p-4 sm:p-5 space-y-4" aria-labelledby="partner-result-title">
                            <h2 id="partner-result-title" class="text-lg font-semibold text-surface">Resultado da busca</h2>
                            <div class="surface-muted flex flex-wrap items-center justify-between gap-4 p-4">
                                <div class="min-w-0">
                                    <p class="font-semibold text-surface break-words">{{ searchResult.name }}</p>
                                    <p class="text-sm text-secondary break-all">{{ searchResult.email }}</p>
                                </div>
                                <PrimaryButton type="button" :disabled="linkForm.processing" @click="linkPartner(searchResult.id)">
                                    {{ linkForm.processing ? 'Vinculando...' : 'Vincular' }}
                                </PrimaryButton>
                            </div>
                            <p class="text-sm text-secondary">
                                Não há convite: o vínculo passa a valer na hora, sem a outra pessoa precisar aceitar.
                            </p>
                            <InputError :message="linkForm.errors.partner_id" />
                        </section>

                        <section class="panel p-4 sm:p-5" aria-labelledby="partner-share-title">
                            <h2 id="partner-share-title" class="text-lg font-semibold text-surface">O que o vínculo compartilha</h2>
                            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-secondary">
                                <li>O saldo e as transações de vocês, inclusive as que já existem.</li>
                                <li>As categorias criadas por cada um: os dois podem usar, mas só quem criou pode editar, desativar ou excluir.</li>
                                <li>As metas não: cada pessoa vê só as suas. Mesmo assim, a outra recebe um aviso com o nome da meta quando uma contribuição a completa, ou é feita a até 30 dias do prazo ou depois dele.</li>
                                <li>Transações novas acima do limite de auto-aprovação de quem criou ficam pendentes até a outra pessoa aprovar. Com o limite desativado ou zerado, todas esperam essa aprovação.</li>
                                <li>Com parceiro, uma transação aprovada não pode mais ser editada nem excluída.</li>
                            </ul>
                        </section>
                    </template>
                </div>

                <!-- Auto-aprovação -->
                <section class="panel p-4 sm:p-5 space-y-4" aria-labelledby="auto-approve-title">
                    <div>
                        <h2 id="auto-approve-title" class="text-lg font-semibold text-surface">Aprovação automática</h2>
                        <p class="text-sm text-secondary">
                            Vale para as transações que você criar enquanto tiver parceiro. Até o limite, entram aprovadas; acima dele, esperam a aprovação do parceiro. Com o limite desativado ou zerado, todas esperam. Sem parceiro, todas já entram aprovadas.
                        </p>
                    </div>

                    <form class="space-y-4" novalidate @submit.prevent="saveAutoApproveSettings">
                        <div>
                            <label for="auto_approve_limit" class="flex min-h-[44px] cursor-pointer items-center gap-3">
                                <Checkbox id="auto_approve_limit" v-model:checked="autoApproveForm.auto_approve_limit" />
                                <span class="text-sm font-semibold text-surface">Ativar limite de auto-aprovação</span>
                            </label>
                            <InputError :message="autoApproveForm.errors.auto_approve_limit" />
                        </div>

                        <div v-if="autoApproveForm.auto_approve_limit" class="max-w-xs">
                            <InputLabel for="auto_approve_amount" value="Valor máximo para auto-aprovação" />
                            <CurrencyInput
                                id="auto_approve_amount"
                                v-model="autoApproveForm.auto_approve_amount"
                                aria-describedby="auto-approve-hint"
                            />
                            <p id="auto-approve-hint" class="mt-1 text-[13px] text-secondary">Máximo de R$ 10.000,00.</p>
                        </div>
                        <InputError :message="autoApproveForm.errors.auto_approve_amount" />

                        <PrimaryButton :disabled="autoApproveForm.processing">
                            {{ autoApproveForm.processing ? 'Salvando...' : 'Salvar configurações' }}
                        </PrimaryButton>
                    </form>
                </section>
            </div>
        </PageContainer>

        <ConfirmationModal :show="showUnlinkModal" @close="showUnlinkModal = false">
            <template #title>Desvincular parceiro</template>
            <template #content>
                <p>Ao desvincular {{ partner?.name }}:</p>
                <ul class="mt-2 list-disc space-y-2 pl-5 text-start">
                    <li>Vocês deixam de ver o saldo, as transações e as categorias um do outro. Nada é apagado, e as transações que já existem mantêm a categoria.</li>
                    <li>Transações pendentes ou em revisão seguem fora do saldo até quem criou aprovar ou excluir. Corrigir não aprova: a que estava em revisão volta a pendente.</li>
                    <li>Transações novas passam a entrar aprovadas. As aprovadas podem ser excluídas por quem criou e, por até 30 dias após a aprovação, editadas.</li>
                    <li>A outra pessoa não recebe aviso. É possível vincular de novo depois.</li>
                </ul>
            </template>
            <template #footer>
                <SecondaryButton class="mr-3" @click="showUnlinkModal = false">
                    Cancelar
                </SecondaryButton>
                <DangerButton :disabled="unlinkForm.processing" @click="confirmUnlink">
                    {{ unlinkForm.processing ? 'Desvinculando...' : 'Desvincular' }}
                </DangerButton>
            </template>
        </ConfirmationModal>
    </AppLayout>
</template>
