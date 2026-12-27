<?php

namespace App\Providers;

use App\Models\FinancialGoal;
use App\Models\Notification;
use App\Models\TransactionComment;
use App\Policies\CommentPolicy;
use App\Policies\GoalPolicy;
use App\Policies\NotificationPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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

        // Busca por e-mail e vínculo de parceiro (contra enumeração de contas)
        $tooMany = 'Muitas tentativas. Aguarde um minuto e tente novamente.';
        RateLimiter::for('partner-search', function (Request $request) use ($tooMany) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip())
                ->response(fn (Request $request, array $headers) => response()->json(['error' => $tooMany], 429, $headers));
        });
        RateLimiter::for('partner-link', function (Request $request) {
            // Sem resposta própria: o tratamento de erros devolve o aviso à tela (bootstrap/app.php)
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        // Gravações, com um contador por área para uma não esgotar a outra
        $this->limitWrites('comments', 30);
        $this->limitWrites('goals', 30);
        $this->limitWrites('categories', 30);
        $this->limitWrites('settings', 60);
    }

    /**
     * Registra um limite por usuário que responde JSON em pt-BR ou, nas telas,
     * segue para o tratamento de erros (bootstrap/app.php).
     */
    private function limitWrites(string $name, int $perMinute): void
    {
        RateLimiter::for($name, function (Request $request) use ($perMinute) {
            return Limit::perMinute($perMinute)->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    if (! $request->expectsJson()) {
                        throw new ThrottleRequestsException('Too Many Attempts.', null, $headers);
                    }

                    $message = 'Muitas tentativas. Aguarde um momento e tente novamente.';

                    return response()->json(['message' => $message, 'error' => $message], 429, $headers);
                });
        });
    }
}
