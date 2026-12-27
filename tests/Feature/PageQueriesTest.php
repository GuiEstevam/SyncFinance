<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Início e Metas: o número de consultas não cresce com os dados e os valores não mudam.
 */
class PageQueriesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $partner;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        // Dia 31: o mês anterior (fevereiro) não tem esse dia
        Carbon::setTestNow('2026-03-31 12:00:00');

        $this->user = User::factory()->create(['name' => 'Ana']);
        $this->partner = User::factory()->create(['name' => 'Bruno', 'partner_id' => $this->user->id]);
        $this->user->update(['partner_id' => $this->partner->id]);
        $this->category = Category::factory()->create(['user_id' => $this->user->id, 'type' => 'expense']);
    }

    private function transaction(User $author, string $date, string $type, float $amount, string $status = 'approved'): void
    {
        Transaction::factory()->create([
            'created_by' => $author->id,
            'category_id' => $this->category->id,
            'date' => $date,
            'type' => $type,
            'amount' => $amount,
            'status' => $status,
            'approved_by' => $status === 'pending' ? null : $this->partner->id,
            'approved_at' => $status === 'pending' ? null : now(),
        ]);
    }

    private function goal(string $name): FinancialGoal
    {
        $contribution = fn (User $author, int $amount) => [
            'amount' => $amount,
            'description' => null,
            'date' => '2026-03-10',
            'created_by' => $author->id,
            'created_at' => '2026-03-10 10:00:00',
        ];

        return FinancialGoal::create([
            'name' => $name,
            'target_amount' => 1000,
            'current_amount' => 150,
            'target_date' => '2026-12-31',
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'flag-outline',
            'user_id' => $this->user->id,
            'contributions' => [$contribution($this->user, 100), $contribution($this->partner, 50)],
        ]);
    }

    private function seedMonths(): void
    {
        // Março (atual). O dia 1 fica de fora: no SQLite, a data sem hora perde o limite do intervalo
        $this->transaction($this->user, '2026-03-02', 'income', 3000.10);
        $this->transaction($this->user, '2026-03-31', 'expense', 1200.45);
        $this->transaction($this->partner, '2026-03-15', 'income', 1500.20);
        $this->transaction($this->partner, '2026-03-20', 'expense', 300.05);
        $this->transaction($this->partner, '2026-03-21', 'expense', 80, 'pending');
        $this->transaction($this->user, '2026-03-22', 'expense', 40, 'under_review');
        $this->transaction($this->user, '2026-03-23', 'income', 999, 'rejected');

        // Fevereiro (anterior)
        $this->transaction($this->user, '2026-02-02', 'income', 2000);
        $this->transaction($this->user, '2026-02-28', 'expense', 500.50);
        $this->transaction($this->partner, '2026-02-10', 'income', 1000);
        $this->transaction($this->partner, '2026-02-11', 'expense', 2500);
        $this->transaction($this->partner, '2026-02-12', 'income', 777, 'pending');

        // Fora dos dois meses da comparação
        $this->transaction($this->user, '2026-01-31', 'income', 5000);
        $this->transaction($this->user, '2026-04-01', 'income', 6000);
    }

    private function props(string $route, array $query = []): array
    {
        // Usuário relido a cada visita: relações em memória esconderiam consultas
        return $this->actingAs($this->user->fresh())
            ->get(route($route, $query))
            ->assertOk()
            ->viewData('page')['props'];
    }

    private function countQueries(string $route): int
    {
        $user = $this->user->fresh();

        // O contador de avisos fica em cache por um minuto: toda medição começa sem ele
        Cache::flush();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->get(route($route))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_query_count_does_not_grow_with_goals_and_transactions(): void
    {
        $this->seedMonths();
        $this->goal('Meta 1');

        $dashboard = $this->countQueries('dashboard');
        $goals = $this->countQueries('goals.index');

        foreach (range(2, 8) as $i) {
            $this->goal("Meta {$i}");
        }
        foreach (range(1, 5) as $i) {
            $this->seedMonths();
        }

        $this->assertSame($dashboard, $this->countQueries('dashboard'));
        $this->assertSame($goals, $this->countQueries('goals.index'));
    }

    public function test_dashboard_shows_the_same_balances_and_variations(): void
    {
        $this->seedMonths();

        $props = $this->props('dashboard');
        $dashboard = $props['dashboard'];

        $this->assertValues([
            'real_balance' => 2999.80,
            'approved_income' => 4500.30,
            'approved_expenses' => 1500.50,
            'pending_expenses' => 80,
        ], $dashboard['unified']);
        $this->assertValues([
            'real_balance' => 1799.65,
            'approved_income' => 3000.10,
            'approved_expenses' => 1200.45,
        ], $dashboard['individual']);
        $this->assertValues([
            'real_balance' => 1200.15,
            'approved_income' => 1500.20,
            'approved_expenses' => 300.05,
        ], $dashboard['partner']);

        $variations = $props['comparison']['variations'];
        $this->assertValues(['percentage' => 50.0, 'value' => 1500.30, 'trend' => 'up'], $variations['income']);
        $this->assertValues(['percentage' => -50.0, 'value' => -1500.00, 'trend' => 'down'], $variations['expenses']);
        // Fevereiro fechou em -0,50: a variação divide pelo saldo negativo
        $this->assertValues(['percentage' => -600060.0, 'value' => 3000.30, 'trend' => 'down'], $variations['balance']);

        // A comparação é sempre do mês atual, qualquer que seja o período escolhido
        foreach ([['period' => 'last'], ['period' => 'custom', 'start_date' => '2026-01-01', 'end_date' => '2026-01-31']] as $query) {
            $this->assertEquals($variations, $this->props('dashboard', $query)['comparison']['variations']);
        }

        $this->assertValues(
            ['real_balance' => -0.50, 'approved_income' => 3000, 'approved_expenses' => 3000.50],
            $this->props('dashboard', ['period' => 'last'])['dashboard']['unified']
        );
    }

    public function test_comparison_in_january_uses_december_of_the_previous_year(): void
    {
        Carbon::setTestNow('2027-01-31 12:00:00');
        $this->transaction($this->user, '2027-01-31', 'income', 300);
        $this->transaction($this->partner, '2026-12-02', 'income', 200);
        $this->transaction($this->user, '2026-01-15', 'income', 9000);

        $variations = $this->props('dashboard')['comparison']['variations'];

        $this->assertValues(['percentage' => 50.0, 'value' => 100, 'trend' => 'up'], $variations['income']);
        $this->assertValues(['percentage' => 0, 'value' => 0, 'trend' => 'neutral'], $variations['expenses']);
    }

    public function test_contributions_keep_their_authors_without_extra_data(): void
    {
        $this->goal('Meta 1');
        $expected = [
            ['id' => $this->user->id, 'name' => 'Ana'],
            ['id' => $this->partner->id, 'name' => 'Bruno'],
        ];

        foreach (['dashboard' => 'activeGoals', 'goals.index' => 'goals'] as $route => $prop) {
            $contributions = $this->props($route)[$prop][0]['contributions'];

            $this->assertSame($expected, array_column($contributions, 'user'));
        }
    }

    private function assertValues(array $expected, array $actual): void
    {
        foreach ($expected as $key => $value) {
            is_string($value)
                ? $this->assertSame($value, $actual[$key], $key)
                : $this->assertEqualsWithDelta($value, $actual[$key], 0.001, $key);
        }
    }
}
