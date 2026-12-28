<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Dashboard\DashboardBalanceCalculator;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardBalanceCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private function createApproved(User $user, string $type, float $amount, string $date): void
    {
        Transaction::factory()->create([
            'created_by' => $user->id,
            'type' => $type,
            'status' => 'approved',
            'amount' => $amount,
            'date' => $date,
        ]);
    }

    /**
     * 0,30 de receita contra 0,10 e 0,20 de despesa: em ponto flutuante sobra -5.55e-17.
     */
    private function createZeroBalanceMonth(User $user, string $date): void
    {
        $this->createApproved($user, 'income', 0.30, $date);
        $this->createApproved($user, 'expense', 0.10, $date);
        $this->createApproved($user, 'expense', 0.20, $date);
    }

    public function test_zero_balance_is_not_reported_as_negative(): void
    {
        $user = User::factory()->create();
        $this->createZeroBalanceMonth($user, '2026-03-10');

        $data = app(DashboardService::class)->getDashboardData($user, 3, 2026);

        foreach (['unified', 'individual'] as $scope) {
            // json_encode distingue 0 de -0, que a tela mostraria como "-R$ 0,00"
            $this->assertSame('0', json_encode($data[$scope]['real_balance']));
            $this->assertSame('0', json_encode($data[$scope]['projected_balance']));
            $this->assertSame(0.3, $data[$scope]['approved_expenses']);
        }

        $this->assertNotSame('off_track', $data['financial_health']['status']);
        $this->assertSame('0', json_encode(
            app(DashboardBalanceCalculator::class)->calculateMonthlyBalance($user, 2026, 3)
        ));
    }

    public function test_monthly_growth_after_zero_balance_month_is_not_absurd(): void
    {
        $user = User::factory()->create();
        $this->createZeroBalanceMonth($user, '2026-02-10');
        $this->createApproved($user, 'income', 50, '2026-03-10');

        $growth = app(DashboardBalanceCalculator::class)->calculateMonthlyGrowth($user, 2026, 3);

        $this->assertSame(100.0, $growth);
    }

    public function test_variation_value_has_two_decimal_places(): void
    {
        $variation = app(DashboardBalanceCalculator::class)->calculateVariation(0.3, 0.1);

        $this->assertSame(0.2, $variation['value']);
    }
}
