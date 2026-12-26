/**
 * Helpers de status e permissões de transações
 */

export const getStatusClass = (status) => {
    const classes = {
        pending: 'badge-warning',
        approved: 'badge-success',
        under_review: 'badge-info',
        rejected: 'badge-error',
    };
    return classes[status] || 'badge-inactive';
};

export const getStatusText = (status) => {
    const texts = {
        pending: 'Pendente',
        approved: 'Aprovado',
        under_review: 'Em revisão',
        rejected: 'Rejeitado',
    };
    return texts[status] || status;
};

export const canEditTransaction = (transaction, userId) => {
    return transaction.status === 'pending' && transaction.created_by.id === userId;
};

export const canApproveTransaction = (transaction, userId, hasPartner) => {
    if (transaction.status !== 'pending') return false;
    if (!hasPartner) {
        return transaction.created_by.id === userId;
    }
    return transaction.created_by.id !== userId;
};

export const canRequestReviewTransaction = (transaction, userId, hasPartner) => {
    if (!hasPartner || transaction.status !== 'pending') return false;
    return transaction.created_by.id !== userId;
};

export const isAutoApproved = (transaction) => {
    return (
        transaction.status === 'approved' &&
        transaction.approved_by?.id &&
        transaction.created_by.id === transaction.approved_by.id
    );
};
