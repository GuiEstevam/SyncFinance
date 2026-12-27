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
import PartnerSharingList from '@/Components/PartnerSharingList.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { formatDate } from '@/utils/formatters';

const props = defineProps({
    user: Object,
    partner: Object,
    hasPartner: Boolean,
    /** { sent, received }; nulo para quem já tem parceiro */
    invitations: Object,
});

const breadcrumbItems = [
    { label: 'Início', url: route('dashboard') },
    { label: 'Parceiro' },
];

// Convite enviado: a resposta é a mesma exista ou não uma conta com o e-mail
const inviteForm = useForm({ email: '' });
// Aceitar, recusar e cancelar
const answerForm = useForm({});

// Formulário para configurações de auto-aprovação
const autoApproveForm = useForm({
    auto_approve_limit: props.user.auto_approve_limit || false,
    auto_approve_amount: props.user.auto_approve_amount || 0,
});

// Formulário para desvincular parceiro
const unlinkForm = useForm({});

const sendInvitation = () => {
    if (inviteForm.processing) return;

    inviteForm.post(route('partner.invitations.store'), {
        preserveScroll: true,
        onSuccess: () => {
            inviteForm.reset();
            window.showToast('Se houver uma conta com este e-mail, ela receberá o convite.', 'success');
        },
    });
};

// Convite recebido que a pessoa está confirmando aceitar
const invitationToAccept = ref(null);

const answerOptions = (message) => ({
    preserveScroll: true,
    onSuccess: () => window.showToast(message, 'success'),
    onError: (errors) => {
        if (errors.http_error) return; // app.js já avisou
        window.showToast(errors.invitation || 'Não foi possível responder ao convite.', 'error');
    },
    onFinish: () => { invitationToAccept.value = null; },
});

const acceptInvitation = () => answerForm.post(
    route('partner.invitations.accept', invitationToAccept.value.id),
    answerOptions('Convite aceito. As contas de vocês estão vinculadas!'),
);

const declineInvitation = (id) => answerForm.post(
    route('partner.invitations.decline', id),
    answerOptions('Convite recusado.'),
);

