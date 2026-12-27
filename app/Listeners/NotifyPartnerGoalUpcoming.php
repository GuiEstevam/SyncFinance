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

        // No máximo um aviso de prazo por meta por dia
        $alreadySent = $event->user->getPartner()?->notifications()
            ->byType(NotificationService::TYPE_GOAL_UPCOMING)
            ->where('data->goal_id', $goal->id)
            ->where('created_at', '>=', today())
            ->exists();
        if ($alreadySent) {
            return;
        }

        $overdue = $goal->isOverdue();
        $title = $overdue ? 'Meta com prazo vencido' : 'Meta próxima do prazo';
        $deadline = $overdue ? 'prazo vencido' : 'próxima do prazo';
        $message = "{$event->user->name} adicionou contribuição à meta \"{$goal->name}\" ({$deadline}).";
        // Sem link: só o dono pode abrir a meta
        $this->notificationService->notifyPartner($event->user, NotificationService::TYPE_GOAL_UPCOMING, $title, $message, [
            'goal_id' => $goal->id,
        ]);
    }
}
