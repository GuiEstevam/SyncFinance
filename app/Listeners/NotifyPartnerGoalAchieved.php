<?php

namespace App\Listeners;

use App\Events\GoalAchieved;
use App\Services\NotificationService;

class NotifyPartnerGoalAchieved
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    public function handle(GoalAchieved $event): void
    {
        $message = "{$event->user->name} adicionou uma contribuição e a meta \"{$event->goal->name}\" foi atingida.";

        // Sem link: só o dono pode abrir a meta
        $this->notificationService->notifyPartner($event->user, NotificationService::TYPE_GOAL_ACHIEVED, 'Meta atingida', $message, [
            'goal_id' => $event->goal->id,
        ]);
    }
}