const cancelInvitation = (id) => answerForm.delete(
    route('partner.invitations.cancel', id),
    answerOptions('Convite cancelado.'),
);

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

                        <p class="text-sm text-secondary">
                            Vocês compartilham o saldo, as transações e as categorias. As metas continuam individuais.
                        </p>
                    </section>

                    <!-- Sem parceiro -->
                    <template v-else>
                        <!-- Convites recebidos -->
                        <section v-if="invitations?.received.length" class="panel p-4 sm:p-5 space-y-4" aria-labelledby="partner-received-title">
                            <div>
                                <h2 id="partner-received-title" class="text-lg font-semibold text-surface">
                                    {{ invitations.received.length > 1 ? 'Convites recebidos' : 'Convite recebido' }}
                                </h2>
                                <p class="text-sm text-secondary">Nada é compartilhado até você aceitar. Aceite só se conhecer a pessoa.</p>
                            </div>
                            <ul class="space-y-3">
                                <li v-for="invitation in invitations.received" :key="invitation.id" class="surface-muted flex flex-wrap items-center justify-between gap-4 p-4">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-surface break-words">{{ invitation.name }}</p>
                                        <p class="text-sm text-secondary break-all">{{ invitation.email }}</p>
                                        <p class="text-[13px] text-secondary">Vale até {{ formatDate(invitation.expires_at) }}</p>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <SecondaryButton :disabled="answerForm.processing" :aria-label="`Recusar convite de ${invitation.name}`" @click="declineInvitation(invitation.id)">
                                            Recusar
                                        </SecondaryButton>
                                        <PrimaryButton type="button" :disabled="answerForm.processing" :aria-label="`Aceitar convite de ${invitation.name}`" @click="invitationToAccept = invitation">
                                            Aceitar
                                        </PrimaryButton>
                                    </div>
                                </li>
                            </ul>
                        </section>

                        <!-- Convite enviado -->
                        <section v-if="invitations?.sent" class="panel p-4 sm:p-5 space-y-4" aria-labelledby="partner-sent-title">
                            <h2 id="partner-sent-title" class="text-lg font-semibold text-surface">Convite pendente</h2>
                            <div class="surface-muted flex flex-wrap items-center justify-between gap-4 p-4">
                                <div class="min-w-0">
                                    <p class="font-semibold text-surface break-all">{{ invitations.sent.email }}</p>
                                    <p class="text-[13px] text-secondary">Vale até {{ formatDate(invitations.sent.expires_at) }}</p>
                                </div>
                                <SecondaryButton :disabled="answerForm.processing" @click="cancelInvitation(invitations.sent.id)">
                                    Cancelar convite
                                </SecondaryButton>
                            </div>
                            <p class="text-sm text-secondary">
                                Se houver uma conta com este e-mail, o convite aparece nas notificações e na tela Parceiro dela. O vínculo só vale depois do aceite. Para convidar outra pessoa, cancele este convite.
                            </p>
                        </section>

                        <!-- Enviar convite -->
                        <section v-else class="panel p-4 sm:p-5 space-y-4" aria-labelledby="partner-invite-title">
                            <div class="flex items-start gap-3">
                                <ion-icon name="people-outline" class="w-8 h-8 shrink-0 text-secondary" aria-hidden="true"></ion-icon>
                                <div class="min-w-0">
                                    <h2 id="partner-invite-title" class="text-lg font-semibold text-surface">Convidar parceiro</h2>
                                    <p class="text-sm text-secondary">Use o e-mail com que a outra pessoa entra no app. O convite aparece dentro do app, não é enviado por e-mail, e vale por 7 dias.</p>
                                </div>
                            </div>

                            <form class="max-w-xl" novalidate @submit.prevent="sendInvitation">
                                <InputLabel for="partner_email" value="E-mail do parceiro" />
                                <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                                    <TextInput
                                        id="partner_email"
                                        v-model="inviteForm.email"
                                        type="email"
                                        autocomplete="off"
                                        class="min-h-[44px] w-full min-w-0 sm:flex-1"
                                        :aria-invalid="Boolean(inviteForm.errors.email)"
                                        :aria-describedby="inviteForm.errors.email ? 'partner-invite-error' : undefined"
                                    />
                                    <PrimaryButton :disabled="inviteForm.processing || !inviteForm.email">
                                        {{ inviteForm.processing ? 'Enviando...' : 'Enviar convite' }}
                                    </PrimaryButton>
                                </div>
                                <p v-if="inviteForm.errors.email" id="partner-invite-error" role="alert" class="mt-2 text-sm text-[var(--error)]">
                                    {{ inviteForm.errors.email }}
                                </p>
                            </form>
                        </section>

                        <section class="panel p-4 sm:p-5" aria-labelledby="partner-share-title">
                            <h2 id="partner-share-title" class="text-lg font-semibold text-surface">O que o vínculo compartilha</h2>
                            <PartnerSharingList class="mt-3" />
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

        <ConfirmationModal :show="invitationToAccept !== null" tone="info" @close="invitationToAccept = null">
            <template #title>Aceitar convite</template>
            <template #content>
                <p>Ao aceitar o convite de {{ invitationToAccept?.name }} ({{ invitationToAccept?.email }}), vocês passam a compartilhar:</p>
                <PartnerSharingList class="mt-2" />
            </template>
            <template #footer>
                <SecondaryButton class="mr-3" @click="invitationToAccept = null">
                    Cancelar
                </SecondaryButton>
                <PrimaryButton type="button" :disabled="answerForm.processing" @click="acceptInvitation">
                    {{ answerForm.processing ? 'Aceitando...' : 'Aceitar e vincular' }}
                </PrimaryButton>
            </template>
        </ConfirmationModal>

        <ConfirmationModal :show="showUnlinkModal" @close="showUnlinkModal = false">
            <template #title>Desvincular parceiro</template>
            <template #content>
                <p>Ao desvincular {{ partner?.name }}:</p>
                <ul class="mt-2 list-disc space-y-2 pl-5 text-start">
                    <li>Vocês deixam de ver o saldo, as transações e as categorias um do outro. Nada é apagado, e as transações que já existem mantêm a categoria.</li>
                    <li>Transações pendentes ou em revisão seguem fora do saldo até quem criou aprovar ou excluir. Corrigir não aprova: a que estava em revisão volta a pendente.</li>
                    <li>Transações novas passam a entrar aprovadas. As aprovadas podem ser excluídas por quem criou e, por até 30 dias após a aprovação, editadas.</li>
                    <li>A outra pessoa recebe um aviso. Para vincular de novo, será preciso um novo convite.</li>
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
