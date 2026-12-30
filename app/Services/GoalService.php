<?php

namespace App\Services;

use App\Events\GoalAchieved as GoalAchievedEvent;
use App\Events\GoalUpcoming as GoalUpcomingEvent;
use App\Models\FinancialGoal;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoalService
{
    /** Maior valor que cabe em `current_amount`, decimal(10,2), em centavos */
    private const MAX_TOTAL_CENTS = 9999999999;

    /**
     * Calcula o progresso de uma meta
     */
    public function calculateProgress(FinancialGoal $goal): array
    {
        $progressPercentage = $goal->progress_percentage;
        $remainingAmount = $goal->remaining_amount;
        $isAchieved = $goal->isAchieved();
        $isOverdue = $goal->isOverdue();
        $isUpcoming = $goal->isUpcoming(30) && $goal->daysLeft() >= 0;
        $eta = $this->calculateEta($goal);

        return [
            'percentage' => round($progressPercentage, 2),
            'remaining' => $remainingAmount,
            'achieved' => $isAchieved,
            'upcoming' => $isUpcoming,
            'overdue' => $isOverdue,
            'days_left' => $goal->daysLeft(),
            'current_amount' => $goal->current_amount,
            'target_amount' => $goal->target_amount,
            'eta_months' => $eta,
        ];
    }

    /**
     * Estima em quantos meses a meta será atingida com base no histórico de contribuições
     * Retorna null se não houver dados suficientes
     */
    public function calculateEta(FinancialGoal $goal): ?int
    {
        if ($goal->current_amount >= $goal->target_amount) {
            return 0;
        }

        $contributions = $goal->contributions ?? [];
        if (empty($contributions)) {
            return null;
        }

        $remaining = $goal->target_amount - $goal->current_amount;
        $grouped = collect($contributions)->groupBy(function ($c) {
            $date = $c['date'] ?? $c['created_at'] ?? null;
            if (! $date) {
                return null;
            }
            try {
                return \Carbon\Carbon::parse($date)->format('Y-m');
            } catch (\Exception $e) {
                return null;
            }
        })->filter()->sortKeys();

        if ($grouped->isEmpty()) {
            return null;
        }

        // Média mensal dos últimos 6 meses (ou todos se menos)
        $lastMonths = $grouped->slice(-6);
        $monthlyTotal = $lastMonths->sum(fn ($items) => collect($items)->sum('amount'));
        $monthsCount = $lastMonths->count();

        if ($monthsCount === 0 || $monthlyTotal <= 0) {
            return null;
        }

        $monthlyAverage = $monthlyTotal / $monthsCount;
        $etaMonths = (int) ceil($remaining / $monthlyAverage);

        return max(1, $etaMonths);
    }

    /**
     * Adiciona uma contribuição à meta e atualiza status se necessário
     */
    public function addContribution(FinancialGoal $goal, float $amount, ?string $description = null, ?int $userId = null): bool
    {
        return DB::transaction(function () use ($goal, $amount, $description, $userId) {
            // Relê a meta com trava: a cópia recebida pode estar desatualizada
            $locked = FinancialGoal::whereKey($goal->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'active') {
                // `http_error` faz a tela mostrar a mensagem como erro
                throw ValidationException::withMessages([
                    'http_error' => 'Esta meta não está mais ativa e não aceita contribuições.',
                ]);
            }

            // Soma em centavos para não depender de arredondamento de float
            if ((int) round($locked->current_amount * 100) + (int) round($amount * 100) > self::MAX_TOTAL_CENTS) {
                throw ValidationException::withMessages([
                    'amount' => 'Com esse valor, o total da meta passaria de R$ 99.999.999,99.',
                ]);
            }

            // Adicionar contribuição com informação do usuário
            $success = $locked->addContribution($amount, $description, $userId ?? auth()->id());

            if ($success) {
                $locked->refresh();
                $achieved = $locked->isAchieved();

                if ($achieved) {
                    $locked->markAsCompleted();
                }

                // Avisar o parceiro: meta concluída ou, se não, próxima do prazo
                $user = User::find($userId ?? auth()->id());
                if ($user && $achieved) {
                    event(new GoalAchievedEvent($locked, $user));
                } elseif ($user && $locked->isUpcoming(30)) {
                    event(new GoalUpcomingEvent($locked, $user));
                }

                // Mantém o objeto de quem chamou em dia
                $goal->setRawAttributes($locked->getAttributes(), true);
            }

            return $success;
        });
    }

    /**
     * Atualiza status da meta baseado no progresso
     */
    public function updateGoalStatus(FinancialGoal $goal): bool
    {
        // Se meta foi atingida e está ativa, marcar como concluída
        if ($goal->isAchieved() && $goal->status === 'active') {
            return $goal->markAsCompleted();
        }

        return true;
    }

    /**
     * Obtém estatísticas de metas do usuário
     */
    public function getGoalStatistics(User $user): array
    {
        $goals = $user->financialGoals;

        $active = $goals->where('status', 'active')->count();
        $completed = $goals->where('status', 'completed')->count();
        $paused = $goals->where('status', 'paused')->count();
        $cancelled = $goals->where('status', 'cancelled')->count();

        $totalTarget = $goals->where('status', 'active')->sum('target_amount');
        $totalCurrent = $goals->where('status', 'active')->sum('current_amount');
        $totalProgress = $totalTarget > 0 ? ($totalCurrent / $totalTarget) * 100 : 0;

        $upcoming = $goals->where('status', 'active')
            ->filter(function ($goal) {
                return $goal->isUpcoming(30) && $goal->daysLeft() >= 0;
            })
            ->count();

        $overdue = $goals->where('status', 'active')
            ->filter(fn ($goal) => $goal->isOverdue())
            ->count();

        return [
            'total' => $goals->count(),
            'active' => $active,
            'completed' => $completed,
            'paused' => $paused,
            'cancelled' => $cancelled,
            'upcoming' => $upcoming,
            'overdue' => $overdue,
            'total_target' => $totalTarget,
            'total_current' => $totalCurrent,
            'total_progress' => round($totalProgress, 2),
        ];
    }

    /**
     * Obtém metas próximas do prazo ou já vencidas
     */
    public function getUpcomingGoals(User $user, int $days = 30): \Illuminate\Database\Eloquent\Collection
    {
        return $user->financialGoals()
            ->upcoming($days)
            ->orderBy('target_date', 'asc')
            ->get();
    }

    /**
     * Autores das contribuições, por id
     */
    private function contributionAuthors(array $contributions): Collection
    {
        $userIds = collect($contributions)->pluck('created_by')->filter()->unique();

        if ($userIds->isEmpty()) {
            return collect();
        }

        return User::whereIn('id', $userIds)->get(['id', 'name'])->keyBy('id');
    }

    /**
     * Enriquece contribuições com dados do usuário que as criou
     */
    public function enrichContributions(array $contributions, ?Collection $users = null): array
    {
        $users ??= $this->contributionAuthors($contributions);

        return collect($contributions)->map(function ($contribution) use ($users) {
            $contribution['user'] = null;

            if (isset($contribution['created_by'])) {
                $contributorUser = $users->get($contribution['created_by']);
                if ($contributorUser) {
                    $contribution['user'] = [
                        'id' => $contributorUser->id,
                        'name' => $contributorUser->name,
                    ];
                }
            }

            return $contribution;
        })->toArray();
    }

    /**
     * Serializa várias metas buscando os autores das contribuições de uma só vez
     */
    public function toGoalArrays(Collection $goals): Collection
    {
        $authors = $this->contributionAuthors(
            $goals->flatMap(fn (FinancialGoal $goal) => $goal->contributions ?? [])->all()
        );

        return $goals->toBase()->map(fn (FinancialGoal $goal) => $this->toGoalArray($goal, $authors));
    }

    /**
     * Serializa uma meta para o frontend (lista, flash, dashboard)
     */
    public function toGoalArray(FinancialGoal $goal, ?Collection $authors = null): array
    {
        return [
            'id' => $goal->id,
            'name' => $goal->name,
            'description' => $goal->description,
            'target_amount' => $goal->target_amount,
            'current_amount' => $goal->current_amount,
            'target_date' => $goal->target_date?->format('Y-m-d'),
            'status' => $goal->status,
            'priority' => $goal->priority,
            'color' => $goal->color,
            'icon' => $goal->icon,
            'progress' => $this->calculateProgress($goal),
            'contributions' => $this->enrichContributions($goal->contributions ?? [], $authors),
            'created_at' => $goal->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $goal->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
