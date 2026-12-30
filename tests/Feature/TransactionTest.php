<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'auto_approve_limit' => true,
            'auto_approve_amount' => 100.00,
        ]);

        $this->category = Category::factory()->create([
            'name' => 'Test Category',
            'type' => 'expense',
            'is_active' => true,
            'user_id' => $this->user->id,
        ]);
    }

    /** @test */
    public function user_can_create_transaction()
    {
        $transactionData = [
            'description' => 'Test Transaction',
            'amount' => 50.00,
            'type' => 'expense',
            'category_id' => $this->category->id,
            'date' => now()->format('Y-m-d'),
            'notes' => 'Test notes',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), $transactionData);

        $response->assertRedirect();
        $this->assertDatabaseHas('transactions', [
            'description' => 'Test Transaction',
            'amount' => 50.00,
            'type' => 'expense',
            'created_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function transaction_is_auto_approved_when_amount_is_within_limit()
    {
        $transactionData = [
            'description' => 'Auto Approved Transaction',
            'amount' => 50.00, // Dentro do limite de 100.00
            'type' => 'income',
            'category_id' => Category::factory()->income()->create(['user_id' => null])->id,
            'date' => now()->format('Y-m-d'),
        ];

        $this->actingAs($this->user)
            ->post(route('transactions.store'), $transactionData);

        $this->assertDatabaseHas('transactions', [
            'description' => 'Auto Approved Transaction',
            'status' => 'approved',
            'approved_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function transaction_is_pending_when_amount_exceeds_limit()
    {
        // Com parceiro: sem ele, a transação nasce aprovada e pode ser corrigida
        $this->user->update(['partner_id' => User::factory()->create()->id]);

        $transactionData = [
            'description' => 'Pending Transaction',
            'amount' => 150.00, // Acima do limite de 100.00
            'type' => 'expense',
            'category_id' => $this->category->id,
            'date' => now()->format('Y-m-d'),
        ];

        $this->actingAs($this->user)
            ->post(route('transactions.store'), $transactionData);

        $this->assertDatabaseHas('transactions', [
            'description' => 'Pending Transaction',
            'status' => 'pending',
            'approved_by' => null,
        ]);
    }

    /** @test */
    public function user_can_view_own_transactions()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.show', $transaction));

        $response->assertRedirect(route('transactions.index'));
    }

    /** @test */
    public function user_cannot_view_other_users_transactions()
    {
        $otherUser = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'created_by' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.show', $transaction));

        $response->assertStatus(403);
    }

    /** @test */
    public function user_can_edit_own_pending_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.edit', $transaction));

        $response->assertRedirect(route('transactions.index'));
    }

    /** @test */
    public function user_cannot_edit_approved_transaction()
    {
        // Com parceiro: sem ele, a transação nasce aprovada e pode ser corrigida
        $this->user->update(['partner_id' => User::factory()->create()->id]);

        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.edit', $transaction));

        $response->assertStatus(403);
    }

    /**
     * @test
     *
     * @dataProvider invalidCategories
     */
    public function user_cannot_create_transaction_with_invalid_category(string $case)
    {
        $category = $this->invalidCategory($case);

        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), $this->transactionPayload($category->id));

        $response->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('transactions', 0);
    }

    /**
     * @test
     *
     * @dataProvider invalidCategories
     */
    public function user_cannot_update_transaction_to_invalid_category(string $case)
    {
        $transaction = $this->pendingTransaction($this->category);
        $category = $this->invalidCategory($case);

        $response = $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction), $this->transactionPayload($category->id));

        $response->assertSessionHasErrors('category_id');
        $this->assertEquals($this->category->id, $transaction->fresh()->category_id);
    }

    public static function invalidCategories(): array
    {
        return [
            'privada de outro usuário' => ['foreign'],
            'inativa' => ['inactive'],
            'de outro tipo' => ['other_type'],
        ];
    }

    /** @test */
    public function user_can_create_transaction_with_global_category()
    {
        $category = Category::factory()->expense()->create(['user_id' => null]);

        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), $this->transactionPayload($category->id));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('transactions', ['category_id' => $category->id]);
    }

    /** @test */
    public function user_can_keep_inactive_category_already_used_by_the_transaction()
    {
        $transaction = $this->pendingTransaction($this->category);
        $this->category->update(['is_active' => false]);

        $response = $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction), $this->transactionPayload($this->category->id));

        $response->assertSessionHasNoErrors();
        $this->assertEquals('Categoria', $transaction->fresh()->description);
    }

    /** @test */
    public function user_cannot_keep_current_category_when_changing_the_type()
    {
        $transaction = $this->pendingTransaction($this->category);

        $response = $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction), $this->transactionPayload($this->category->id, 'income'));

        $response->assertSessionHasErrors('category_id');
        $this->assertEquals('expense', $transaction->fresh()->type);
    }

    /** @test */
    public function user_cannot_probe_category_of_another_users_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => User::factory()->create()->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction), $this->transactionPayload(999999));

        $response->assertForbidden();
    }

    private function invalidCategory(string $case): Category
    {
        $factory = Category::factory()->expense();

        return match ($case) {
            'foreign' => $factory->create(['user_id' => User::factory()]),
            'inactive' => $factory->inactive()->create(['user_id' => $this->user->id]),
            'other_type' => Category::factory()->income()->create(['user_id' => $this->user->id]),
        };
    }

    /** @test */
    public function form_receives_categories_grouped_by_type_with_icon()
    {
        Category::factory()->income()->create(['user_id' => null, 'name' => 'Salário']);

        foreach (['dashboard', 'transactions.index'] as $page) {
            $categories = $this->actingAs($this->user)->get(route($page))
                ->assertOk()
                ->viewData('page')['props']['categories'];
            $categories = json_decode(json_encode($categories), true);

            $this->assertEqualsCanonicalizing(['income', 'expense'], array_keys($categories), $page);
            foreach ($categories as $type => $list) {
                foreach ($list as $category) {
                    $this->assertSame($type, $category['type']);
                    $this->assertArrayHasKey('icon', $category);
                }
            }
        }
    }

    /** @test */
    public function create_and_edit_share_one_form_that_only_lists_categories_of_the_type()
    {
        $form = file_get_contents(resource_path('js/Components/Transactions/TransactionForm.vue'));

        $this->assertStringContainsString('v-for="category in availableCategories"', $form);
        $this->assertStringContainsString('props.categories[form.type]', $form);
        $this->assertStringNotContainsString('categories.income', $form);
        $this->assertStringNotContainsString('toISOString', $form);

        foreach (['Dashboard', 'Transactions/Index'] as $page) {
            $source = file_get_contents(resource_path("js/Pages/{$page}.vue"));
            $this->assertSame(2, substr_count($source, '<TransactionFormModal'), $page);
        }

        // Um atalho só: receita ou despesa se escolhe no formulário
        foreach (['BottomBar', 'Dashboard/DashboardQuickActions'] as $component) {
            $source = file_get_contents(resource_path("js/Components/{$component}.vue"));
            $this->assertSame(1, substr_count($source, 'Nova transação'), $component);
            $this->assertStringNotContainsString('Nova receita', $source);
            $this->assertStringNotContainsString('Nova despesa', $source);
        }
    }

    private function pendingTransaction(Category $category): Transaction
    {
        return Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $category->id,
            'type' => $category->type,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function amount_above_the_column_limit_or_with_extra_decimals_is_rejected()
    {
        $transaction = $this->pendingTransaction($this->category);
        $original = $transaction->amount;

        $cases = [
            '100000000' => 'O valor não pode passar de R$ 99.999.999,99.',
            '10.555' => 'O valor deve ter no máximo 2 casas decimais.',
        ];

        foreach ($cases as $amount => $message) {
            $payload = ['amount' => (string) $amount] + $this->transactionPayload($this->category->id);

            $this->actingAs($this->user)
                ->post(route('transactions.store'), $payload)
                ->assertSessionHasErrors(['amount' => $message]);

            $this->actingAs($this->user)
                ->put(route('transactions.update', $transaction), $payload)
                ->assertSessionHasErrors(['amount' => $message]);
        }

        $this->assertDatabaseCount('transactions', 1);
        $this->assertSame($original, $transaction->fresh()->amount);
    }

    /** @test */
    public function largest_amount_is_accepted()
    {
        $transaction = $this->pendingTransaction($this->category);
        $payload = ['amount' => '99999999.99'] + $this->transactionPayload($this->category->id);

        $this->actingAs($this->user)
            ->post(route('transactions.store'), $payload)
            ->assertSessionHasNoErrors();

        $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction), $payload)
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Transaction::where('amount', 99999999.99)->count());
    }

    private function transactionPayload(int $categoryId, string $type = 'expense'): array
    {
        return [
            'description' => 'Categoria',
            'amount' => 150.00,
            'type' => $type,
            'category_id' => $categoryId,
            'date' => now()->format('Y-m-d'),
        ];
    }

    /** @test */
    public function transaction_details_do_not_repeat_the_header()
    {
        $source = file_get_contents(resource_path('js/Components/ShowTransactionModal.vue'));

        // Valor, data, tipo e status aparecem uma vez só, no topo, e com texto também no celular
        foreach (['formatCurrency(localTransaction.amount)', 'formatDate(localTransaction.date)', '<span>{{ typeText }}</span>', '<span>{{ statusText }}</span>'] as $value) {
            $this->assertSame(1, substr_count($source, $value), $value);
        }
        $this->assertSame(1, substr_count($source, '{{ typeText }}'));
        $this->assertSame(1, substr_count($source, '{{ statusText }}'));
    }

    /** @test */
    public function comments_follow_the_theme()
    {
        foreach (['CommentForm', 'CommentItem', 'CommentList'] as $component) {
            $source = file_get_contents(resource_path("js/Components/Comments/{$component}.vue"));
            $this->assertDoesNotMatchRegularExpression('/(bg|text|border|ring)-(gray|blue|red|indigo)-\d/', $source, $component);
        }

        // Sem isto, a barra de rolagem fica branca no tema escuro
        $this->assertMatchesRegularExpression('/\[data-theme="dark"\] \{\s+color-scheme: dark;/', file_get_contents(resource_path('css/custom.css')));
    }
}
