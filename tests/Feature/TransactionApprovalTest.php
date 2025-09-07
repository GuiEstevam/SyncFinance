<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class TransactionApprovalTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user1;
    protected $user2;
    protected $category;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user1 = User::factory()->create();
        $this->user2 = User::factory()->create([
            'partner_id' => $this->user1->id, // user2 é parceiro de user1
        ]);
        $this->user1->update(['partner_id' => $this->user2->id]); // user1 é parceiro de user2
        
        $this->category = Category::factory()->create([
            'user_id' => $this->user1->id,
            'type' => 'expense',
        ]);
    }

    /**
     * @test
     */
    public function partner_can_approve_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user2)
            ->patch(route('transactions.approve', $transaction));

        $response->assertRedirect(route('transactions.show', $transaction));
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'approved',
            'approved_by' => $this->user2->id,
        ]);
    }

    /**
     * @test
     */
    public function partner_can_reject_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user2)
            ->patch(route('transactions.reject', $transaction));

        $response->assertRedirect(route('transactions.show', $transaction));
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'rejected',
            'approved_by' => $this->user2->id,
        ]);
    }

    /**
     * @test
     */
    public function user_cannot_approve_own_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user1)
            ->patch(route('transactions.approve', $transaction));

        $response->assertStatus(403);
    }

    /**
     * @test
     */
    public function user_cannot_reject_own_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user1)
            ->patch(route('transactions.reject', $transaction));

        $response->assertStatus(403);
    }

    /**
     * @test
     */
    public function cannot_approve_already_approved_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'approved',
            'approved_by' => $this->user2->id,
        ]);

        $response = $this->actingAs($this->user2)
            ->patch(route('transactions.approve', $transaction));

        $response->assertStatus(403);
    }

    /**
     * @test
     */
    public function cannot_reject_already_rejected_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'rejected',
            'approved_by' => $this->user2->id,
        ]);

        $response = $this->actingAs($this->user2)
            ->patch(route('transactions.reject', $transaction));

        $response->assertStatus(403);
    }

    /**
     * @test
     */
    public function partner_can_view_pending_transactions()
    {
        Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user2)
            ->get(route('transactions.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('Transactions/Index')
                ->has('transactions')
        );
    }

    /**
     * @test
     */
    public function partner_can_view_transaction_details()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user2)
            ->get(route('transactions.show', $transaction));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('Transactions/Show')
                ->has('transaction')
        );
    }

    /**
     * @test
     */
    public function approval_sets_approved_at_timestamp()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->user2)
            ->patch(route('transactions.approve', $transaction));

        $transaction->refresh();
        $this->assertNotNull($transaction->approved_at);
    }

    /**
     * @test
     */
    public function rejection_sets_approved_at_timestamp()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->user2)
            ->patch(route('transactions.reject', $transaction));

        $transaction->refresh();
        $this->assertNotNull($transaction->approved_at);
    }
}