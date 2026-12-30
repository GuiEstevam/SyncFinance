<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Dashboard\DashboardBalanceCalculator;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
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
            ->patch(route('transactions.approve', $transaction), $this->seen($transaction));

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
            ->patch(route('transactions.approve', $transaction), $this->seen($transaction));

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
                ->patch(route('transactions.approve', $transaction), $this->seen($transaction))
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
        $summary = app(DashboardBalanceCalculator::class)->summarize($this->user1->transactions()->get());
        $this->assertEquals(0, $summary['real_balance']);
        $this->assertEquals(0, $summary['pending_balance']);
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

    /** @return array<string, array{string, string}> ação e quem a faz */
    public static function concurrentActions(): array
    {
        return [
            'aprovar' => ['approve', 'user2'],
            'recusar' => ['reject', 'user2'],
            'pedir revisão' => ['requestReview', 'user2'],
            'editar' => ['update', 'user1'],
            'excluir' => ['delete', 'user1'],
        ];
    }

    /**
     * @test
     *
     * @dataProvider concurrentActions
     */
    public function stale_object_does_not_overwrite_an_answer_already_given(string $action, string $actor)
    {
        $stale = $this->pendingTransaction();
        // Outra requisição aprovou depois de a transação ter sido lida
        Transaction::whereKey($stale->id)->update(['status' => 'approved', 'approved_by' => $this->user2->id, 'approved_at' => now()->subMinute()]);
        $before = Transaction::find($stale->id)->getAttributes();

        $this->assertActionRefused($action, $stale, $this->{$actor});

        $this->assertSame($before, Transaction::find($stale->id)->getAttributes());
        $this->assertDatabaseCount('notifications', 0);
    }

    /**
     * @test
     *
     * @dataProvider concurrentActions
     */
    public function action_on_a_transaction_already_deleted_is_refused(string $action, string $actor)
    {
        $stale = $this->pendingTransaction();
        Transaction::whereKey($stale->id)->delete();

        $this->assertActionRefused($action, $stale, $this->{$actor});

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    /** @test */
    public function refused_action_goes_back_to_the_screen_with_the_message()
    {
        $stale = $this->pendingTransaction();
        Transaction::whereKey($stale->id)->update(['status' => 'approved', 'approved_by' => $this->user2->id]);
        // Simula a corrida: a requisição leu a transação antes da aprovação
        Route::bind('transaction', fn () => $stale);

        $this->actingAs($this->user2)
            ->from(route('transactions.index'))
            ->patch(route('transactions.reject', $stale->id))
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHasErrors('http_error')
            ->assertSessionMissing('success');

        $this->assertSame('approved', Transaction::find($stale->id)->status);
        $this->assertDatabaseCount('notifications', 0);
    }

    public static function answeredTransactions(): array
    {
        return [
            'aprovar aprovada' => ['approve', 'approved', 'Esta transação já foi aprovada.'],
            'recusar aprovada' => ['reject', 'approved', 'Esta transação já foi aprovada.'],
            'aprovar recusada' => ['approve', 'rejected', 'Esta transação já foi recusada.'],
            'pedir revisão de novo' => ['request-review', 'under_review', 'Esta transação já está em revisão.'],
        ];
    }

    /**
     * @test
     *
     * @dataProvider answeredTransactions
     */
    public function answering_again_explains_what_happened(string $action, string $status, string $message)
    {
        $transaction = $this->pendingTransaction();
        $transaction->update(['status' => $status, 'approved_by' => $this->user2->id]);
        $send = fn (User $user) => $this->actingAs($user)
            ->from(route('transactions.index'))
            ->patch(route("transactions.{$action}", $transaction), [], ['X-Inertia' => 'true']);

        $send($this->user2)
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHasErrors(['http_error' => $message]);

        // Quem não poderia responder não fica sabendo do estado
        $send(User::factory()->create())
            ->assertSessionHasErrors(['http_error' => 'Você não tem permissão para realizar esta ação.']);

        $this->assertSame($status, $transaction->fresh()->status);
    }

    /** @test */
    public function update_follows_the_stored_status_and_not_the_stale_one()
    {
        $service = app(TransactionService::class);
        $stale = $this->pendingTransaction();
        Transaction::whereKey($stale->id)->update(['status' => 'under_review', 'approved_by' => $this->user2->id]);

        // O pedido de revisão chegou antes: a edição conta como correção e avisa o parceiro uma vez
        $service->updateTransaction($stale, ['description' => 'Corrigida'], $this->user1, $corrected);
        $this->assertTrue($corrected);
        $this->assertSame(['pending', null], [$stale->status, $stale->approved_by]);
        $this->assertDatabaseCount('notifications', 1);

        // Cópia antiga ainda em revisão: já foi corrigida, não avisa de novo
        $stale->setRawAttributes(array_merge($stale->getAttributes(), ['status' => 'under_review']), true);
        $service->updateTransaction($stale, ['description' => 'Outra'], $this->user1, $corrected);
        $this->assertFalse($corrected);
        $this->assertDatabaseCount('notifications', 1);
    }

    /** @return array<string, array{string, mixed}> campo alterado depois de a tela ter sido aberta */
    public static function changedFields(): array
    {
        return [
            'valor' => ['amount', 1000],
            'um centavo' => ['amount', 10.01],
            'tipo' => ['type', 'income'],
            'data' => ['date', '2020-01-01'],
            'categoria' => ['category_id', null],
        ];
    }

    /**
     * @test
     *
     * @dataProvider changedFields
     */
    public function approval_is_refused_when_the_transaction_changed_since_it_was_seen(string $field, mixed $value)
    {
        $transaction = $this->pendingTransaction();
        $transaction->update(['amount' => 10, 'type' => 'expense']);
        $seen = $this->seen($transaction);

        // Quem lançou edita com a tela da outra pessoa aberta
        $value ??= Category::factory()->expense()->create(['user_id' => $this->user1->id])->id;
        $this->actingAs($this->user1)->put(route('transactions.update', $transaction), array_merge($seen, [
            'description' => 'Editada',
            'category_id' => $field === 'type'
                ? Category::factory()->income()->create(['user_id' => $this->user1->id])->id
                : $seen['category_id'],
            $field => $value,
        ]))->assertSessionHasNoErrors();

        // Tipo muda junto com a categoria: só o tipo fica diferente do enviado
        if ($field === 'type') {
            $seen['category_id'] = $transaction->fresh()->category_id;
        }

        $this->actingAs($this->user2)
            ->from(route('transactions.index'))
            ->patch(route('transactions.approve', $transaction), $seen)
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHasErrors(['http_error' => 'Esta transação mudou enquanto você a via e a ação não foi aplicada. Atualize a tela e confira.'])
            ->assertSessionMissing('success');

        $this->assertSame(['pending', null], [$transaction->fresh()->status, $transaction->fresh()->approved_by]);
        $this->assertDatabaseCount('notifications', 0);

        // Com os dados atuais, aprova
        $this->actingAs($this->user2)
            ->patch(route('transactions.approve', $transaction), $this->seen($transaction->fresh()))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame('approved', $transaction->fresh()->status);
    }

    /** @test */
    public function approval_compares_with_the_stored_record_and_not_the_one_read_before()
    {
        $stale = $this->pendingTransaction();
        $seen = $this->seen($stale);
        Transaction::whereKey($stale->id)->update(['amount' => $stale->amount + 1]);
        // Simula a corrida: a edição chegou depois de a requisição ler a transação
        Route::bind('transaction', fn () => $stale);

        $this->actingAs($this->user2)
            ->patch(route('transactions.approve', $stale->id), $seen)
            ->assertSessionHasErrors('http_error');

        $this->assertSame('pending', Transaction::find($stale->id)->status);
        $this->assertDatabaseCount('notifications', 0);
    }

    /** @return array<string, array{mixed, string}> como o valor e a data chegam */
    public static function seenFormats(): array
    {
        return [
            'texto com centavos' => ['10.00', ''],
            'texto sem centavos' => ['10', ''],
            'número' => [10, ''],
            'data com hora' => [10.0, 'T00:00:00.000000Z'],
        ];
    }

    /**
     * @test
     *
     * @dataProvider seenFormats
     */
    public function approval_accepts_the_same_data_in_other_formats(mixed $amount, string $time)
    {
        $transaction = $this->pendingTransaction();
        $transaction->update(['amount' => 10]);
        $seen = $this->seen($transaction);

        $this->actingAs($this->user2)
            ->patchJson(route('transactions.approve', $transaction), array_merge($seen, ['amount' => $amount, 'date' => $seen['date'].$time]))
            ->assertRedirect(route('transactions.index'));

        $this->assertSame('approved', $transaction->fresh()->status);
    }

    /** @test */
    public function approval_without_the_seen_data_is_rejected_by_validation()
    {
        $transaction = $this->pendingTransaction();
        $url = route('transactions.approve', $transaction);

        $this->actingAs($this->user2)->patch($url)
            ->assertSessionHasErrors(['amount', 'type', 'date', 'category_id']);

        // Categoria nula vale, mas o campo precisa vir
        $this->actingAs($this->user2)->patch($url, Arr::except($this->seen($transaction), 'category_id'))
            ->assertSessionHasErrors('category_id');

        // Nula difere da categoria gravada
        $this->actingAs($this->user2)->patch($url, array_merge($this->seen($transaction), ['category_id' => null]))
            ->assertSessionHasErrors('http_error');

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
    }

    /** O que a tela envia ao aprovar: os dados como ela os exibe */
    private function seen(Transaction $transaction): array
    {
        return Arr::only($transaction->fresh()?->toArray() ?? $transaction->toArray(), ['amount', 'type', 'date', 'category_id']);
    }

    private function pendingTransaction(): Transaction
    {
        return Transaction::factory()->create([
            'created_by' => $this->user1->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ])->fresh();
    }

    private function assertActionRefused(string $action, Transaction $stale, User $actor): void
    {
        $service = app(TransactionService::class);

        try {
            match ($action) {
                'approve' => $service->approveTransaction($stale, $actor, $this->seen($stale)),
                'reject' => $service->rejectTransaction($stale, $actor),
                'requestReview' => $service->requestReview($stale, $actor),
                'update' => $service->updateTransaction($stale, ['description' => 'Sobrescrita'], $actor),
                'delete' => $service->deleteTransaction($stale, $actor),
            };
            $this->fail('A ação deveria ter sido recusada.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('http_error', $e->errors());
        }
    }
}
