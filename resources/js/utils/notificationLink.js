// Só o dono abre a meta, e o aviso vai para o parceiro. Avisos antigos ainda têm link gravado.
const TYPES_WITHOUT_LINK = ['goal_upcoming', 'goal_achieved'];

/**
 * Para onde o aviso leva: a transação aberta ou, nos outros avisos, o link gravado.
 * Avisos de meta não levam a lugar nenhum.
 */
export const notificationLink = (notification) => {
    if (TYPES_WITHOUT_LINK.includes(notification?.type)) return undefined;

    const { transaction_id: transactionId, link } = notification?.data || {};
    return transactionId ? route('transactions.index', { open: transactionId }) : link;
};

export const notificationTypeLabel = (type) => ({
    transaction_created: 'Nova transação',
    transaction_approved: 'Transação aprovada',
    transaction_rejected: 'Transação recusada',
    transaction_corrected: 'Transação corrigida',
    transaction_review_requested: 'Revisão solicitada',
    comment_created: 'Novo comentário',
    goal_upcoming: 'Meta próxima do prazo',
    goal_achieved: 'Meta atingida',
    partner_invitation: 'Convite de parceiro',
    partner_invitation_accepted: 'Convite aceito',
    partner_invitation_declined: 'Convite recusado',
    partner_unlinked: 'Contas desvinculadas',
}[type] ?? type ?? '');
