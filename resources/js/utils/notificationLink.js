/**
 * Para onde o aviso leva: a transação aberta ou, nos outros avisos, o link gravado.
 */
export const notificationLink = (notification) => {
    const { transaction_id: transactionId, link } = notification?.data || {};
    return transactionId ? route('transactions.index', { open: transactionId }) : link;
};
