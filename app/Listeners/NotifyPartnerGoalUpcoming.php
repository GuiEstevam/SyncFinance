<?php

namespace App\Listeners;

use App\Events\GoalUpcoming;
use App\Services\NotificationService;

class NotifyPartnerGoalUpcoming
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * @param  GoalUpcoming  $event
     */
    public function handle(GoalUpcoming $event): void
    {
        $goal = $event->goal;
        $title = 'Meta próxima do prazo';
        $message = "{$event->user->name} adicionou contribuição à meta \"{$goal->name}\" (próxima do prazo).";
        $this->notificationService->notifyPartner($event->user, NotificationService::TYPE_GOAL_UPCOMING, $title, $message, [
            'link' => route('goals.show', $goal),
            'goal_id' => $goal->id,
        ]);
    }
}
