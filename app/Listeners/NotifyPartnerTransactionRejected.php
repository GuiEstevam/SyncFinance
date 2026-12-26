<?php

namespace App\Listeners;

use App\Events\TransactionRejected;
use App\Services\NotificationService;

class NotifyPartnerTransactionRejected
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    public function handle(TransactionRejected $event): void
    {
        $t = $event->transaction;
        $title = 'Transação recusada';
        $message = "{$event->rejectedBy->name} recusou a transação: {$t->description}.";
        $this->notificationService->notifyPartner($event->rejectedBy, NotificationService::TYPE_TRANSACTION_REJECTED, $title, $message, [
            'link' => route('transactions.index'),
            'transaction_id' => $t->id,
        ]);
    }
}
