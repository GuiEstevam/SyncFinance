<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function authenticated_user_can_view_categories_index()
    {
        // Criar algumas categorias
        Category::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Categories/Index')
            ->has('categories')
            ->has('canCreate')
        );
    }

    /** @test */
    public function authenticated_user_can_view_create_category_form()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.create'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Categories/Create')
            ->has('form')
        );
    }

    /** @test */
    public function authenticated_user_can_create_category()
    {
        $categoryData = [
            'name' => 'Nova Categoria',
            'type' => 'expense',
            'color' => '#FF0000',
            'icon' => '🛒',
            'description' => 'Categoria de teste',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('categories.store'), $categoryData);

        $response->assertRedirect(route('categories.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('categories', $categoryData + [
            'user_id' => $this->user->id,
            'is_active' => true,
        ]);

        // A listagem marca como personalizada a categoria que tem dono
        $this->actingAs($this->user)
            ->get(route('categories.index'))
            ->assertInertia(fn ($page) => $page->has('categories.expense', 1)
                ->where('categories.expense.0.name', 'Nova Categoria')
                ->where('categories.expense.0.is_custom', true)
            );
    }

    /** @test */
    public function authenticated_user_can_view_category_details()
    {
        $category = Category::factory()->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->get(route('categories.show', $category));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Categories/Show')
            ->has('category')
        );
    }

    /** @test */
    public function authenticated_user_can_view_edit_category_form()
    {
        $category = Category::factory()->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->get(route('categories.edit', $category));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Categories/Edit')
            ->has('form')
        );
    }

    /** @test */
    public function authenticated_user_can_update_category()
    {
        $category = Category::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Categoria Original',
        ]);

        $updateData = [
            'name' => 'Categoria Atualizada',
            'type' => 'income',
            'color' => '#00FF00',
            'icon' => '💰',
            'description' => 'Descrição atualizada',
        ];

        $response = $this->actingAs($this->user)
            ->put(route('categories.update', $category), $updateData);

        $response->assertRedirect(route('categories.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('categories', $updateData + [
            'id' => $category->id,
            'user_id' => $this->user->id,
        ]);
    }

    /** @test */
    public function authenticated_user_can_toggle_category_status()
    {
        $category = Category::factory()->create([
            'user_id' => $this->user->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->patch(route('categories.toggle', $category));

        $response->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'is_active' => false,
        ]);
    }

    /** @test */
    public function authenticated_user_can_delete_category()
    {
        $category = Category::factory()->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->delete(route('categories.destroy', $category));

        $response->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }

    /** @test */
    public function user_cannot_access_other_users_categories()
    {
        $otherUser = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($this->user)
            ->get(route('categories.show', $category));

        $response->assertStatus(403);
    }

    /** @test */
    public function user_cannot_update_other_users_categories()
    {
        $otherUser = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $otherUser->id]);
        $original = $category->fresh()->getAttributes();

        // Dados válidos: o 403 tem de vir da autorização, não da validação
        $response = $this->actingAs($this->user)
            ->put(route('categories.update', $category), [
                'name' => 'Tentativa de Hack',
                'type' => 'expense',
                'color' => '#000000',
                'icon' => '💀',
                'description' => 'Alteração indevida',
            ]);

        $response->assertStatus(403);
        $this->assertSame($original, $category->fresh()->getAttributes());
    }

    /** @test */
    public function user_cannot_delete_other_users_categories()
    {
        $otherUser = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($this->user)
            ->delete(route('categories.destroy', $category));

        $response->assertStatus(403);
    }

    /** @test */
    public function guest_cannot_access_categories()
    {
        $response = $this->get(route('categories.index'));
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function category_creation_requires_valid_data()
    {
        $response = $this->actingAs($this->user)
            ->post(route('categories.store'), []);

        $response->assertSessionHasErrors(['name', 'type']);
    }

    /** @test */
    public function category_name_is_required()
    {
        $response = $this->actingAs($this->user)
            ->post(route('categories.store'), [
                'type' => 'expense',
            ]);

        $response->assertSessionHasErrors(['name']);
    }

    /** @test */
    public function category_type_must_be_valid()
    {
        $response = $this->actingAs($this->user)
            ->post(route('categories.store'), [
                'name' => 'Test Category',
                'type' => 'invalid_type',
            ]);

        $response->assertSessionHasErrors(['type']);
    }
}
