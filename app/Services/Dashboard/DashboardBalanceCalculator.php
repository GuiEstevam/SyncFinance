<?php

namespace App\Services\Dashboard;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardBalanceCalculator
{
    /**
     * Resume saldos (aprovado/pendente/projetado) a partir de uma coleção de transações.
     */
    public function summarize(Collection $transactions): array
    {
        $approved = $transactions->where('status', 'approved');
        $pending = $transactions->where('status', 'pending');

        $approvedIncome = $this->money($approved->where('type', 'income')->sum('amount'));
        $approvedExpenses = $this->money($approved->where('type', 'expense')->sum('amount'));
        $realBalance = $this->money($approvedIncome - $approvedExpenses);

        $pendingIncome = $this->money($pending->where('type', 'income')->sum('amount'));
        $pendingExpenses = $this->money($pending->where('type', 'expense')->sum('amount'));
        $pendingBalance = $this->money($pendingIncome - $pendingExpenses);

        return [
            'real_balance' => $realBalance,
            'pending_balance' => $pendingBalance,
            'projected_balance' => $this->money($realBalance + $pendingBalance),
            'approved_income' => $approvedIncome,
            'approved_expenses' => $approvedExpenses,
            'pending_income' => $pendingIncome,
            'pending_expenses' => $pendingExpenses,
            'total_approved_transactions' => $approved->count(),
            'total_pending_transactions' => $pending->count(),
        ];
    }

    public function emptySummary(): array
    {
        return [
            'real_balance' => 0,
            'pending_balance' => 0,
            'projected_balance' => 0,
            'approved_income' => 0,
            'approved_expenses' => 0,
            'pending_income' => 0,
            'pending_expenses' => 0,
            'total_approved_transactions' => 0,
            'total_pending_transactions' => 0,
        ];
    }

    public function calculateMonthlyBalance(User $user, int $year, int $month): float
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $transactions = Transaction::where('created_by', $user->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->where('status', 'approved')
            ->get();

        $income = $this->money($transactions->where('type', 'income')->sum('amount'));
        $expenses = $this->money($transactions->where('type', 'expense')->sum('amount'));

        return $this->money($income - $expenses);
    }

    public function calculateMonthlyGrowth(User $user, int $year, int $month): float
    {
        $currentMonthBalance = $this->calculateMonthlyBalance($user, $year, $month);

        $previousMonth = $month === 1 ? 12 : $month - 1;
        $previousYear = $month === 1 ? $year - 1 : $year;
        $previousMonthBalance = $this->calculateMonthlyBalance($user, $previousYear, $previousMonth);

        if ($previousMonthBalance == 0) {
            return $currentMonthBalance > 0 ? 100 : 0;
        }

        return (($currentMonthBalance - $previousMonthBalance) / abs($previousMonthBalance)) * 100;
    }

    public function calculateIncomeTrend(User $user, int $year, int $month): float
    {
        return $this->calculateTypeTrend($user, $year, $month, 'income');
    }

    public function calculateExpenseTrend(User $user, int $year, int $month): float
    {
        return $this->calculateTypeTrend($user, $year, $month, 'expense');
    }

    public function calculateVariation(float $current, float $previous): array
    {
        if ($previous == 0) {
            return [
                'percentage' => $current > 0 ? 100 : 0,
                'value' => $current,
                'trend' => $current > 0 ? 'up' : 'neutral',
            ];
        }

        $percentage = (($current - $previous) / $previous) * 100;

        return [
            'percentage' => round($percentage, 1),
            'value' => $this->money($current - $previous),
            'trend' => $percentage > 0 ? 'up' : ($percentage < 0 ? 'down' : 'neutral'),
        ];
    }

    private function calculateTypeTrend(User $user, int $year, int $month, string $type): float
    {
        $values = [];
        for ($i = 2; $i >= 0; $i--) {
            $date = Carbon::create($year, $month)->subMonths($i);
            $values[] = $this->getMonthlyAmountByType($user, $date->year, $date->month, $type);
        }

        if (count($values) < 2) {
            return 0;
        }

        $firstMonth = $values[0];
        $lastMonth = $values[2];

        if ($firstMonth == 0) {
            return $lastMonth > 0 ? 100 : 0;
        }

        return (($lastMonth - $firstMonth) / $firstMonth) * 100;
    }

    private function getMonthlyAmountByType(User $user, int $year, int $month, string $type): float
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        return $this->money(Transaction::where('created_by', $user->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->where('type', $type)
            ->where('status', 'approved')
            ->sum('amount'));
    }

    /**
     * Arredonda para centavos. Somar 0.0 troca -0.0 por 0.0, que a tela mostraria como "-R$ 0,00".
     */
    private function money(float|int|string $value): float
    {
        return round((float) $value, 2) + 0.0;
    }
}
