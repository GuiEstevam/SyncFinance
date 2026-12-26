<?php

namespace App\Listeners;

use App\Events\TransactionCreated;
use App\Services\NotificationService;

class NotifyPartnerTransactionCreated
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * @param  TransactionCreated  $event
     */
    public function handle(TransactionCreated $event): void
    {
        $t = $event->transaction;
        $amount = number_format((float) $t->amount, 2, ',', '.');
        $title = 'Nova transação';
        $message = "{$event->user->name} criou uma transação: {$t->description} - R$ {$amount}.";
        $this->notificationService->notifyPartner($event->user, NotificationService::TYPE_TRANSACTION_CREATED, $title, $message, [
            'link' => route('transactions.index'),
            'transaction_id' => $t->id,
        ]);
    }
}
