<?php

namespace App\Services;

use App\Events\TransactionCorrected as TransactionCorrectedEvent;
use App\Events\TransactionCreated as TransactionCreatedEvent;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    /**
     * Restringe um usuário relacionado ao que pode ir para o navegador: id, nome e foto.
     * profile_photo_path é lido só para montar profile_photo_url.
     */
    public static function publicUser(): \Closure
    {
        return fn ($relation) => $relation
            ->select(['id', 'name', 'profile_photo_path'])
            ->afterQuery(fn ($users) => $users->each->setVisible(['id', 'name', 'profile_photo_url']));
    }

    /**
     * Relações de uma transação exibidas na interface
     */
    public static function viewRelations(): array
    {
        return [
            'category',
            'createdBy' => self::publicUser(),
            'approvedBy' => self::publicUser(),
            'comments.user' => self::publicUser(),
        ];
    }

    /**
     * Sem parceiro não há quem aprove: entra aprovada. Com parceiro, vale o limite de auto-aprovação.
     */
    public function determineTransactionStatus(User $user, float $amount): string
    {
        if (! $user->hasPartner() || $user->canAutoApprove($amount)) {
            return 'approved';
        }

        return 'pending';
    }

    /**
     * Cria uma transação com auto-aprovação quando aplicável
     */
    public function createTransaction(User $user, array $data): Transaction
    {
        $status = $this->determineTransactionStatus($user, (float) $data['amount']);

        $transaction = Transaction::create([
            'description' => $data['description'],
            'amount' => $data['amount'],
            'type' => $data['type'],
            'category_id' => $data['category_id'],
            'date' => $data['date'],
            'notes' => $data['notes'] ?? null,
            'created_by' => $user->id,
            'status' => $status,
        ]);

        if ($status === 'approved') {
            $transaction->update([
                'approved_by' => $user->id,
                'approved_at' => now(),
                'auto_approved' => true,
            ]);
        }

        $transaction->load(self::viewRelations());

        event(new TransactionCreatedEvent($transaction, $user));

        return $transaction;
    }

    /**
     * Atualiza uma transação e recarrega relações usadas na UI.
     * Corrigir uma transação em revisão a devolve para a aprovação do parceiro.
     */
    public function updateTransaction(Transaction $transaction, array $data): Transaction
    {
        $corrected = $transaction->status === 'under_review';

        if ($corrected) {
            $data = array_merge($data, ['status' => 'pending', 'approved_by' => null, 'approved_at' => null]);
        }

        $transaction->update($data);

        if ($corrected) {
            event(new TransactionCorrectedEvent($transaction, $transaction->createdBy));
        }

        $transaction->refresh();
        $transaction->load(self::viewRelations());

        return $transaction;
    }

    /**
     * Mensagem de sucesso após criação
     */
    public function getCreatedMessage(Transaction $transaction): string
    {
        return $transaction->status === 'approved'
            ? 'Transação criada e aprovada automaticamente!'
            : 'Transação criada com sucesso! Aguardando aprovação.';
    }

    /**
     * Calcula o saldo atual de um usuário
     */
    public function calculateUserBalance(User $user): float
    {
        return $user->getCurrentBalance();
    }

    /**
     * Calcula o saldo de um usuário em um período específico
     */
    public function calculateUserBalanceInPeriod(User $user, string $startDate, string $endDate): float
    {
        return $user->getBalanceInPeriod($startDate, $endDate);
    }

    /**
     * Calcula o saldo mensal de um usuário
     */
    public function calculateMonthlyBalance(User $user, int $year, int $month): float
    {
        return $user->getMonthlyBalance($year, $month);
    }

    /**
     * Obtém estatísticas detalhadas de transações
     */
    public function getTransactionStatistics(User $user, ?string $startDate = null, ?string $endDate = null): array
    {
        $query = $user->transactions()->where('status', 'approved');

        if ($startDate && $endDate) {
            $query->whereBetween('date', [$startDate, $endDate]);
        }

        $transactions = $query->get();

        $incomeByCategory = $transactions->where('type', 'income')
            ->groupBy('category_id')
            ->map(function ($group) {
                return [
                    'total' => $group->sum('amount'),
                    'count' => $group->count(),
                    'category' => $group->first()->category,
                ];
            });

        $expenseByCategory = $transactions->where('type', 'expense')
            ->groupBy('category_id')
            ->map(function ($group) {
                return [
                    'total' => $group->sum('amount'),
                    'count' => $group->count(),
                    'category' => $group->first()->category,
                ];
            });

        return [
            'total_income' => round($transactions->where('type', 'income')->sum('amount'), 2),
            'total_expense' => round($transactions->where('type', 'expense')->sum('amount'), 2),
            'current_balance' => round($transactions->where('type', 'income')->sum('amount') - $transactions->where('type', 'expense')->sum('amount'), 2),
            'transaction_count' => $transactions->count(),
            'income_by_category' => $incomeByCategory,
            'expense_by_category' => $expenseByCategory,
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ];
    }

    /**
     * Obtém o histórico de saldo mensal de um usuário
     */
    public function getMonthlyBalanceHistory(User $user, int $months = 12): array
    {
        $history = [];
        $currentDate = now()->startOfMonth();

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = $currentDate->copy()->subMonths($i);
            $year = $date->year;
            $month = $date->month;

            $balance = $this->calculateMonthlyBalance($user, $year, $month);

            $history[] = [
                'year' => $year,
                'month' => $month,
                'month_name' => $date->format('F'),
                'balance' => $balance,
                'formatted_date' => $date->format('Y-m'),
            ];
        }

        return $history;
    }

    /**
     * Calcula métricas de performance financeira
     */
    public function getFinancialMetrics(User $user): array
    {
        $currentMonth = now();
        $lastMonth = $currentMonth->copy()->subMonthNoOverflow();

        $currentMonthBalance = $this->calculateMonthlyBalance($user, $currentMonth->year, $currentMonth->month);
        $lastMonthBalance = $this->calculateMonthlyBalance($user, $lastMonth->year, $lastMonth->month);

        $balanceChange = $currentMonthBalance - $lastMonthBalance;
        $balanceChangePercentage = $lastMonthBalance != 0 ? ($balanceChange / abs($lastMonthBalance)) * 100 : 0;

        return [
            'current_month_balance' => $currentMonthBalance,
            'last_month_balance' => $lastMonthBalance,
            'balance_change' => round($balanceChange, 2),
            'balance_change_percentage' => round($balanceChangePercentage, 2),
            'is_improving' => $balanceChange > 0,
        ];
    }

    /**
     * Obtém transações pendentes de aprovação
     */
    public function getPendingTransactions(User $user): \Illuminate\Database\Eloquent\Collection
    {
        return $user->transactions()
            ->where('status', 'pending')
            ->with(['category', 'createdBy'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Aprova uma transação
     */
    public function approveTransaction(Transaction $transaction, User $approver): bool
    {
        return DB::transaction(function () use ($transaction, $approver) {
            $transaction->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            return true;
        });
    }
}
