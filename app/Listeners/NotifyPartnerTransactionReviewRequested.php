<?php

namespace App\Listeners;

use App\Events\TransactionReviewRequested;
use App\Services\NotificationService;

class NotifyPartnerTransactionReviewRequested
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * @param  TransactionReviewRequested  $event
     */
    public function handle(TransactionReviewRequested $event): void
    {
        $t = $event->transaction;
        $title = 'Revisão solicitada';
        $message = "{$event->requestedBy->name} solicitou revisão da transação: {$t->description}.";
        $this->notificationService->notifyPartner($event->requestedBy, NotificationService::TYPE_TRANSACTION_REVIEW_REQUESTED, $title, $message, [
            'link' => route('transactions.index'),
            'transaction_id' => $t->id,
        ]);
    }
}
