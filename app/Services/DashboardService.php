<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Dashboard\DashboardBalanceCalculator;
use App\Services\Dashboard\DashboardChartBuilder;
use App\Services\Dashboard\DashboardHealthCalculator;
use App\Services\Dashboard\DashboardPeriodResolver;
use App\Services\Dashboard\DashboardTimelineBuilder;
use App\Services\Dashboard\DashboardTransactionPresenter;
use Carbon\Carbon;

class DashboardService
{
    public function __construct(
        private DashboardPeriodResolver $periodResolver,
        private DashboardBalanceCalculator $balanceCalculator,
        private DashboardChartBuilder $chartBuilder,
        private DashboardTimelineBuilder $timelineBuilder,
        private DashboardHealthCalculator $healthCalculator,
        private DashboardTransactionPresenter $transactionPresenter,
    ) {
    }

    /**
     * Calcular dados do dashboard para um usuário
     *
     * @param string|null $customStart Data início (Y-m-d) quando period=custom
     * @param string|null $customEnd Data fim (Y-m-d) quando period=custom
     */
    public function getDashboardData(
        User $user,
        int $month = null,
        int $year = null,
        string $period = 'current',
        ?string $customStart = null,
        ?string $customEnd = null
    ): array {
        // Quando month/year vêm de getComparisonData, montar período do mês exato
        if ($month !== null && $year !== null && $period === 'current' && $customStart === null) {
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $dateRange = [
                'month' => $month,
                'year' => $year,
                'start_date' => $start,
                'end_date' => $end,
            ];
        } else {
            $dateRange = $this->periodResolver->resolve($period, $customStart, $customEnd);
            $month = $dateRange['month'];
            $year = $dateRange['year'];
        }

        $userTransactions = Transaction::where('created_by', $user->id)
            ->whereBetween('date', [$dateRange['start_date'], $dateRange['end_date']])
            ->get();

        $partnerTransactions = collect();
        if ($user->hasPartner()) {
            $partnerTransactions = Transaction::where('created_by', $user->partner_id)
                ->whereBetween('date', [$dateRange['start_date'], $dateRange['end_date']])
                ->get();
        }

        $allTransactions = $userTransactions->concat($partnerTransactions);
        $hasPartner = $user->hasPartner();

        $unified = $this->balanceCalculator->summarize($allTransactions);
        $individual = $this->balanceCalculator->summarize(
            $allTransactions->where('created_by', $user->id)
        );
        $individual['monthly_growth'] = $this->balanceCalculator->calculateMonthlyGrowth($user, $year, $month);
        $individual['income_trend'] = $this->balanceCalculator->calculateIncomeTrend($user, $year, $month);
        $individual['expense_trend'] = $this->balanceCalculator->calculateExpenseTrend($user, $year, $month);

        $partner = $hasPartner
            ? $this->balanceCalculator->summarize(
                $allTransactions->where('created_by', $user->partner_id)
            )
            : $this->balanceCalculator->emptySummary();

        $pendingCount = $allTransactions->where('status', 'pending')->count();

        return [
            'unified' => $unified,
            'individual' => $individual,
            'partner' => $partner,
            'recent_transactions' => $this->transactionPresenter->recentGroups($user),
            'pending_for_approval' => $this->transactionPresenter->pendingForApproval($user),
            'chart_data' => $this->chartBuilder->build(
                $user,
                $year,
                $month,
                $individual,
                $partner,
                $unified,
                $hasPartner
            ),
            'financial_health' => $this->healthCalculator->calculate(
                $unified['real_balance'],
                $unified['approved_income'],
                $unified['approved_expenses'],
                $pendingCount,
                $user
            ),
            'timeline' => $this->timelineBuilder->build($user),
            'month' => $month,
            'year' => $year,
            'month_name' => Carbon::create($year, $month)->locale('pt_BR')->monthName,
            'has_partner' => $hasPartner,
            'partner_name' => $hasPartner ? $user->partner->name : null,
        ];
    }

    /**
     * Obter dados comparativos com mês anterior
     */
    public function getComparisonData(User $user, int $month = null, int $year = null): array
    {
        $month = $month ?? now()->month;
        $year = $year ?? now()->year;

        $currentData = $this->getDashboardData($user, $month, $year);

        $previousMonth = $month == 1 ? 12 : $month - 1;
        $previousYear = $month == 1 ? $year - 1 : $year;
        $previousData = $this->getDashboardData($user, $previousMonth, $previousYear);

        return [
            'current' => $currentData,
            'previous' => $previousData,
            'variations' => [
                'income' => $this->balanceCalculator->calculateVariation(
                    $currentData['unified']['approved_income'],
                    $previousData['unified']['approved_income']
                ),
                'expenses' => $this->balanceCalculator->calculateVariation(
                    $currentData['unified']['approved_expenses'],
                    $previousData['unified']['approved_expenses']
                ),
                'balance' => $this->balanceCalculator->calculateVariation(
                    $currentData['unified']['real_balance'],
                    $previousData['unified']['real_balance']
                ),
            ],
        ];
    }
}
