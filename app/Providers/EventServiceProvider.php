<?php

namespace App\Providers;

use App\Events\CommentCreated;
use App\Events\GoalAchieved;
use App\Events\GoalUpcoming;
use App\Events\TransactionApproved;
use App\Events\TransactionCorrected;
use App\Events\TransactionCreated;
use App\Events\TransactionRejected;
use App\Events\TransactionReviewRequested;
use App\Listeners\NotifyPartnerCommentCreated;
use App\Listeners\NotifyPartnerGoalAchieved;
use App\Listeners\NotifyPartnerGoalUpcoming;
use App\Listeners\NotifyPartnerTransactionApproved;
use App\Listeners\NotifyPartnerTransactionCorrected;
use App\Listeners\NotifyPartnerTransactionCreated;
use App\Listeners\NotifyPartnerTransactionRejected;
use App\Listeners\NotifyPartnerTransactionReviewRequested;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        TransactionCreated::class => [
            NotifyPartnerTransactionCreated::class,
        ],
        TransactionApproved::class => [
            NotifyPartnerTransactionApproved::class,
        ],
        TransactionRejected::class => [
            NotifyPartnerTransactionRejected::class,
        ],
        TransactionCorrected::class => [
            NotifyPartnerTransactionCorrected::class,
        ],
        TransactionReviewRequested::class => [
            NotifyPartnerTransactionReviewRequested::class,
        ],
        CommentCreated::class => [
            NotifyPartnerCommentCreated::class,
        ],
        GoalAchieved::class => [
            NotifyPartnerGoalAchieved::class,
        ],
        GoalUpcoming::class => [
            NotifyPartnerGoalUpcoming::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }
}
