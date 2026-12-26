<?php

namespace App\Services\Dashboard;

use App\Models\FinancialGoal;
use App\Models\User;

class DashboardHealthCalculator
{
    /**
     * Saúde financeira (indicador neutro para o casal).
     */
    public function calculate(
        float $realBalance,
        float $approvedIncome,
        float $approvedExpenses,
        int $pendingCount,
        User $user
    ): array {
        $savingsRate = $approvedIncome > 0
            ? (($approvedIncome - $approvedExpenses) / $approvedIncome) * 100
            : 0;

        $hasOverdueGoals = FinancialGoal::where('user_id', $user->id)
            ->where('status', 'active')
            ->whereNotNull('target_date')
            ->where('target_date', '<', today()) // vencer hoje ainda está no prazo
            ->whereColumn('current_amount', '<', 'target_amount')
            ->exists();

        $hasUpcomingGoals = FinancialGoal::where('user_id', $user->id)
            ->where('status', 'active')
            ->whereNotNull('target_date')
            ->whereBetween('target_date', [today(), now()->addDays(30)])
            ->whereColumn('current_amount', '<', 'target_amount')
            ->exists();

        if ($realBalance < 0 || $hasOverdueGoals) {
            return [
                'status' => 'off_track',
                'label' => 'Fora do planejado',
                'message' => $realBalance < 0
                    ? 'Despesas superam receitas. Vale revisar o orçamento.'
                    : 'Meta(s) com prazo vencido. Vale alinhar os próximos passos.',
            ];
        }

        if ($savingsRate < 5 || $pendingCount > 5 || $hasUpcomingGoals) {
            return [
                'status' => 'attention',
                'label' => 'Atenção',
                'message' => $hasUpcomingGoals
                    ? 'Meta(s) próxima(s) do prazo. Vale acompanhar.'
                    : ($pendingCount > 5 ? 'Várias pendências para revisar.' : 'Taxa de economia baixa. Vale ajustar.'),
            ];
        }

        return [
            'status' => 'stable',
            'label' => 'Estável',
            'message' => 'Receitas e despesas em equilíbrio.',
        ];
    }
}
