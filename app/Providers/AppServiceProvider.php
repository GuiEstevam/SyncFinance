<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use App\Models\FinancialGoal;
use App\Models\Notification;
use App\Models\TransactionComment;
use App\Policies\CommentPolicy;
use App\Policies\GoalPolicy;
use App\Policies\NotificationPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        FinancialGoal::class => GoalPolicy::class,
        Notification::class => NotificationPolicy::class,
        TransactionComment::class => CommentPolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(FinancialGoal::class, GoalPolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);
        Gate::policy(TransactionComment::class, CommentPolicy::class);

        // Rate limiting para ações sensíveis (evitar abuso)
        RateLimiter::for('transactions', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('notifications', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
