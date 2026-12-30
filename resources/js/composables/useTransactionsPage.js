import { ref, reactive, computed, onMounted, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { approvalSnapshot } from '@/utils/transactionStatus';

/**
 * Estado e ações da página de listagem de transações
 */
export function useTransactionsPage(props) {
    const page = usePage();

    const showTransactionModal = ref(false);
    const selectedTransaction = ref(null);
    const isLoadingTransaction = ref(false);
    const showCreateModal = ref(false);
    const showEditModal = ref(false);
    const transactionToEdit = ref(null);
    const showApproveModal = ref(false);
    const showRequestReviewModal = ref(false);
    const transactionToApprove = ref(null);
    const transactionToRequestReview = ref(null);

    const filters = reactive({
        type: '',
        status: '',
        start_date: '',
        end_date: '',
        created_by: '',
        per_page: 10,
    });

    // A aba e os filtros seguem o endereço, para a tela nunca marcar algo diferente do que a lista mostra
    const syncFiltersFromUrl = () => {
        const params = new URL(page.url, window.location.origin).searchParams;
        for (const name of ['type', 'status', 'start_date', 'end_date', 'created_by']) {
            filters[name] = params.get(name) || '';
        }
        const perPage = Number(params.get('per_page'));
        filters.per_page = [10, 20, 50, 100].includes(perPage) ? perPage : 10;
    };
    syncFiltersFromUrl();
    watch(() => page.url, syncFiltersFromUrl);

    const activeTab = computed(() => {
        if (filters.created_by === 'partner') return 'partner';
        return filters.created_by === String(props.auth.user.id) ? 'individual' : 'unified';
    });

    const breadcrumbItems = computed(() => [
        { label: 'Início', url: route('dashboard'), icon: 'home' },
        { label: 'Transações', url: '#', icon: 'transactions' },
    ]);

    const paginationLinks = computed(() => {
        if (!props.transactions?.links) return [];

        return props.transactions.links.filter((link) => {
            const label = link.label.trim();
            return (
                label !== 'Previous' &&
                label !== 'Next' &&
                label !== '«' &&
                label !== '»' &&
                !label.includes('&laquo;') &&
                !label.includes('&raquo;') &&
                label !== ''
            );
        });
    });

    const applyFilters = () => {
        router.get(route('transactions.index'), filters, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const applyTabFilter = (tab) => {
        const newFilters = { ...filters };

        switch (tab) {
            case 'individual':
                newFilters.created_by = String(props.auth.user.id);
                break;
            case 'partner':
                newFilters.created_by = 'partner';
                break;
            case 'unified':
                newFilters.created_by = '';
                break;
        }

        Object.assign(filters, newFilters);

        router.get(route('transactions.index'), newFilters, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const setActiveTab = (tab) => {
        applyTabFilter(tab);
    };

    const buildPaginationUrl = (pageNumber) => {
        const params = new URLSearchParams();
        params.set('page', pageNumber);

        if (filters.per_page) params.set('per_page', filters.per_page);
        if (filters.type) params.set('type', filters.type);
        if (filters.status) params.set('status', filters.status);
        if (filters.start_date) params.set('start_date', filters.start_date);
        if (filters.end_date) params.set('end_date', filters.end_date);
        if (filters.created_by) params.set('created_by', filters.created_by);

        return route('transactions.index') + '?' + params.toString();
    };

    const openTransactionModal = (transaction) => {
        selectedTransaction.value = transaction;
        showTransactionModal.value = true;
    };

    const closeTransactionModal = () => {
        showTransactionModal.value = false;
        selectedTransaction.value = null;
    };

    const openTransactionById = (id) => {
        if (!id) return;
        const found = props.transactions?.data?.find((t) => t.id === id)
            || (props.openTransaction?.id === id ? props.openTransaction : null);
        if (found) {
            selectedTransaction.value = found;
            showTransactionModal.value = true;
            showCreateModal.value = false;
            showEditModal.value = false;
        }
    };

    const handleTransactionRefreshed = () => {
        const id = selectedTransaction.value?.id;
        if (!id) return;

        router.reload({
            only: ['transactions', 'openTransaction'],
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                // Fechada ou trocada enquanto recarregava
                if (selectedTransaction.value?.id !== id) return;

                const updated = props.transactions?.data?.find((t) => t.id === id)
                    || (props.openTransaction?.id === id ? props.openTransaction : null);
                if (updated) {
                    selectedTransaction.value = updated;
                } else {
                    // Não veio nos dados novos: melhor fechar do que mostrar dados antigos
                    closeTransactionModal();
                }
            },
        });
    };

    const handleTransactionEdit = (transaction) => {
        closeTransactionModal();
        transactionToEdit.value = transaction;
        showEditModal.value = true;
    };

    const handleEditFromList = (transaction) => {
        transactionToEdit.value = transaction;
        showEditModal.value = true;
    };

    const closeEditModal = () => {
        showEditModal.value = false;
        transactionToEdit.value = null;
    };

    const handleTransactionUpdated = () => {
        closeEditModal();
    };

    const handleTransactionCreated = () => {
        showCreateModal.value = false;
    };

    const approveTransaction = (id) => {
        const transaction = props.transactions?.data?.find((t) => t.id === id);
        if (!transaction) return;

        // Copiado ao abrir a confirmação: um reload no meio não troca o que a pessoa viu
        transactionToApprove.value = { id, seen: approvalSnapshot(transaction) };
        showApproveModal.value = true;
    };

    const confirmApprove = () => {
        if (transactionToApprove.value) {
            const { id, seen } = transactionToApprove.value;
            router.patch(route('transactions.approve', id), seen, {
                onSuccess: () => window.showToast('Transação aprovada com sucesso!', 'success'),
                onError: (errors) => errors.http_error || window.showToast('Erro ao aprovar transação', 'error'),
            });
        }
        showApproveModal.value = false;
        transactionToApprove.value = null;
    };

    const requestReviewTransaction = (id) => {
        transactionToRequestReview.value = id;
        showRequestReviewModal.value = true;
    };

    const confirmRequestReview = () => {
        if (transactionToRequestReview.value) {
            router.patch(route('transactions.request-review', transactionToRequestReview.value), {}, {
                onSuccess: () => window.showToast('Revisão solicitada com sucesso!', 'success'),
                onError: (errors) => errors.http_error || window.showToast('Erro ao solicitar revisão', 'error'),
            });
        }
        showRequestReviewModal.value = false;
        transactionToRequestReview.value = null;
    };

    watch(
        () => page.props.flash?.open_transaction_id,
        (id) => {
            if (id) openTransactionById(id);
        }
    );

    onMounted(() => {
        const urlParams = new URLSearchParams(window.location.search);
        openTransactionById(page.props.flash?.open_transaction_id);

        // Chegou por um aviso
        if (urlParams.has('open')) {
            if (props.openTransaction) {
                openTransactionById(props.openTransaction.id);
            } else {
                window.showToast('Essa transação não existe mais.', 'info');
            }
        }
    });

    return {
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
    };
}
