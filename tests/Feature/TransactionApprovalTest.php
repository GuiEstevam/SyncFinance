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
            'partner_id' => $this->user1->id,
        ]);
        $this->user1->update(['partner_id' => $this->user2->id]);
        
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

        $response->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'approved',
            'approved_by' => $this->user2->id,
        ]);
    }

    /**
     * @test
     */
    public function partner_can_request_review_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user2)
            ->patch(route('transactions.request-review', $transaction));

        $response->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'under_review',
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
    public function user_cannot_request_review_own_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user1)
            ->patch(route('transactions.request-review', $transaction));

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
    public function cannot_request_review_already_reviewed_transaction()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'under_review',
            'approved_by' => $this->user2->id,
        ]);

        $response = $this->actingAs($this->user2)
            ->patch(route('transactions.request-review', $transaction));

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

        $response->assertRedirect(route('transactions.index'));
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
    public function request_review_sets_approved_at_timestamp()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->user2)
            ->patch(route('transactions.request-review', $transaction));

        $transaction->refresh();
        $this->assertNotNull($transaction->approved_at);
    }

    /**
     * @test
     */
    public function user_without_partner_can_approve_own_transaction()
    {
        $single = User::factory()->create();

        foreach (['pending', 'under_review'] as $status) {
            $transaction = Transaction::factory()->create([
                'created_by' => $single->id,
                'category_id' => $this->category->id,
                'status' => $status,
            ]);

            $this->actingAs($single)
                ->patch(route('transactions.approve', $transaction))
                ->assertRedirect(route('transactions.index'));

            $this->assertDatabaseHas('transactions', [
                'id' => $transaction->id,
                'status' => 'approved',
                'approved_by' => $single->id,
            ]);
        }
    }

    /**
     * @test
     */
    public function user_without_partner_cannot_approve_transaction_from_others()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $this->actingAs(User::factory()->create())
            ->patch(route('transactions.approve', $transaction))
            ->assertForbidden();
    }
}
