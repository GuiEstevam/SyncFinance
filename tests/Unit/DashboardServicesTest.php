<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Dashboard\DashboardBalanceCalculator;
use App\Services\Dashboard\DashboardPeriodResolver;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_resolver_current_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-13'));

        $range = app(DashboardPeriodResolver::class)->resolve('current');

        $this->assertSame(7, $range['month']);
        $this->assertSame(2026, $range['year']);
        $this->assertSame('2026-07-01', $range['start_date']->toDateString());
        $this->assertSame('2026-07-31', $range['end_date']->toDateString());

        Carbon::setTestNow();
    }

    public function test_balance_calculator_summarize(): void
    {
        $user = User::factory()->create();

        $transactions = collect([
            Transaction::factory()->make([
                'created_by' => $user->id,
                'type' => 'income',
                'amount' => 1000,
                'status' => 'approved',
            ]),
            Transaction::factory()->make([
                'created_by' => $user->id,
                'type' => 'expense',
                'amount' => 400,
                'status' => 'approved',
            ]),
            Transaction::factory()->make([
                'created_by' => $user->id,
                'type' => 'expense',
                'amount' => 50,
                'status' => 'pending',
            ]),
        ]);

        $summary = app(DashboardBalanceCalculator::class)->summarize($transactions);

        $this->assertEquals(600, $summary['real_balance']);
        $this->assertEquals(-50, $summary['pending_balance']);
        $this->assertEquals(550, $summary['projected_balance']);
        $this->assertEquals(2, $summary['total_approved_transactions']);
        $this->assertEquals(1, $summary['total_pending_transactions']);
    }

    public function test_dashboard_service_returns_expected_keys(): void
    {
        $user = User::factory()->create();

        $data = app(\App\Services\DashboardService::class)->getDashboardData($user);

        foreach ([
            'unified',
            'individual',
            'partner',
            'recent_transactions',
            'pending_for_approval',
            'chart_data',
            'financial_health',
            'timeline',
            'has_partner',
        ] as $key) {
            $this->assertArrayHasKey($key, $data);
        }
    }
}
