<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Dashboard\DashboardBalanceCalculator;
use App\Services\Dashboard\DashboardChartBuilder;
use App\Services\Dashboard\DashboardPeriodResolver;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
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

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public static function periodBoundaryProvider(): array
    {
        return [
            '31/12 last' => ['2026-12-31', 'last', '2026-11-01', '2026-11-30'],
            '31/12 last3' => ['2026-12-31', 'last3', '2026-10-01', '2026-12-31'],
            '31/12 last6' => ['2026-12-31', 'last6', '2026-07-01', '2026-12-31'],
            '31/03 last' => ['2026-03-31', 'last', '2026-02-01', '2026-02-28'],
            '31/03 last3' => ['2026-03-31', 'last3', '2026-01-01', '2026-03-31'],
            '31/03 last6' => ['2026-03-31', 'last6', '2025-10-01', '2026-03-31'],
            '30/04 last3' => ['2026-04-30', 'last3', '2026-02-01', '2026-04-30'],
            '31/07 last6' => ['2026-07-31', 'last6', '2026-02-01', '2026-07-31'],
            '29/03 bissexto last' => ['2028-03-29', 'last', '2028-02-01', '2028-02-29'],
            '15/01 last' => ['2026-01-15', 'last', '2025-12-01', '2025-12-31'],
            '15/01 last3' => ['2026-01-15', 'last3', '2025-11-01', '2026-01-31'],
            '15/01 last6' => ['2026-01-15', 'last6', '2025-08-01', '2026-01-31'],
        ];
    }

    #[DataProvider('periodBoundaryProvider')]
    public function test_period_resolver_does_not_overflow_months(string $today, string $period, string $start, string $end): void
    {
        Carbon::setTestNow(Carbon::parse($today.' 12:00:00'));

        $range = app(DashboardPeriodResolver::class)->resolve($period);

        $this->assertSame($start, $range['start_date']->toDateString());
        $this->assertSame($end, $range['end_date']->toDateString());

        // "last" aponta para o mês anterior; os demais, para o mês atual
        $reference = Carbon::parse($end);
        $this->assertSame($reference->month, $range['month']);
        $this->assertSame($reference->year, $range['year']);
    }

    public static function periodInfoProvider(): array
    {
        return [
            '31/12 last' => ['2026-12-31', 'last', 'Novembro de 2026', '01/11/2026', '30/11/2026'],
            '31/12 last3' => ['2026-12-31', 'last3', 'out/2026 - dez/2026', '01/10/2026', '31/12/2026'],
            '31/12 last6' => ['2026-12-31', 'last6', 'jul/2026 - dez/2026', '01/07/2026', '31/12/2026'],
            '31/03 last' => ['2026-03-31', 'last', 'Fevereiro de 2026', '01/02/2026', '28/02/2026'],
            '31/03 last3' => ['2026-03-31', 'last3', 'jan/2026 - mar/2026', '01/01/2026', '31/03/2026'],
            '31/03 last6' => ['2026-03-31', 'last6', 'out/2025 - mar/2026', '01/10/2025', '31/03/2026'],
            '30/04 last3' => ['2026-04-30', 'last3', 'fev/2026 - abr/2026', '01/02/2026', '30/04/2026'],
            '31/07 last6' => ['2026-07-31', 'last6', 'fev/2026 - jul/2026', '01/02/2026', '31/07/2026'],
        ];
    }

    #[DataProvider('periodInfoProvider')]
    public function test_dashboard_period_info_does_not_overflow_months(string $today, string $period, string $description, string $start, string $end): void
    {
        Carbon::setTestNow(Carbon::parse($today.' 12:00:00'));
        $this->withoutVite();

        $this->actingAs(User::factory()->create())
            ->get('/dashboard?period='.$period)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('periodInfo.description', $description)
                ->where('periodInfo.start_date', $start)
                ->where('periodInfo.end_date', $end));
    }

    public function test_chart_monthly_series_does_not_repeat_or_skip_months(): void
    {
        $user = User::factory()->create();

        // Um valor distinto por mês, de outubro/2025 a março/2026
        foreach (['2025-10', '2025-11', '2025-12', '2026-01', '2026-02', '2026-03'] as $index => $month) {
            Transaction::factory()->create([
                'created_by' => $user->id,
                'type' => 'income',
                'status' => 'approved',
                'amount' => ($index + 1) * 100,
                'date' => $month.'-10',
            ]);
        }

        Carbon::setTestNow(Carbon::parse('2026-03-31 12:00:00'));
        $builder = app(DashboardChartBuilder::class);

        $this->assertEquals([100, 200, 300, 400, 500, 600], $builder->getMonthlyData($user, 'income', 6));
        $this->assertCount(6, array_unique($builder->getLast6Months(2026, 3)));
    }

    public function test_balance_history_does_not_repeat_or_skip_months(): void
    {
        $user = User::factory()->create();

        Carbon::setTestNow(Carbon::parse('2026-03-31 12:00:00'));
        $history = app(TransactionService::class)->getMonthlyBalanceHistory($user, 6);

        $this->assertSame(
            ['2025-10', '2025-11', '2025-12', '2026-01', '2026-02', '2026-03'],
            array_column($history, 'formatted_date')
        );
    }

    public function test_financial_metrics_compare_with_previous_month_on_day_31(): void
    {
        $user = User::factory()->create();

        Transaction::factory()->create([
            'created_by' => $user->id,
            'type' => 'income',
            'status' => 'approved',
            'amount' => 250,
            'date' => '2026-02-10',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-03-31 12:00:00'));
        $metrics = app(TransactionService::class)->getFinancialMetrics($user);

        $this->assertEquals(250, $metrics['last_month_balance']);
        $this->assertEquals(0, $metrics['current_month_balance']);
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
