<?php

namespace App\Listeners;

use App\Events\CommentCreated;
use App\Services\NotificationService;

class NotifyPartnerCommentCreated
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * @param  CommentCreated  $event
     */
    public function handle(CommentCreated $event): void
    {
        $preview = \Illuminate\Support\Str::limit($event->comment->comment, 60);
        $title = 'Novo comentário';
        $message = "{$event->user->name} comentou na transação \"{$event->transaction->description}\": {$preview}";
        $this->notificationService->notifyPartner($event->user, NotificationService::TYPE_COMMENT_CREATED, $title, $message, [
            'link' => route('transactions.index'),
            'transaction_id' => $event->transaction->id,
        ]);
    }
}
