<?php

namespace App\Services\Dashboard;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;

class DashboardChartBuilder
{
    public function build(
        User $user,
        int $year,
        int $month,
        array $individualSummary,
        array $partnerSummary,
        array $unifiedSummary,
        bool $hasPartner
    ): array {
        $labels = $this->getLast6Months($year, $month);
        $lastMonth = Carbon::create($year, $month, 1);

        return [
            'individual' => [
                'income_vs_expenses' => $this->incomeVsExpensesDataset(
                    $individualSummary['approved_income'],
                    $individualSummary['approved_expenses']
                ),
                'monthly_trend' => $this->monthlyTrendDataset(
                    $labels,
                    $this->getMonthlyData($user, 'income', 6, false, $lastMonth),
                    $this->getMonthlyData($user, 'expense', 6, false, $lastMonth)
                ),
            ],
            'partner' => [
                'income_vs_expenses' => $this->incomeVsExpensesDataset(
                    $partnerSummary['approved_income'],
                    $partnerSummary['approved_expenses']
                ),
                'monthly_trend' => $this->monthlyTrendDataset(
                    $labels,
                    $hasPartner ? $this->getMonthlyData($user->getPartner(), 'income', 6, false, $lastMonth) : [],
                    $hasPartner ? $this->getMonthlyData($user->getPartner(), 'expense', 6, false, $lastMonth) : []
                ),
            ],
            'unified' => [
                'income_vs_expenses' => $this->incomeVsExpensesDataset(
                    $unifiedSummary['approved_income'],
                    $unifiedSummary['approved_expenses']
                ),
                'monthly_trend' => $this->monthlyTrendDataset(
                    $labels,
                    $this->getMonthlyData($user, 'income', 6, true, $lastMonth),
                    $this->getMonthlyData($user, 'expense', 6, true, $lastMonth)
                ),
            ],
        ];
    }

    public function getLast6Months(int $currentYear, int $currentMonth): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::create($currentYear, $currentMonth)->subMonths($i);
            $months[] = $date->locale('pt_BR')->monthName;
        }

        return $months;
    }

    /**
     * Totais aprovados por mês, terminando em $lastMonth (padrão: mês atual).
     */
    public function getMonthlyData(User $user, string $type, int $months, bool $includePartner = false, ?Carbon $lastMonth = null): array
    {
        $data = [];
        $currentDate = ($lastMonth ?? Carbon::now())->copy()->startOfMonth();

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = $currentDate->copy()->subMonths($i);

            $query = Transaction::where('type', $type)
                ->where('status', 'approved')
                ->whereYear('date', $date->year)
                ->whereMonth('date', $date->month);

            if ($includePartner && $user->hasPartner()) {
                $query->where(function ($q) use ($user) {
                    $q->where('created_by', $user->id)
                        ->orWhere('created_by', $user->partner_id);
                });
            } else {
                $query->where('created_by', $user->id);
            }

            $data[] = $query->sum('amount');
        }

        return $data;
    }

    private function incomeVsExpensesDataset(float $income, float $expenses): array
    {
        return [
            'labels' => ['Receitas', 'Despesas'],
            'datasets' => [
                [
                    'label' => 'Valores Aprovados',
                    'data' => [$income, $expenses],
                    'backgroundColor' => ['#10B981', '#EF4444'],
                    'borderColor' => ['#059669', '#DC2626'],
                    'borderWidth' => 1,
                ],
            ],
        ];
    }

    private function monthlyTrendDataset(array $labels, array $incomeData, array $expenseData): array
    {
        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Receitas',
                    'data' => $incomeData,
                    'borderColor' => '#10B981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'tension' => 0.4,
                    'fill' => false,
                ],
                [
                    'label' => 'Despesas',
                    'data' => $expenseData,
                    'borderColor' => '#EF4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.1)',
                    'tension' => 0.4,
                    'fill' => false,
                ],
            ],
        ];
    }
}
