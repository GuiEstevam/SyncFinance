<?php

namespace App\Providers;

use App\Events\CommentCreated;
use App\Events\GoalUpcoming;
use App\Events\TransactionApproved;
use App\Events\TransactionCreated;
use App\Events\TransactionReviewRequested;
use App\Listeners\NotifyPartnerCommentCreated;
use App\Listeners\NotifyPartnerGoalUpcoming;
use App\Listeners\NotifyPartnerTransactionApproved;
use App\Listeners\NotifyPartnerTransactionCreated;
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
        TransactionReviewRequested::class => [
            NotifyPartnerTransactionReviewRequested::class,
        ],
        CommentCreated::class => [
            NotifyPartnerCommentCreated::class,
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
