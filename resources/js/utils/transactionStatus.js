/**
 * Helpers de status e permissões de transações
 */

export const getStatusClass = (status) => {
    const classes = {
        pending: 'bg-pending text-pending opacity-20',
        approved: 'bg-approved text-approved opacity-20',
        under_review: 'bg-warning text-warning opacity-20',
        rejected: 'bg-rejected text-rejected opacity-20',
    };
    return classes[status] || 'bg-gray-100 text-secondary';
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
