<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ColorPaletteService;
use App\Services\Dashboard\DashboardChartBuilder;
use App\Services\GoalService;
use Carbon\Carbon;
use Database\Seeders\CategorySeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NightShiftFollowUpTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_partner_page_only_receives_what_it_shows(): void
    {
        [$user, $partner] = $this->couple();

        $props = $this->props($this->actingAs($user)->get(route('partner.index')));

        $this->assertEqualsCanonicalizing(['id', 'name', 'profile_photo_url'], array_keys($props['partner']));
        $this->assertEqualsCanonicalizing(['auto_approve_limit', 'auto_approve_amount'], array_keys($props['user']));
        $this->assertStringNotContainsString($partner->email, json_encode($props));
    }

    public function test_partner_search_explains_an_unknown_email(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('partner.search'), ['email' => 'ninguem@example.test'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Nenhum usuário encontrado com este e-mail.');
    }

    public function test_dashboard_sends_the_full_transaction_for_the_details_modal(): void
    {
        [$user, $partner] = $this->couple();
        $category = Category::factory()->create(['type' => 'income', 'user_id' => $partner->id]);
        $transaction = Transaction::factory()->create([
            'created_by' => $partner->id,
            'category_id' => $category->id,
            'type' => 'income',
            'status' => 'pending',
            'amount' => 150,
            'date' => now()->toDateString(),
        ]);
        $stranger = Transaction::factory()->create(['status' => 'pending']);

        $props = $this->props($this->actingAs($user)->get('/dashboard'));

        $this->assertSame($transaction->id, $props['dashboard']['pending_for_approval'][0]['id']);
        $this->assertSame([$transaction->id], array_keys($props['transactionDetails']));
        $this->assertArrayNotHasKey($stranger->id, $props['transactionDetails']);

        $details = $props['transactionDetails'][$transaction->id];
        $this->assertSame('income', $details['type']);
        $this->assertSame('pending', $details['status']);
        $this->assertEquals(150, $details['amount']);
        $this->assertSame($category->name, $details['category']['name']);
        $this->assertSame($partner->id, $details['created_by']['id']);
        $this->assertArrayNotHasKey('email', $details['created_by']);
        $this->assertSame([], $details['comments']);
    }

    public function test_monthly_chart_values_follow_the_selected_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-31 12:00:00'));
        $user = User::factory()->create();

        foreach (['2026-02' => 200, '2026-03' => 300] as $month => $amount) {
            Transaction::factory()->create([
                'created_by' => $user->id,
                'type' => 'income',
                'status' => 'approved',
                'amount' => $amount,
                'date' => $month.'-10',
            ]);
        }

        $summary = ['approved_income' => 0, 'approved_expenses' => 0];
        $trend = app(DashboardChartBuilder::class)
            ->build($user, 2026, 2, $summary, $summary, $summary, false)['individual']['monthly_trend'];

        $this->assertSame('fevereiro', end($trend['labels']));
        $this->assertEquals([0, 0, 0, 0, 0, 200], $trend['datasets'][0]['data']);
    }

    public function test_own_inactive_category_stays_on_the_list(): void
    {
        $user = User::factory()->create();
        $own = Category::factory()->create(['user_id' => $user->id, 'type' => 'expense', 'is_active' => false]);
        Category::factory()->create(['user_id' => null, 'type' => 'expense', 'is_active' => false]);
        Category::factory()->create(['user_id' => User::factory(), 'type' => 'expense', 'is_active' => false]);

        $props = $this->props($this->actingAs($user)->get(route('categories.index')));

        $this->assertSame([$own->id], array_column($props['categories']['expense'], 'id'));
        $this->assertFalse($props['categories']['expense'][0]['is_active']);
    }

    public function test_category_type_is_locked_once_it_has_transactions(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $user->id, 'type' => 'expense']);
        Transaction::factory()->create([
            'created_by' => $user->id,
            'category_id' => $category->id,
            'type' => 'expense',
        ]);
        $data = ['name' => 'Mercado', 'type' => 'income'];

        $this->actingAs($user)->put(route('categories.update', $category), $data)
            ->assertSessionHasErrors('type');
        $this->assertSame('expense', $category->fresh()->type);

        // Os demais campos continuam editáveis
        $this->put(route('categories.update', $category), ['type' => 'expense'] + $data)
            ->assertSessionHasNoErrors();
        $this->assertSame('Mercado', $category->fresh()->name);

        // Quem não é dono recebe 403, sem saber se a categoria está em uso
        $this->actingAs(User::factory()->create())
            ->put(route('categories.update', $category), $data)
            ->assertForbidden();
    }

    public function test_deleting_a_category_in_use_is_reported_as_an_error(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $user->id]);
        Transaction::factory()->create(['created_by' => $user->id, 'category_id' => $category->id]);

        // `errors` faz o Inertia chamar onError em vez de onSuccess
        $this->actingAs($user)->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('error')
            ->assertSessionHasErrors('http_error');
        $this->assertModelExists($category);
    }

    public function test_category_seeder_can_run_twice(): void
    {
        $this->seed(CategorySeeder::class);
        $total = Category::count();
        Category::where('name', 'Lazer')->update(['color' => '#123456']);

        $this->seed(CategorySeeder::class);

        $this->assertSame($total, Category::count());
        $this->assertSame('#123456', Category::where('name', 'Lazer')->value('color'));
    }

    public function test_category_seeder_replaces_old_emojis_only_on_default_categories(): void
    {
        $this->seed(CategorySeeder::class);
        Category::where('name', 'Lazer')->update(['icon' => '🎬', 'color' => '#123456', 'is_active' => false]);
        Category::where('name', 'Moradia')->update(['icon' => 'ion-business-outline']);
        $own = Category::factory()->expense()->create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Lazer',
            'icon' => '🎮',
        ]);

        $this->seed(CategorySeeder::class);

        $leisure = Category::whereNull('user_id')->where('name', 'Lazer')->sole();
        $this->assertSame('ion-film-outline', $leisure->icon);
        $this->assertSame('#123456', $leisure->color);
        $this->assertFalse((bool) $leisure->is_active);
        $this->assertSame('ion-business-outline', Category::where('name', 'Moradia')->value('icon'));
        $this->assertSame('🎮', $own->fresh()->icon);
    }

    public function test_icons_are_never_emojis(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->expense()->create(['user_id' => $user->id, 'icon' => 'ion-paw-outline']);
        $data = ['name' => 'Thor', 'type' => 'expense'];
        $goal = ['name' => 'Viagem', 'target_amount' => 100, 'priority' => 'medium', 'color' => '#123456'];

        foreach (['🐶', '⋯', 'pata de cão'] as $icon) {
            $this->actingAs($user)->post(route('categories.store'), $data + ['icon' => $icon])->assertSessionHasErrors('icon');
            $this->actingAs($user)->put(route('categories.update', $category), $data + ['icon' => $icon])->assertSessionHasErrors('icon');
            $this->actingAs($user)->post(route('goals.store'), $goal + ['icon' => $icon])->assertSessionHasErrors('icon');
        }
        $this->assertSame('ion-paw-outline', $category->fresh()->icon);

        $this->actingAs($user)->post(route('categories.store'), $data + ['icon' => 'ion-paw-outline'])->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('categories.store'), ['name' => 'Sem ícone'] + $data)->assertSessionHasNoErrors();

        // Nenhuma tela traz emoji fixo
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('js'), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', file_get_contents($file), $file->getPathname());
        }
    }

    public function test_password_reset_email_is_in_portuguese(): void
    {
        app()->setLocale('pt_BR');
        $user = User::factory()->create();

        $mail = (new ResetPassword('token'))->toMail($user);
        $html = (string) $mail->render();

        $this->assertSame('Redefinição de senha', $mail->subject);
        foreach (['Hello!', 'Regards,', 'Reset Password', 'You are receiving', 'If you did not', 'having trouble', 'All rights reserved'] as $english) {
            $this->assertStringNotContainsString($english, $html);
        }
    }

    public function test_dashboard_period_names_a_full_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 12:00:00'));
        $user = User::factory()->create();
        Transaction::factory()->create([
            'created_by' => $user->id,
            'type' => 'income',
            'status' => 'approved',
            'amount' => 70,
            'date' => '2026-10-31',
        ]);
        $visit = fn (string $query) => $this->props($this->actingAs($user)->get('/dashboard'.$query));

        $october = $visit('?period=custom&start_date=2026-10-01&end_date=2026-10-31');
        $this->assertSame('Outubro de 2026', $october['periodInfo']['description']);
        $this->assertSame('2026-10', $october['periodInfo']['month']);
        $this->assertSame('2026-12', $october['periodInfo']['current_month']);
        $this->assertEquals(70, $october['dashboard']['individual']['approved_income']);

        $this->assertSame('2026-12', $visit('')['periodInfo']['month']);
        $this->assertSame('2026-11', $visit('?period=last')['periodInfo']['month']);

        // Fevereiro tem 28 dias; faixas e meses incompletos não viram mês
        $this->assertSame('2026-02', $visit('?period=custom&start_date=2026-02-01&end_date=2026-02-28')['periodInfo']['month']);
        foreach (['?period=last3', '?period=year', '?period=custom&start_date=2026-10-01&end_date=2026-10-30'] as $query) {
            $this->assertNull($visit($query)['periodInfo']['month'], $query);
        }
        $this->assertSame('01/10/2026 - 30/10/2026', $visit('?period=custom&start_date=2026-10-01&end_date=2026-10-30')['periodInfo']['description']);
    }

    public function test_goal_deadline_separates_overdue_from_upcoming(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 15:00:00'));
        $user = User::factory()->create();
        $goal = fn (string $date, int $current = 10) => FinancialGoal::create([
            'name' => 'Viagem',
            'priority' => 'medium',
            'user_id' => $user->id,
            'status' => 'active',
            'target_amount' => 100,
            'current_amount' => $current,
            'target_date' => $date,
        ]);
        $service = app(GoalService::class);

        foreach ([
            '2026-08-16' => [true, false, -132],
            '2026-12-25' => [true, false, -1],
            '2026-12-26' => [false, true, 0],
            '2027-01-10' => [false, true, 15],
            '2027-06-01' => [false, false, 157],
        ] as $date => $expected) {
            $progress = $service->calculateProgress($goal($date));
            $this->assertSame($expected, [$progress['overdue'], $progress['upcoming'], $progress['days_left']], $date);
        }

        // Atingida antes do prazo não conta como vencida
        $this->assertFalse($service->calculateProgress($goal('2026-08-16', 100))['overdue']);

        $statistics = $service->getGoalStatistics($user);
        $this->assertSame(2, $statistics['overdue']);
        $this->assertSame(2, $statistics['upcoming']);
    }

    /** @return array{0: User, 1: User} */
    private function couple(): array
    {
        $partner = User::factory()->create(['email' => 'parceiro@example.test']);
        $user = User::factory()->create(['partner_id' => $partner->id]);
        $partner->update(['partner_id' => $user->id]);

        return [$user, $partner];
    }

    private function props($response): array
    {
        $response->assertOk();

        return json_decode(json_encode($response->viewData('page')), true)['props'];
    }

    /** @test */
    public function the_app_picks_the_color_of_new_categories()
    {
        $this->seed(CategorySeeder::class);
        $user = User::factory()->create();
        $create = fn (string $name) => $this->actingAs($user)
            ->post(route('categories.store'), ['name' => $name, 'type' => 'expense', 'color' => '#FFFFFF'])
            ->assertSessionHasNoErrors();

        // A prévia mostra a mesma cor que será gravada, e a enviada pelo navegador é ignorada
        $preview = $this->props($this->actingAs($user)->get(route('categories.create')))['color'];
        $create('Mercado');
        $this->assertSame($preview, Category::where('name', 'Mercado')->value('color'));
        $this->assertContains($preview, ColorPaletteService::PALETTE);

        // Categorias de outra pessoa não contam, e as cores não se repetem enquanto houver outra menos usada
        Category::factory()->count(5)->create(['color' => '#EC4899']);
        $create('Pets');
        $create('Presentes');
        $this->assertCount(3, Category::where('user_id', $user->id)->pluck('color')->unique());
    }

    /** @test */
    public function category_color_is_shown_but_never_asked_nor_overwritten()
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $user->id, 'color' => '#123456']);

        $this->actingAs($user)
            ->put(route('categories.update', $category), ['name' => 'Mercado', 'type' => 'expense', 'color' => '#FFFFFF'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Mercado', $category->fresh()->name);
        $this->assertSame('#123456', $category->fresh()->color);

        foreach (['Components/CategoryForm', 'Pages/Categories/Create', 'Pages/Categories/Edit'] as $file) {
            $this->assertStringNotContainsString('ColorSelector', file_get_contents(resource_path("js/{$file}.vue")), $file);
        }
        foreach (['Components/CategoryForm', 'Components/ShowTransactionModal', 'Components/Transactions/TransactionForm', 'Components/Transactions/TransactionListItem', 'Components/Dashboard/DashboardRecentTransactions', 'Components/Dashboard/DashboardCollaborationPending', 'Pages/Categories/Index', 'Pages/Categories/Show'] as $file) {
            $source = file_get_contents(resource_path("js/{$file}.vue"));
            $this->assertSame(substr_count($source, '<CategoryIcon'), preg_match_all('/<CategoryIcon[^>]*:color=/', $source), $file);
        }
    }

    /** @test */
    public function category_seeder_replaces_only_the_original_confusing_colors()
    {
        $this->seed(CategorySeeder::class);
        $color = fn (string $name) => Category::whereNull('user_id')->where('name', $name)->value('color');
        Category::where('name', 'Saúde')->update(['color' => '#10B981']);
        Category::where('name', 'Roupas')->update(['color' => '#123456']);

        $this->seed(CategorySeeder::class);

        $this->assertSame('#D946EF', $color('Saúde'));
        $this->assertSame('#123456', $color('Roupas'));
        $this->assertSame('#3B82F6', $color('Transporte'));
    }

    /** @test */
    public function the_app_picks_the_color_of_new_goals()
    {
        $user = User::factory()->create();
        foreach (['Viagem', 'Reserva'] as $name) {
            $this->actingAs($user)
                ->post(route('goals.store'), ['name' => $name, 'target_amount' => '1500.00', 'priority' => 'medium', 'color' => '#FFFFFF'])
                ->assertSessionHasNoErrors();
        }

        $colors = FinancialGoal::where('user_id', $user->id)->pluck('color');
        $this->assertCount(2, $colors->unique());
        $this->assertEmpty($colors->diff(ColorPaletteService::PALETTE));

        // Editar não troca a cor
        $goal = FinancialGoal::where('name', 'Viagem')->sole();
        $this->actingAs($user)->put(route('goals.update', $goal), ['name' => 'Viagem 2', 'color' => '#FFFFFF'])->assertSessionHasNoErrors();
        $this->assertSame($goal->color, $goal->fresh()->color);
        $this->assertSame('Viagem 2', $goal->fresh()->name);
    }

    /** @test */
    public function money_fields_use_the_currency_input()
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('js'), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $this->assertStringNotContainsString('type="number"', file_get_contents($file), $file->getPathname());
        }
    }
}
