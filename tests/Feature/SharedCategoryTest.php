<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RN010.5 e RN011.5: o parceiro vê e usa a categoria, só quem criou altera.
 */
class SharedCategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $partner;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['name' => 'Ana']);
        $this->partner = User::factory()->create(['name' => 'Bruno', 'partner_id' => $this->owner->id]);
        $this->owner->update(['partner_id' => $this->partner->id]);
        $this->category = $this->categoryOf($this->owner, 'Mercado');
    }

    public function test_list_shows_the_partner_categories_with_their_name_and_without_actions(): void
    {
        $own = $this->categoryOf($this->partner, 'Mercado');
        $default = $this->categoryOf(null, 'Casa');
        $this->categoryOf(User::factory()->create(), 'De estranho');
        $this->categoryOf($this->owner, 'Desativada dela', false);

        $list = collect($this->props(route('categories.index'), $this->partner)['categories']['expense'])->keyBy('id');

        $this->assertEqualsCanonicalizing([$this->category->id, $own->id, $default->id], $list->keys()->all());
        $this->assertSame(['Ana', false], [$list[$this->category->id]['partner_name'], $list[$this->category->id]['can_edit']]);
        $this->assertSame([null, true], [$list[$own->id]['partner_name'], $list[$own->id]['can_edit']]);
        $this->assertSame([null, false], [$list[$default->id]['partner_name'], $list[$default->id]['can_edit']]);
    }

    public function test_transaction_form_offers_the_partner_categories(): void
    {
        $this->categoryOf(User::factory()->create(), 'De estranho');
        $this->categoryOf($this->owner, 'Desativada', false);

        foreach (['transactions.index', 'dashboard'] as $route) {
            $props = $this->props(route($route), $this->partner);

            $this->assertSame([$this->category->id], array_column($props['categories']['expense'], 'id'), $route);
            $this->assertSame('Ana', $props['categories']['expense'][0]['partner_name'], $route);
        }

        $this->assertSame(1, $props['stats']['total_categories']);
        $this->assertNull($this->props(route('transactions.index'), $this->owner)['categories']['expense'][0]['partner_name']);
    }

    public function test_partner_can_use_the_category_in_a_transaction(): void
    {
        $this->actingAs($this->partner)
            ->post(route('transactions.store'), $this->payload($this->category))
            ->assertSessionHasNoErrors();

        $transaction = Transaction::sole();
        $this->assertSame([$this->partner->id, $this->category->id], [$transaction->created_by, $transaction->category_id]);

        $other = $this->categoryOf($this->owner, 'Farmácia');
        $this->put(route('transactions.update', $transaction), $this->payload($other))->assertSessionHasNoErrors();
        $this->assertSame($other->id, $transaction->fresh()->category_id);
    }

    public function test_inactive_partner_category_and_stranger_category_are_refused(): void
    {
        $transaction = $this->transactionOf($this->partner, $this->categoryOf($this->partner, 'Própria'));

        foreach ([$this->categoryOf($this->owner, 'Desativada', false), $this->categoryOf(User::factory()->create(), 'De estranho')] as $refused) {
            $this->actingAs($this->partner)
                ->post(route('transactions.store'), $this->payload($refused))
                ->assertSessionHasErrors('category_id');
            $this->put(route('transactions.update', $transaction), $this->payload($refused))
                ->assertSessionHasErrors('category_id');
        }

        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_only_who_created_the_category_can_change_it(): void
    {
        $props = $this->props(route('categories.show', $this->category), $this->partner);
        $this->assertSame(['Ana', false], [$props['category']['partner_name'], $props['category']['can_edit']]);

        $data = ['name' => 'Trocado', 'type' => 'expense', 'icon' => 'cart-outline'];
        $this->get(route('categories.edit', $this->category))->assertForbidden();
        $this->put(route('categories.update', $this->category), $data)->assertForbidden();
        $this->patch(route('categories.toggle', $this->category))->assertForbidden();
        $this->delete(route('categories.destroy', $this->category))->assertForbidden();

        $this->assertSame(['Mercado', true], [$this->category->fresh()->name, $this->category->fresh()->is_active]);
    }

    public function test_owner_cannot_delete_a_category_used_by_the_partner(): void
    {
        $this->transactionOf($this->partner, $this->category);

        $this->actingAs($this->owner)
            ->delete(route('categories.destroy', $this->category))
            ->assertSessionHasErrors('http_error');

        $this->assertModelExists($this->category);
    }

    public function test_unlinking_stops_the_sharing_and_keeps_existing_transactions(): void
    {
        $transaction = $this->transactionOf($this->partner, $this->category);

        $this->actingAs($this->owner)->delete(route('partner.unlink'))->assertSessionHasNoErrors();
        $former = $this->partner->fresh();

        $this->actingAs($former)->get(route('categories.show', $this->category))->assertForbidden();
        $this->post(route('transactions.store'), $this->payload($this->category))->assertSessionHasErrors('category_id');

        // A transação que já usava a categoria continua com ela e pode ser corrigida
        $this->put(route('transactions.update', $transaction), ['description' => 'Corrigida'] + $this->payload($this->category))
            ->assertSessionHasNoErrors();
        $this->assertSame(['Corrigida', $this->category->id], [$transaction->fresh()->description, $transaction->fresh()->category_id]);
    }

    private function categoryOf(?User $user, string $name, bool $active = true): Category
    {
        return Category::factory()->expense()->create(['user_id' => $user?->id, 'name' => $name, 'is_active' => $active]);
    }

    private function transactionOf(User $user, Category $category): Transaction
    {
        return Transaction::factory()->expense()->pending()->create(['created_by' => $user->id, 'category_id' => $category->id]);
    }

    private function payload(Category $category): array
    {
        return [
            'description' => 'Compra',
            'amount' => 10,
            'type' => 'expense',
            'category_id' => $category->id,
            'date' => today()->toDateString(),
        ];
    }

    private function props(string $url, User $user): array
    {
        $response = $this->actingAs($user)->get($url)->assertOk();

        return json_decode(json_encode($response->viewData('page')), true)['props'];
    }
}
