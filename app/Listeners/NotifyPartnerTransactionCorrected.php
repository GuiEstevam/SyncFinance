<?php

namespace App\Listeners;

use App\Events\TransactionCorrected;
use App\Services\NotificationService;

class NotifyPartnerTransactionCorrected
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    public function handle(TransactionCorrected $event): void
    {
        $t = $event->transaction;
        $title = 'Transação corrigida';
        $message = "{$event->correctedBy->name} corrigiu a transação: {$t->description}. Ela aguarda sua aprovação.";
        $this->notificationService->notifyPartner($event->correctedBy, NotificationService::TYPE_TRANSACTION_CORRECTED, $title, $message, [
            'link' => route('transactions.index'),
            'transaction_id' => $t->id,
        ]);
    }
}
