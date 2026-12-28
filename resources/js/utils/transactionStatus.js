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
        rejected: 'Recusado',
    };
    return texts[status] || status;
};

// Mesmo prazo de TransactionPolicy
const APPROVED_EDIT_DAYS = 30;

export const canEditTransaction = (transaction, userId, hasPartner) => {
    if (transaction.created_by?.id !== userId) return false;
    if (['pending', 'under_review'].includes(transaction.status)) return true;
    if (hasPartner || transaction.status !== 'approved') return false;
    const approvedAt = new Date(transaction.approved_at || transaction.created_at);
    return Date.now() - approvedAt.getTime() <= APPROVED_EDIT_DAYS * 24 * 60 * 60 * 1000;
};

export const canDeleteTransaction = (transaction, userId, hasPartner) => {
    if (transaction.created_by?.id !== userId) return false;
    return ['pending', 'under_review', 'rejected'].includes(transaction.status) || (!hasPartner && transaction.status === 'approved');
};

export const canApproveTransaction = (transaction, userId, hasPartner) => {
    if (!['pending', 'under_review'].includes(transaction.status)) return false;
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

/**
 * O que a pessoa viu ao decidir aprovar; o servidor recusa se o registro já mudou
 */
export function approvalSnapshot({ amount, type, date, category_id }) {
    return { amount, type, date, category_id: category_id ?? null };
}
