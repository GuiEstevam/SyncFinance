<template>
    <AppLayout title="Transações" :on-create-transaction="openCreateModal">
        <PageContainer>
            <PageHeader
                title="Transações"
                subtitle="Gerencie suas receitas e despesas"
                :breadcrumbs="breadcrumbItems"
            >
                <template #actions>
                    <button
                        type="button"
                        class="btn-primary w-full sm:w-auto"
                        @click="openCreateModal('expense')"
                    >
                        <ion-icon name="add" class="w-5 h-5" aria-hidden="true"></ion-icon>
                        Nova Transação
                    </button>
                </template>
            </PageHeader>

            <TransactionPartnerTabs
                v-if="hasPartner"
                :active-tab="activeTab"
                :counts="tabCounts"
                @change="setActiveTab"
            />

            <TransactionFilters :filters="filters" @change="applyFilters" />

            <div class="panel overflow-hidden">
                <div v-if="transactions.data.length === 0" class="empty-state">
                    <ion-icon name="receipt-outline" aria-hidden="true"></ion-icon>
                    <h2 class="text-lg font-semibold text-surface">
                        Nenhuma transação encontrada
                    </h2>
                    <p class="text-sm">
                        Comece criando uma nova transação.
                    </p>
                    <button
                        type="button"
                        class="btn-primary mt-2"
                        @click="openCreateModal('expense')"
                    >
                        <ion-icon name="add" class="w-5 h-5" aria-hidden="true"></ion-icon>
                        Criar Primeira Transação
                    </button>
                </div>

                <div v-else>
                    <TransactionListItem
                        v-for="transaction in transactions.data"
                        :key="transaction.id"
                        :transaction="transaction"
                        :user-id="auth.user.id"
                        :has-partner="hasPartner"
                        :loading="isLoadingTransaction"
                        @show="openTransactionModal"
                        @edit="handleEditFromList"
                        @approve="approveTransaction"
                        @request-review="requestReviewTransaction"
                    />
                </div>

                <TransactionPagination
                    :transactions="transactions"
                    :links="paginationLinks"
                    :per-page="filters.per_page"
                    :build-page-url="buildPaginationUrl"
                    @per-page-change="onPerPageChange"
                />
            </div>
        </PageContainer>

        <ConfirmationModal :show="showApproveModal" @close="showApproveModal = false">
            <template #title>Aprovar Transação</template>
            <template #content>Tem certeza que deseja aprovar esta transação?</template>
            <template #footer>
                <button
                    type="button"
                    class="btn-secondary mr-3"
                    @click="showApproveModal = false"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="btn-success"
                    @click="confirmApprove"
                >
                    Aprovar
                </button>
            </template>
        </ConfirmationModal>

        <ConfirmationModal :show="showRequestReviewModal" @close="showRequestReviewModal = false">
            <template #title>Solicitar Revisão</template>
            <template #content>Tem certeza que deseja solicitar revisão desta transação?</template>
            <template #footer>
                <button
                    type="button"
                    class="btn-secondary mr-3"
                    @click="showRequestReviewModal = false"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="btn-danger"
                    @click="confirmRequestReview"
                >
                    Solicitar revisão
                </button>
            </template>
        </ConfirmationModal>

        <CreateTransactionModal
            :show="showCreateModal"
            :categories="categories"
            :initial-type="createType"
            @close="showCreateModal = false"
            @created="handleTransactionCreated"
        />

        <EditTransactionModal
            v-if="transactionToEdit"
            :show="showEditModal"
            :transaction="transactionToEdit"
            :categories="categories"
            @close="closeEditModal"
            @updated="handleTransactionUpdated"
        />

        <ShowTransactionModal
            v-if="selectedTransaction"
            :show="showTransactionModal"
            :transaction="selectedTransaction"
            :auth="auth"
            :has-partner="hasPartner"
            @close="closeTransactionModal"
            @refresh="handleTransactionRefreshed"
            @edit="handleTransactionEdit"
        />
    </AppLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageContainer from '@/Components/PageContainer.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import ShowTransactionModal from '@/Components/ShowTransactionModal.vue';
import CreateTransactionModal from '@/Components/CreateTransactionModal.vue';
import EditTransactionModal from '@/Components/EditTransactionModal.vue';
import TransactionFilters from '@/Components/Transactions/TransactionFilters.vue';
import TransactionPartnerTabs from '@/Components/Transactions/TransactionPartnerTabs.vue';
import TransactionListItem from '@/Components/Transactions/TransactionListItem.vue';
import TransactionPagination from '@/Components/Transactions/TransactionPagination.vue';
import { useTransactionsPage } from '@/composables/useTransactionsPage';

const props = defineProps({
    transactions: Object,
    categories: Object,
    canCreate: Boolean,
    auth: Object,
    hasPartner: Boolean,
    partnerName: String,
});

const {
    activeTab,
    filters,
    breadcrumbItems,
    paginationLinks,
    showTransactionModal,
    selectedTransaction,
    isLoadingTransaction,
    showCreateModal,
    showEditModal,
    transactionToEdit,
    showApproveModal,
    showRequestReviewModal,
    setActiveTab,
    applyFilters,
    getTransactionCount,
    buildPaginationUrl,
    openTransactionModal,
    closeTransactionModal,
    handleTransactionRefreshed,
    handleTransactionEdit,
    handleEditFromList,
    closeEditModal,
    handleTransactionUpdated,
    handleTransactionCreated,
    approveTransaction,
    confirmApprove,
    requestReviewTransaction,
    confirmRequestReview,
} = useTransactionsPage(props);

const createType = ref('expense');

const openCreateModal = (type) => {
    createType.value = type;
    showCreateModal.value = true;
};

// Vindo do "+" da barra do celular em outra tela (?create=income|expense)
const url = new URL(window.location.href);
const requestedType = url.searchParams.get('create');
if (['income', 'expense'].includes(requestedType)) {
    openCreateModal(requestedType);
    url.searchParams.delete('create');
    window.history.replaceState(window.history.state, '', url);
}

const tabCounts = computed(() => ({
    individual: getTransactionCount('individual'),
    partner: getTransactionCount('partner'),
    unified: getTransactionCount('unified'),
}));

const onPerPageChange = (value) => {
    filters.per_page = value;
    applyFilters();
};
</script>
