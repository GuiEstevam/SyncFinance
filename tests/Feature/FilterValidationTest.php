<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FinancialGoal;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Parâmetro de URL inválido é ignorado e cai no padrão da tela, nunca em erro.
 */
class FilterValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Muitas requisições seguidas: o limite por minuto não é o assunto aqui
        $this->withoutMiddleware(ThrottleRequests::class);
        Carbon::setTestNow('2026-10-15 12:00:00');
        $this->user = User::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private static function badValues(): array
    {
        return [
            'lista' => ['x'],
            'lista aninhada' => [['y']],
            'data inexistente' => '2026-02-31',
            'texto' => 'amanha',
            'desconhecido' => 'desconhecido',
            'vazio' => '',
            'negativo' => '-1',
            'enorme' => '99999999999999999999',
            'longo' => str_repeat('a', 3000),
            'byte inválido' => "\xff",
        ];
    }

    private function visit(string $route, array $query = []): TestResponse
    {
        return $this->actingAs($this->user)->get(route($route, $query))->assertOk();
    }

    private function props(string $route, array $query = []): array
    {
        return $this->visit($route, $query)->viewData('page')['props'];
    }

    public function test_dashboard_ignores_bad_values(): void
    {
        $default = $this->props('dashboard');

        foreach (self::badValues() as $label => $bad) {
            foreach ([
                ['period' => $bad],
                ['period' => 'custom', 'start_date' => $bad, 'end_date' => '2026-03-31'],
                ['period' => 'custom', 'start_date' => '2026-03-01', 'end_date' => $bad],
                ['period' => 'custom', 'start_date' => $bad, 'end_date' => $bad],
                ['start_date' => $bad, 'end_date' => $bad],
            ] as $query) {
                $props = $this->props('dashboard', $query);

                $this->assertSame('current', $props['selectedPeriod'], $label);
                $this->assertSame($default['periodInfo'], $props['periodInfo'], $label);
            }
        }
    }

    public function test_dashboard_ignores_end_before_start_and_keeps_valid_periods(): void
    {
        $inverted = $this->props('dashboard', ['period' => 'custom', 'start_date' => '2026-03-31', 'end_date' => '2026-03-01']);
        $this->assertSame('current', $inverted['selectedPeriod']);
        $this->assertSame('01/10/2026', $inverted['periodInfo']['start_date']);

        foreach (['current', 'last', 'last3', 'last6', 'year'] as $period) {
            $this->assertSame($period, $this->props('dashboard', ['period' => $period])['selectedPeriod']);
        }

        $custom = $this->props('dashboard', ['period' => 'custom', 'start_date' => '2026-03-01', 'end_date' => '2026-03-20']);
        $this->assertSame('custom', $custom['selectedPeriod']);
        $this->assertSame('01/03/2026 - 20/03/2026', $custom['periodInfo']['description']);

        // Anos que o campo de data produz enquanto a pessoa digita
        foreach ([['0001-01-01', '0001-01-31'], ['0002-03-01', '0002-03-20'], ['0001-01-01', '9999-12-31']] as [$start, $end]) {
            $props = $this->props('dashboard', ['period' => 'custom', 'start_date' => $start, 'end_date' => $end]);
            $this->assertSame('custom', $props['selectedPeriod'], "$start $end");
        }
    }

    public function test_dashboard_custom_period_with_a_single_date_falls_back_to_current(): void
    {
        foreach (['start_date', 'end_date'] as $param) {
            $props = $this->props('dashboard', ['period' => 'custom', $param => '2026-03-01']);

            $this->assertSame('current', $props['selectedPeriod'], $param);
            $this->assertSame('01/10/2026', $props['periodInfo']['start_date'], $param);
        }
    }

    private function seedTransactions(): void
    {
        $category = Category::factory()->create();

        foreach ([
            ['income', 'approved', '2026-03-10'],
            ['expense', 'pending', '2026-05-10'],
            ['expense', 'approved', '2026-07-10'],
        ] as [$type, $status, $date]) {
            Transaction::factory()->create([
                'type' => $type,
                'status' => $status,
                'date' => $date,
                'category_id' => $category->id,
                'created_by' => $this->user->id,
            ]);
        }
    }

    public function test_transactions_ignore_bad_values(): void
    {
        $this->seedTransactions();

        foreach (['type', 'status', 'start_date', 'end_date', 'created_by', 'per_page', 'page', 'open', 'create'] as $param) {
            foreach (self::badValues() as $label => $bad) {
                $props = $this->props('transactions.index', [$param => $bad]);
                $context = "$param: $label";

                $this->assertSame(3, $props['transactions']['total'], $context);
                $this->assertCount(3, $props['transactions']['data'], $context);
                $this->assertSame(3, $props['tabCounts']['unified'], $context);
                $this->assertSame(10, $props['transactions']['per_page'], $context);
                $this->assertSame(1, $props['transactions']['current_page'], $context);
                $this->assertNull($props['openTransaction'], $context);
            }
        }
    }

    public function test_transactions_do_not_echo_bad_filters_to_the_screen(): void
    {
        $this->seedTransactions();

        $page = $this->visit('transactions.index', [
            'type' => 'desconhecido',
            'status' => ['x'],
            'start_date' => '2026-02-31',
            'end_date' => 'amanha',
            'created_by' => 'partner',
            'per_page' => '11',
        ])->viewData('page');

        $this->assertSame('/transactions', $page['url']);
        $this->assertStringNotContainsString('desconhecido', json_encode($page['props']['transactions']['links']));

        $page = $this->visit('transactions.index', ['type' => 'expense', 'status' => 'nada'])->viewData('page');
        $this->assertSame('/transactions?type=expense', $page['url']);
    }

    public function test_transactions_ignore_end_before_start_and_keep_valid_filters(): void
    {
        $this->seedTransactions();

        // Intervalo invertido: a consulta ignora as duas, mas a tela mantém o que a pessoa digitou
        $page = $this->visit('transactions.index', ['start_date' => '2026-07-01', 'end_date' => '2026-03-01'])->viewData('page');
        $this->assertSame(3, $page['props']['transactions']['total']);
        $this->assertSame(3, $page['props']['tabCounts']['unified']);
        $this->assertSame('/transactions?end_date=2026-03-01&start_date=2026-07-01', $page['url']);
        $this->assertStringContainsString('start_date=2026-07-01&end_date=2026-03-01', $page['props']['transactions']['first_page_url']);

        // Ano ainda pela metade no campo de data
        $page = $this->visit('transactions.index', ['start_date' => '0002-03-01'])->viewData('page');
        $this->assertSame(3, $page['props']['transactions']['total']);
        $this->assertSame('/transactions?start_date=0002-03-01', $page['url']);

        $page = $this->visit('transactions.index', ['start_date' => '2026-03-01', 'end_date' => '0002-03-01'])->viewData('page');
        $this->assertSame(3, $page['props']['transactions']['total']);
        $this->assertSame('/transactions?end_date=0002-03-01&start_date=2026-03-01', $page['url']);

        $total = fn (array $query) => $this->props('transactions.index', $query)['transactions']['total'];

        $this->assertSame(2, $total(['type' => 'expense']));
        $this->assertSame(1, $total(['status' => 'pending']));
        $this->assertSame(2, $total(['start_date' => '2026-05-01']));
        $this->assertSame(1, $total(['end_date' => '2026-04-01']));
        $this->assertSame(1, $total(['start_date' => '2026-04-01', 'end_date' => '2026-06-01']));
        $this->assertSame(3, $total(['created_by' => (string) $this->user->id]));

        $props = $this->props('transactions.index', ['per_page' => 20, 'page' => 2, 'type' => 'expense']);
        $this->assertSame(20, $props['transactions']['per_page']);
        $this->assertSame(2, $props['transactions']['current_page']);
        $this->assertStringContainsString('type=expense&per_page=20&page=1', $props['transactions']['first_page_url']);

        $id = Transaction::value('id');
        $this->assertSame($id, $this->props('transactions.index', ['open' => $id])['openTransaction']['id']);
    }

    public function test_goals_ignore_bad_values_and_keep_valid_filters(): void
    {
        foreach ([['active', 'low'], ['paused', 'high']] as [$status, $priority]) {
            FinancialGoal::create([
                'name' => "Meta $status",
                'target_amount' => 100,
                'current_amount' => 0,
                'target_date' => '2027-01-01',
                'status' => $status,
                'priority' => $priority,
                'user_id' => $this->user->id,
                'contributions' => [],
            ]);
        }

        foreach (['status', 'priority', 'page', 'create'] as $param) {
            foreach (self::badValues() as $label => $bad) {
                $props = $this->props('goals.index', [$param => $bad]);

                $this->assertCount(2, $props['goals'], "$param: $label");
                $this->assertSame(['status' => null, 'priority' => null], $props['filters'], "$param: $label");
            }
        }

        $props = $this->props('goals.index', ['status' => 'paused', 'priority' => 'high']);
        $this->assertCount(1, $props['goals']);
        $this->assertSame(['status' => 'paused', 'priority' => 'high'], $props['filters']);
    }

    public function test_notifications_ignore_bad_values_and_keep_valid_filters(): void
    {
        foreach (['comment_created', 'goal_achieved'] as $type) {
            Notification::create([
                'user_id' => $this->user->id,
                'type' => $type,
                'title' => 'Aviso',
                'message' => 'Mensagem',
                'data' => [],
            ]);
        }

        foreach (['filter', 'per_page', 'page'] as $param) {
            foreach (self::badValues() as $label => $bad) {
                $props = $this->props('notifications.index', [$param => $bad]);
                $context = "$param: $label";

                $this->assertSame('all', $props['filter'], $context);
                $this->assertSame(2, $props['notifications']['total'], $context);
                $this->assertCount(2, $props['notifications']['data'], $context);
                $this->assertSame(15, $props['notifications']['per_page'], $context);
                $this->assertSame(1, $props['notifications']['current_page'], $context);
            }
        }

        $props = $this->props('notifications.index', ['filter' => 'goal_achieved', 'per_page' => 25]);
        $this->assertSame('goal_achieved', $props['filter']);
        $this->assertSame(1, $props['notifications']['total']);
        $this->assertSame(25, $props['notifications']['per_page']);
        $this->assertSame('unread', $this->props('notifications.index', ['filter' => 'unread'])['filter']);
    }

    public function test_recent_notifications_limit_ignores_bad_values(): void
    {
        foreach (range(1, 12) as $i) {
            Notification::create([
                'user_id' => $this->user->id,
                'type' => 'comment_created',
                'title' => "Aviso $i",
                'message' => 'Mensagem',
                'data' => [],
            ]);
        }

        foreach (self::badValues() as $label => $bad) {
            $count = count($this->visit('notifications.recent', ['limit' => $bad])->json('notifications'));

            $this->assertSame(10, $count, $label);
        }

        $this->assertCount(5, $this->visit('notifications.recent', ['limit' => 5])->json('notifications'));
    }
}
