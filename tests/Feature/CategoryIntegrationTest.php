<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function complete_category_lifecycle_works()
    {
        // 1. Acessar página de categorias
        $indexResponse = $this->actingAs($this->user)
            ->get(route('categories.index'));
        $indexResponse->assertStatus(200);

        // 2. Acessar formulário de criação
        $createResponse = $this->actingAs($this->user)
            ->get(route('categories.create'));
        $createResponse->assertStatus(200);

        // 3. Criar uma nova categoria
        $categoryData = [
            'name' => 'Categoria de Teste',
            'type' => 'expense',
            'color' => '#FF5733',
            'icon' => '🛒',
            'description' => 'Categoria para testes de integração'
        ];

        $storeResponse = $this->actingAs($this->user)
            ->post(route('categories.store'), $categoryData);
        $storeResponse->assertRedirect(route('categories.index'));

        // 4. Verificar se a categoria foi criada
        $this->assertDatabaseHas('categories', [
            'name' => 'Categoria de Teste',
            'type' => 'expense',
            'user_id' => $this->user->id,
            'is_custom' => true
        ]);

        $category = Category::where('name', 'Categoria de Teste')->first();

        // 5. Visualizar a categoria criada
        $showResponse = $this->actingAs($this->user)
            ->get(route('categories.show', $category));
        $showResponse->assertStatus(200);

        // 6. Acessar formulário de edição
        $editResponse = $this->actingAs($this->user)
            ->get(route('categories.edit', $category));
        $editResponse->assertStatus(200);

        // 7. Atualizar a categoria
        $updateData = [
            'name' => 'Categoria Atualizada',
            'type' => 'income',
            'color' => '#33FF57',
            'icon' => '💰',
            'description' => 'Categoria atualizada para testes'
        ];

        $updateResponse = $this->actingAs($this->user)
            ->put(route('categories.update', $category), $updateData);
        $updateResponse->assertRedirect(route('categories.show', $category));

        // 8. Verificar se a categoria foi atualizada
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Categoria Atualizada',
            'type' => 'income'
        ]);

        // 9. Alternar status da categoria
        $toggleResponse = $this->actingAs($this->user)
            ->patch(route('categories.toggle', $category));
        $toggleResponse->assertRedirect(route('categories.index'));

        // 10. Verificar se o status foi alterado
        $category->refresh();
        $this->assertFalse($category->is_active);

        // 11. Excluir a categoria
        $deleteResponse = $this->actingAs($this->user)
            ->delete(route('categories.destroy', $category));
        $deleteResponse->assertRedirect(route('categories.index'));

        // 12. Verificar se a categoria foi excluída
        $this->assertDatabaseMissing('categories', [
            'id' => $category->id
        ]);
    }

    /** @test */
    public function category_form_validation_works_correctly()
    {
        // Teste com dados inválidos
        $invalidData = [
            'name' => '', // Nome vazio
            'type' => 'invalid_type', // Tipo inválido
            'color' => 'invalid_color', // Cor inválida
        ];

        $response = $this->actingAs($this->user)
            ->post(route('categories.store'), $invalidData);

        $response->assertSessionHasErrors(['name', 'type']);
    }

    /** @test */
    public function category_seeder_data_is_available()
    {
        // Executar seeders
        $this->seed();

        // Verificar se existem categorias padrão
        $incomeCategories = Category::where('type', 'income')->where('is_custom', false)->get();
        $expenseCategories = Category::where('type', 'expense')->where('is_custom', false)->get();

        $this->assertGreaterThan(0, $incomeCategories->count());
        $this->assertGreaterThan(0, $expenseCategories->count());
    }

    /** @test */
    public function user_can_only_manage_own_categories()
    {
        $otherUser = User::factory()->create();
        $otherCategory = Category::factory()->create(['user_id' => $otherUser->id]);

        // Tentar acessar categoria de outro usuário
        $response = $this->actingAs($this->user)
            ->get(route('categories.show', $otherCategory));

        $response->assertStatus(403);
    }

    /** @test */
    public function category_index_shows_correct_data_structure()
    {
        // Criar algumas categorias
        Category::factory()->create(['type' => 'income', 'user_id' => $this->user->id]);
        Category::factory()->create(['type' => 'expense', 'user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->component('Categories/Index')
                ->has('categories.income')
                ->has('categories.expense')
                ->has('canCreate')
        );
    }

    /** @test */
    public function category_form_tabs_navigation_works()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.create'));

        $response->assertStatus(200);
        
        // Verificar se os elementos das abas estão presentes
        $response->assertSee('Informações Básicas', false);
        $response->assertSee('Aparência', false);
        $response->assertSee('Detalhes', false);
    }

    /** @test */
    public function category_preview_updates_correctly()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.create'));

        $response->assertStatus(200);
        
        // Verificar se a prévia está sendo renderizada
        $response->assertSee('Prévia da Categoria', false);
    }
}