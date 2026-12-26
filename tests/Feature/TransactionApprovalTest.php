<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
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
        $response->assertInertia(fn ($page) => $page->component('Transactions/Index')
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

    /** @test */
    public function transaction_without_partner_is_approved_on_creation()
    {
        $single = User::factory()->create(['auto_approve_limit' => false]);
        $category = Category::factory()->expense()->create(['user_id' => $single->id]);
        $payload = ['description' => 'Notebook', 'amount' => 5000, 'type' => 'expense', 'category_id' => $category->id, 'date' => now()->format('Y-m-d')];

        $this->actingAs($single)->post(route('transactions.store'), $payload)->assertSessionHasNoErrors();

        $transaction = Transaction::where('created_by', $single->id)->sole();
        $this->assertSame('approved', $transaction->status);

        // Com parceiro, a mesma transação espera a resposta
        $this->actingAs($this->user1)->post(route('transactions.store'), ['category_id' => $this->category->id] + $payload);
        $this->assertSame('pending', Transaction::where('created_by', $this->user1->id)->sole()->status);
    }

    /** @test */
    public function single_user_can_fix_or_delete_own_approved_transaction()
    {
        $single = User::factory()->create();
        $category = Category::factory()->expense()->create(['user_id' => $single->id]);
        $approved = fn (int $daysAgo) => Transaction::factory()->create([
            'created_by' => $single->id,
            'category_id' => $category->id,
            'type' => 'expense',
            'status' => 'approved',
            'approved_at' => now()->subDays($daysAgo),
        ]);
        $payload = ['description' => 'Corrigida', 'amount' => 10, 'type' => 'expense', 'category_id' => $category->id, 'date' => now()->format('Y-m-d')];
        [$recent, $old] = [$approved(5), $approved(31)];

        $this->actingAs($single)->put(route('transactions.update', $recent), $payload)->assertRedirect();
        $this->assertSame('Corrigida', $recent->fresh()->description);
        $this->assertSame('approved', $recent->fresh()->status);

        // RN008.1: depois de 30 dias não se edita
        $this->actingAs($single)->put(route('transactions.update', $old), $payload)->assertForbidden();

        $this->actingAs($single)->delete(route('transactions.destroy', $recent))->assertRedirect();
        $this->assertModelMissing($recent);
    }

    /** @test */
    public function partner_can_reject_transaction_and_creator_is_notified()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);
        $url = route('transactions.reject', $transaction);

        $this->actingAs($this->user1)->patch($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->patch($url)->assertForbidden();
        $this->assertSame('pending', $transaction->fresh()->status);

        $this->actingAs($this->user2)->patch($url)->assertRedirect(route('transactions.index'));
        $this->assertSame('rejected', $transaction->fresh()->status);
        $this->assertEquals(0, $this->user1->fresh()->getCurrentBalance());
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->user1->id, 'type' => 'transaction_rejected']);

        // Já respondida: não dá para aprovar nem editar, mas quem criou pode excluir
        $this->actingAs($this->user2)->patch(route('transactions.approve', $transaction))->assertForbidden();
        $this->actingAs($this->user1)->get(route('transactions.edit', $transaction))->assertForbidden();
        $this->actingAs($this->user2)->delete(route('transactions.destroy', $transaction))->assertForbidden();
        $this->actingAs($this->user1)->delete(route('transactions.destroy', $transaction))->assertRedirect();
        $this->assertModelMissing($transaction);
    }

    /** @test */
    public function single_user_cannot_reject()
    {
        $single = User::factory()->create();
        $transaction = Transaction::factory()->create(['created_by' => $single->id, 'status' => 'pending']);

        $this->actingAs($single)->patch(route('transactions.reject', $transaction))->assertForbidden();
    }

    /** @test */
    public function transaction_under_review_can_be_corrected_and_goes_back_to_the_partner()
    {
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'type' => 'expense',
            'status' => 'pending',
        ]);
        $payload = ['description' => 'Corrigida', 'amount' => 10, 'type' => 'expense', 'category_id' => $this->category->id, 'date' => now()->format('Y-m-d')];

        $this->actingAs($this->user2)->patch(route('transactions.request-review', $transaction));

        // Fica no Início dos dois, dizendo quem pediu
        foreach ([[$this->user1, true], [$this->user2, false]] as [$user, $isOwn]) {
            $pending = $this->actingAs($user)->get(route('dashboard'))->viewData('page')['props']['dashboard']['pending_for_approval'];
            $this->assertCount(1, $pending);
            $this->assertSame('under_review', $pending[0]['status']);
            $this->assertSame($isOwn, $pending[0]['is_own_transaction']);
            $this->assertSame($this->user2->name, $pending[0]['reviewed_by_name']);
        }

        // Só quem criou corrige, mesmo abaixo do limite de aprovação automática
        $this->user1->update(['auto_approve_limit' => true, 'auto_approve_amount' => 100]);
        $this->actingAs($this->user2)->put(route('transactions.update', $transaction), $payload)->assertForbidden();
        $this->actingAs($this->user1)->put(route('transactions.update', $transaction), $payload)->assertRedirect();

        $transaction->refresh();
        $this->assertSame(['Corrigida', 'pending', null], [$transaction->description, $transaction->status, $transaction->approved_by]);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->user2->id, 'type' => 'transaction_corrected']);

        // Editar uma pendente comum não avisa de novo
        $this->actingAs($this->user1)->put(route('transactions.update', $transaction), $payload);
        $this->assertDatabaseCount('notifications', 2);
    }

    /** @test */
    public function creator_can_delete_transaction_under_review()
    {
        $transaction = Transaction::factory()->create(['created_by' => $this->user1->id, 'category_id' => $this->category->id, 'status' => 'under_review']);

        $this->actingAs($this->user2)->delete(route('transactions.destroy', $transaction))->assertForbidden();
        $this->actingAs($this->user1)->delete(route('transactions.destroy', $transaction))->assertRedirect();
        $this->assertModelMissing($transaction);
    }

    /** @test */
    public function notification_opens_the_transaction_even_outside_the_first_page()
    {
        $old = Transaction::factory()->create(['created_by' => $this->user1->id, 'category_id' => $this->category->id, 'created_at' => now()->subYear()]);
        Transaction::factory()->count(12)->create(['created_by' => $this->user1->id, 'category_id' => $this->category->id]);
        $opened = fn (User $user) => $this->actingAs($user)
            ->get(route('transactions.index', ['open' => $old->id]))
            ->viewData('page')['props']['openTransaction'];

        $this->assertSame($old->id, $opened($this->user1)['id']);
        $this->assertSame($old->id, $opened($this->user2)['id']);
        $this->assertNull($opened(User::factory()->create()));

        // Na tela: o router do Inertia chama-se `router`, e marcar como lida responde JSON (só via axios)
        $this->assertStringNotContainsString('$router', file_get_contents(resource_path('js/Components/NotificationDropdown.vue')));
        $this->assertStringNotContainsString("router.patch(route('notifications.mark-read'", file_get_contents(resource_path('js/Pages/Notifications/Index.vue')));
    }
}
