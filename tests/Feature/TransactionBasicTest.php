<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class TransactionBasicTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;

    protected $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'expense',
        ]);
    }

    /**
     * @test
     */
    public function authenticated_user_can_view_transactions_index()
    {
        Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Transactions/Index')
            ->has('transactions')
            ->has('canCreate')
        );
    }

    /**
     * @test
     */
    public function authenticated_user_can_view_create_transaction_form()
    {
        $response = $this->actingAs($this->user)
            ->get(route('transactions.create'));

        $response->assertRedirect(route('transactions.index'));
    }

    /**
     * @test
     */
    public function authenticated_user_can_create_transaction()
    {
        // Com parceiro: sem ele, a transação nasce aprovada e pode ser corrigida
        $this->user->update(['partner_id' => User::factory()->create()->id]);

        $transactionData = [
            'description' => 'Supermercado',
            'amount' => 150.50,
            'type' => 'expense',
            'category_id' => $this->category->id,
            'date' => now()->format('Y-m-d'),
            'notes' => 'Compras do mês',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), $transactionData);

        $response->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('transactions', [
            'description' => 'Supermercado',
            'amount' => 150.50,
            'type' => 'expense',
            'category_id' => $this->category->id,
            'created_by' => $this->user->id,
            'status' => 'pending',
        ]);
    }

    /**
     * @test
     */
    public function authenticated_user_can_view_transaction_details()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.show', $transaction));

        $response->assertRedirect(route('transactions.index'));
    }

    /**
     * @test
     */
    public function authenticated_user_can_view_edit_transaction_form()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.edit', $transaction));

        $response->assertRedirect(route('transactions.index'));
    }

    /**
     * @test
     */
    public function authenticated_user_can_update_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $updateData = [
            'description' => 'Supermercado Atualizado',
            'amount' => 200.00,
            'type' => 'expense',
            'category_id' => $this->category->id,
            'date' => now()->format('Y-m-d'),
            'notes' => 'Compras atualizadas',
        ];

        $response = $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction), $updateData);

        $response->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'description' => 'Supermercado Atualizado',
            'amount' => 200.00,
        ]);
    }

    /**
     * @test
     */
    public function authenticated_user_can_delete_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('transactions.destroy', $transaction));

        $response->assertRedirect(route('transactions.index'));
        $this->assertDatabaseMissing('transactions', [
            'id' => $transaction->id,
        ]);
    }

    /**
     * @test
     */
    public function user_cannot_update_approved_transaction()
    {
        // Com parceiro: sem ele, a transação nasce aprovada e pode ser corrigida
        $this->user->update(['partner_id' => User::factory()->create()->id]);

        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.edit', $transaction));

        $response->assertStatus(403);
    }

    /**
     * @test
     */
    public function user_cannot_delete_approved_transaction()
    {
        // Com parceiro: sem ele, a transação nasce aprovada e pode ser corrigida
        $this->user->update(['partner_id' => User::factory()->create()->id]);

        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('transactions.destroy', $transaction));

        $response->assertStatus(403);
    }

    /**
     * @test
     */
    public function user_cannot_access_other_users_transactions()
    {
        $otherUser = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'created_by' => $otherUser->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.show', $transaction));

        $response->assertStatus(403);
    }

    /**
     * @test
     */
    public function guest_cannot_access_transactions()
    {
        $response = $this->get(route('transactions.index'));
        $response->assertRedirect('/login');

        $response = $this->get(route('transactions.create'));
        $response->assertRedirect('/login');
    }

    /**
     * @test
     */
    public function transaction_creation_requires_valid_data()
    {
        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), []);

        $response->assertSessionHasErrors([
            'description',
            'amount',
            'type',
            'category_id',
            'date',
        ]);
    }

    /**
     * @test
     */
    public function transaction_amount_must_be_positive()
    {
        $transactionData = [
            'description' => 'Teste',
            'amount' => -10,
            'type' => 'expense',
            'category_id' => $this->category->id,
            'date' => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), $transactionData);

        $response->assertSessionHasErrors(['amount']);
    }

    /**
     * @test
     */
    public function transaction_date_cannot_be_future()
    {
        $transactionData = [
            'description' => 'Teste',
            'amount' => 100,
            'type' => 'expense',
            'category_id' => $this->category->id,
            'date' => now()->addDay()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), $transactionData);

        $response->assertSessionHasErrors(['date']);
    }
}
