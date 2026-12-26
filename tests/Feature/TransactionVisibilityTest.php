<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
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
}
