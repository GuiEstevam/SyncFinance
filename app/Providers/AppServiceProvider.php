<?php

namespace App\Providers;

use App\Exceptions\DatabaseUnavailableException;
use App\Models\FinancialGoal;
use App\Models\Notification;
use App\Models\TransactionComment;
use App\Policies\CommentPolicy;
use App\Policies\GoalPolicy;
use App\Policies\NotificationPolicy;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Throwable;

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

        // Gravações, com um contador por área para uma não esgotar a outra
        $this->limitWrites('comments', 30);
        $this->limitWrites('goals', 30);
        $this->limitWrites('categories', 30);
        $this->limitWrites('settings', 60);
        $this->limitWrites('partner-invitations', 10);

        $this->limitGuestForms();

        $this->checkDatabaseOnHealthRoute();
    }

    /**
     * A rota /up só responde 200 com o banco no ar.
     */
    private function checkDatabaseOnHealthRoute(): void
    {
        Event::listen(DiagnosingHealth::class, function (): void {
            try {
                DB::select('select 1');
            } catch (Throwable $e) {
                // Sem a mensagem do driver, que traz host e usuário
                Log::error('Checagem de saúde: banco de dados indisponível', [
                    'connection' => DB::getDefaultConnection(),
                    'exception' => $e::class,
                    'code' => $e->getCode(),
                ]);

                throw new DatabaseUnavailableException;
            }
        });
    }

    /**
     * Cadastro e recuperação de senha, limitados por IP (por minuto e por hora, um contador
     * por rota). As rotas são do Fortify, então o middleware entra no grupo web
     * (bootstrap/app.php) e o restante das requisições passa sem limite.
     */
    private function limitGuestForms(): void
    {
        RateLimiter::for('guest-forms', function (Request $request) {
            // [por minuto, por hora]
            $limits = [
                'register.store' => [10, 30],
                'password.email' => [5, 20],
                'password.update' => [10, 30],
            ];

            $route = $request->route()?->getName();

            if (! isset($limits[$route])) {
                return Limit::none();
            }

            [$perMinute, $perHour] = $limits[$route];

            return [
                Limit::perMinute($perMinute)->by("{$route}|minute|{$request->ip()}")->response($this->tooManyAttempts()),
                Limit::perHour($perHour)->by("{$route}|hour|{$request->ip()}")->response($this->tooManyAttempts()),
            ];
        });
    }

    /**
     * Registra um limite por usuário nas gravações de uma área.
     */
    private function limitWrites(string $name, int $perMinute): void
    {
        RateLimiter::for($name, function (Request $request) use ($perMinute) {
            return Limit::perMinute($perMinute)->by($request->user()?->id ?: $request->ip())
                ->response($this->tooManyAttempts());
        });
    }

    /**
     * Resposta ao estourar um limite: JSON em pt-BR ou, nas telas, o tratamento
     * de erros (bootstrap/app.php).
     */
    private function tooManyAttempts(): Closure
    {
        return function (Request $request, array $headers) {
            if (! $request->expectsJson()) {
                throw new ThrottleRequestsException('Too Many Attempts.', null, $headers);
            }

            $message = 'Muitas tentativas. Aguarde um momento e tente novamente.';

            return response()->json(['message' => $message, 'error' => $message], 429, $headers);
        };
    }
}
