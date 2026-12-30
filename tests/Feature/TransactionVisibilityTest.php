<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionComment;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $partner;

    private User $stranger;

    private Transaction $own;

    private Transaction $fromPartner;

    private Transaction $fromStranger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->partner = User::factory()->create(['partner_id' => $this->user->id]);
        $this->user->update(['partner_id' => $this->partner->id]);
        $this->stranger = User::factory()->create();

        $category = Category::factory()->create(['user_id' => null]);
        $create = fn (User $creator) => Transaction::factory()->create([
            'created_by' => $creator->id,
            'category_id' => $category->id,
        ]);

        $this->own = $create($this->user);
        $this->fromPartner = $create($this->partner);
        $this->fromStranger = $create($this->stranger);
    }

    public function test_default_list_shows_only_the_couple(): void
    {
        $this->assertVisible($this->user, [], [$this->own, $this->fromPartner]);
    }

    public function test_both_tab_with_empty_filter_shows_only_the_couple(): void
    {
        $this->assertVisible($this->user, ['created_by' => ''], [$this->own, $this->fromPartner]);
    }

    public function test_own_tab_shows_only_own_transactions(): void
    {
        $this->assertVisible($this->user, ['created_by' => $this->user->id], [$this->own]);
    }

    public function test_partner_tab_shows_only_partner_transactions(): void
    {
        $this->assertVisible($this->user, ['created_by' => 'partner'], [$this->fromPartner]);
    }

    public function test_stranger_or_unknown_id_never_exposes_other_users(): void
    {
        foreach ([$this->stranger->id, 99999, 'qualquer'] as $value) {
            $this->assertVisible($this->user, ['created_by' => $value], [$this->own, $this->fromPartner]);
        }
    }

    public function test_partner_filter_without_partner_shows_only_own_transactions(): void
    {
        $this->assertVisible($this->stranger, ['created_by' => 'partner'], [$this->fromStranger]);
    }

    public function test_list_props_expose_only_public_fields_of_users(): void
    {
        $this->givePartnerPrivateData();
        $this->fromPartner->update(['approved_by' => $this->partner->id]);
        TransactionComment::create([
            'transaction_id' => $this->fromPartner->id,
            'user_id' => $this->partner->id,
            'comment' => 'Comentário do parceiro',
        ]);

        $response = $this->actingAs($this->user)->get(route('transactions.index', ['created_by' => 'partner']));

        $response->assertOk();
        $transaction = $response->viewData('page')['props']['transactions']['data'][0];

        $this->assertPublicUser($transaction['created_by']);
        $this->assertPublicUser($transaction['approved_by']);
        $this->assertPublicUser($transaction['comments'][0]['user']);
    }

    public function test_no_prop_of_the_list_exposes_the_partner_record(): void
    {
        $this->givePartnerPrivateData();
        $this->fromPartner->update(['approved_by' => $this->partner->id]);
        TransactionComment::create([
            'transaction_id' => $this->fromPartner->id,
            'user_id' => $this->partner->id,
            'comment' => 'Comentário do parceiro',
        ]);

        $response = $this->actingAs($this->user->fresh())->get(route('transactions.index'));

        $response->assertOk();
        $props = $response->viewData('page')['props'];
        $authUser = json_decode(json_encode($props['auth']['user']), true);

        $this->assertArrayNotHasKey('partner', $authUser);
        $this->assertStringNotContainsString($this->partner->email, json_encode($props));
        $this->assertSame($this->partner->name, $props['partnerName']);
    }

    public function test_service_returns_transactions_with_only_public_fields_of_users(): void
    {
        $this->givePartnerPrivateData();
        $this->fromPartner->update(['approved_by' => $this->partner->id, 'status' => 'pending']);
        TransactionComment::create([
            'transaction_id' => $this->fromPartner->id,
            'user_id' => $this->partner->id,
            'comment' => 'Comentário do parceiro',
        ]);
        $service = app(TransactionService::class);

        $updated = $service->updateTransaction($this->fromPartner, ['description' => 'Nova'], $this->partner->fresh())->toArray();
        $created = $service->createTransaction($this->partner->fresh(), [
            'amount' => 10,
            'type' => 'expense',
            'category_id' => $this->fromPartner->category_id,
            'description' => 'Criada',
            'date' => now()->toDateString(),
        ])->toArray();

        $this->assertPublicUser($updated['created_by']);
        $this->assertPublicUser($updated['approved_by']);
        $this->assertPublicUser($updated['comments'][0]['user']);
        $this->assertPublicUser($created['created_by']);
    }

    public function test_comment_sync_exposes_only_public_fields_of_the_author(): void
    {
        $this->givePartnerPrivateData();
        $index = route('transactions.index');

        $this->actingAs($this->partner)
            ->from($index)
            ->post(route('comments.store', $this->own), ['comment' => 'Novo'])
            ->assertRedirect($index);
        $this->assertCommentSync('created');

        $comment = TransactionComment::where('user_id', $this->partner->id)->firstOrFail();

        $this->actingAs($this->partner)
            ->from($index)
            ->patch(route('comments.update', $comment), ['comment' => 'Editado'])
            ->assertRedirect($index);
        $this->assertCommentSync('updated');
    }

    private function assertCommentSync(string $action): void
    {
        $sync = $this->get(route('transactions.index'))->viewData('page')['props']['flash']['comment_sync'];
        $sync = json_decode(json_encode($sync), true);

        $this->assertSame($action, $sync['action']);
        $this->assertPublicUser($sync['comment']['user']);
        $this->assertStringNotContainsString($this->partner->email, json_encode($sync));
    }

    private function givePartnerPrivateData(): void
    {
        $this->partner->forceFill([
            'monthly_budget' => 4321,
            'notification_preferences' => ['email' => true],
            'auto_approve_limit' => true,
            'auto_approve_amount' => 500,
            'profile_photo_path' => 'profile-photos/parceiro.jpg',
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertPublicUser(array $data): void
    {
        $this->assertEqualsCanonicalizing(['id', 'name', 'profile_photo_url'], array_keys($data));
        $this->assertSame($this->partner->id, $data['id']);
        $this->assertSame($this->partner->name, $data['name']);
        $this->assertStringEndsWith('profile-photos/parceiro.jpg', $data['profile_photo_url']);
    }

    /**
     * @param  array<int, Transaction>  $expected
     */
    private function assertVisible(User $viewer, array $query, array $expected): void
    {
        $response = $this->actingAs($viewer)->get(route('transactions.index', $query));

        $response->assertOk();
        $ids = collect($response->viewData('page')['props']['transactions']['data'])->pluck('id');

        $this->assertEqualsCanonicalizing(collect($expected)->pluck('id')->all(), $ids->all());
    }

    /** @test */
    public function tab_counts_cover_every_page_and_page_links_keep_the_filters()
    {
        $user = User::factory()->create();
        $partner = User::factory()->create(['partner_id' => $user->id]);
        $user->update(['partner_id' => $partner->id]);
        $category = Category::factory()->create(['user_id' => $user->id]);
        $create = fn (User $owner, int $count, string $status) => Transaction::factory()->count($count)
            ->create(['created_by' => $owner->id, 'category_id' => $category->id, 'status' => $status]);
        $create($user, 12, 'approved');
        $create($user, 1, 'pending');
        $create($partner, 11, 'approved');
        $create(User::factory()->create(), 1, 'approved');
        $props = fn (array $query) => $this->actingAs($user)
            ->get(route('transactions.index', $query))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame(['individual' => 13, 'partner' => 11, 'unified' => 24], $props([])['tabCounts']);

        // A aba não muda os números; os outros filtros, sim
        $filtered = $props(['created_by' => 'partner', 'status' => 'approved', 'open' => 1]);
        $this->assertSame(['individual' => 12, 'partner' => 11, 'unified' => 23], $filtered['tabCounts']);

        parse_str((string) parse_url($filtered['transactions']['next_page_url'], PHP_URL_QUERY), $next);
        $this->assertEquals(['created_by' => 'partner', 'status' => 'approved', 'page' => 2], $next);
    }
}
