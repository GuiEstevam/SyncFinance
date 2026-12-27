<?php

namespace App\Listeners;

use App\Events\GoalUpcoming;
use App\Services\NotificationService;

class NotifyPartnerGoalUpcoming
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    public function handle(GoalUpcoming $event): void
    {
        $goal = $event->goal;
        $overdue = $goal->isOverdue();
        $title = $overdue ? 'Meta com prazo vencido' : 'Meta próxima do prazo';
        $deadline = $overdue ? 'prazo vencido' : 'próxima do prazo';
        $message = "{$event->user->name} adicionou contribuição à meta \"{$goal->name}\" ({$deadline}).";
        $this->notificationService->notifyPartner($event->user, NotificationService::TYPE_GOAL_UPCOMING, $title, $message, [
            'link' => route('goals.show', $goal),
            'goal_id' => $goal->id,
        ]);
    }
}
