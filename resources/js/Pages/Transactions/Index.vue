<template>
    <AppLayout title="Transações">
        <div class="py-6 sm:py-8">
            <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 xl:px-12 space-y-6 sm:space-y-8">
                <Breadcrumb :items="breadcrumbItems" />

                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-surface">Transações</h1>
                        <p class="mt-1 sm:mt-2 text-sm text-secondary">
                            Gerencie suas receitas e despesas
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn-primary inline-flex items-center w-full sm:w-auto justify-center"
                        @click="showCreateModal = true"
                    >
                        <ion-icon name="add" class="w-5 h-5 mr-2"></ion-icon>
                        Nova Transação
                    </button>
                </div>

                <TransactionPartnerTabs
                    v-if="hasPartner"
                    :active-tab="activeTab"
                    :counts="tabCounts"
                    @change="setActiveTab"
                />

                <TransactionFilters :filters="filters" @change="applyFilters" />

                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-5 sm:p-6">
                    <div v-if="transactions.data.length === 0" class="text-center py-12">
                        <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-gray-50 dark:bg-gray-700 flex items-center justify-center">
                            <ion-icon name="cash-outline" class="w-14 h-14 text-secondary"></ion-icon>
                        </div>
                        <h3 class="text-lg font-medium text-surface mb-2">
                            Nenhuma transação encontrada
                        </h3>
                        <p class="text-secondary mb-4">
                            Comece criando uma nova transação.
                        </p>
                        <button
                            type="button"
                            class="btn-primary inline-flex items-center"
                            @click="showCreateModal = true"
                        >
                            <ion-icon name="add" class="w-5 h-5 mr-2"></ion-icon>
                            Criar Primeira Transação
                        </button>
                    </div>

                    <div v-else class="space-y-4">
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
            </div>
        </div>

        <ConfirmationModal :show="showApproveModal" @close="showApproveModal = false">
            <template #title>Aprovar Transação</template>
            <template #content>Tem certeza que deseja aprovar esta transação?</template>
            <template #footer>
                <button
                    type="button"
                    class="px-4 py-2 bg-gray-100 text-surface rounded-lg hover:bg-gray-200 mr-3"
                    @click="showApproveModal = false"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="px-4 py-2 bg-success text-surface rounded-lg hover:bg-success"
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
                    class="px-4 py-2 bg-gray-100 text-surface rounded-lg hover:bg-gray-200 mr-3"
                    @click="showRequestReviewModal = false"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="px-4 py-2 bg-error text-surface rounded-lg hover:bg-error"
                    @click="confirmRequestReview"
                >
                    Solicitar revisão
                </button>
            </template>
        </ConfirmationModal>

        <CreateTransactionModal
            :show="showCreateModal"
            :categories="categories"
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
import { computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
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
