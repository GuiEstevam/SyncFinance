<?php

namespace App\Listeners;

use App\Events\TransactionApproved;
use App\Services\NotificationService;

class NotifyPartnerTransactionApproved
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * @param  TransactionApproved  $event
     */
    public function handle(TransactionApproved $event): void
    {
        $t = $event->transaction;
        $amount = number_format((float) $t->amount, 2, ',', '.');
        $title = 'Transação aprovada';
        $message = "{$event->approvedBy->name} aprovou a transação: {$t->description} - R$ {$amount}.";
        $this->notificationService->notifyPartner($event->approvedBy, NotificationService::TYPE_TRANSACTION_APPROVED, $title, $message, [
            'link' => route('transactions.index'),
            'transaction_id' => $t->id,
        ]);
    }
}
