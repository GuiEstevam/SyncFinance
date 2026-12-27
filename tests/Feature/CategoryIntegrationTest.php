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
            'icon' => 'ion-cart-outline',
            'description' => 'Categoria para testes de integração',
        ];

        $storeResponse = $this->actingAs($this->user)
            ->post(route('categories.store'), $categoryData);
        $storeResponse->assertRedirect(route('categories.index'));

        // 4. Verificar se a categoria foi criada
        $this->assertDatabaseHas('categories', [
            'name' => 'Categoria de Teste',
            'type' => 'expense',
            'user_id' => $this->user->id,
            'is_active' => true,
        ]);

        $category = Category::where('name', 'Categoria de Teste')->first();

        // 5. Visualizar a categoria criada
        $showResponse = $this->actingAs($this->user)
            ->get(route('categories.show', $category));
        $showResponse->assertInertia(fn ($page) => $page->component('Categories/Show')
            ->where('category.id', $category->id)
            ->where('category.is_custom', true)
        );

        // 6. Acessar formulário de edição
        $editResponse = $this->actingAs($this->user)
            ->get(route('categories.edit', $category));
        $editResponse->assertInertia(fn ($page) => $page->component('Categories/Edit')
            ->where('form.name', 'Categoria de Teste')
            ->missing('form.color')
        );

        // 7. Atualizar a categoria
        $updateData = [
            'name' => 'Categoria Atualizada',
            'type' => 'income',
            'icon' => 'ion-cash-outline',
            'description' => 'Categoria atualizada para testes',
        ];

        $updateResponse = $this->actingAs($this->user)
            ->put(route('categories.update', $category), $updateData);
        $updateResponse->assertRedirect(route('categories.index'));

        // 8. Verificar se a categoria foi atualizada
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Categoria Atualizada',
            'type' => 'income',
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
            'id' => $category->id,
        ]);
    }

    /** @test */
    public function category_form_validation_works_correctly()
    {
        // Teste com dados inválidos
        $invalidData = [
            'name' => '', // Nome vazio
            'type' => 'invalid_type', // Tipo inválido
        ];

        $response = $this->actingAs($this->user)
            ->post(route('categories.store'), $invalidData);

        $response->assertSessionHasErrors(['name', 'type']);
    }

    /** @test */
    public function category_seeder_data_is_available()
    {
        $this->seed();

        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        // Um usuário novo enxerga as categorias padrão, sem a marca de personalizada
        $categories = $response->viewData('page')['props']['categories'];
        $income = collect($categories['income']);
        $expense = collect($categories['expense']);

        $this->assertCount(5, $income);
        $this->assertCount(10, $expense);
        $this->assertContains('Salário', $income->pluck('name'));
        $this->assertContains('Alimentação', $expense->pluck('name'));
        $this->assertSame([false], $income->concat($expense)->pluck('is_custom')->unique()->values()->all());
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
        $response->assertInertia(fn ($page) => $page->component('Categories/Index')
            ->has('categories.income')
            ->has('categories.expense')
            ->has('canCreate')
        );
    }

    /** @test */
    public function category_form_declares_the_three_tabs()
    {
        $this->actingAs($this->user)
            ->get(route('categories.create'))
            ->assertInertia(fn ($page) => $page->component('Categories/Create'));

        // Os campos só existem no componente Vue: o Inertia não os renderiza no servidor
        // A tela monta o próprio formulário e o entrega ao CategoryForm
        $page = $this->source('js/Pages/Categories/Create.vue');
        $this->assertStringContainsString('<CategoryForm', $page);
        $this->assertStringContainsString(':form="form"', $page);

        foreach (['name', 'type', 'icon', 'description'] as $field) {
            $this->assertMatchesRegularExpression("/\b{$field}: '/", $page, "Formulário sem {$field}");
        }

        $component = $this->source('js/Components/CategoryForm.vue');

        // Nome e descrição: rótulo ligado ao campo pelo id
        foreach (['name' => 'Nome', 'description' => 'Descrição (opcional)'] as $field => $label) {
            $this->assertStringContainsString("<InputLabel for=\"{$field}\" value=\"{$label}\" />", $component);
            $this->assertMatchesRegularExpression("/id=\"{$field}\"\s+v-model=\"form\.{$field}\"/", $component);
        }

        // Tipo e ícone: grupo com legenda
        $groups = ['Tipo' => 'v-model="form.type" type="radio"', 'Ícone' => '<IconSelector v-model="form.icon"'];

        foreach ($groups as $legend => $control) {
            $this->assertMatchesRegularExpression(
                "/<fieldset>\s*<legend[^>]*>{$legend}<\/legend>(?:(?!<\/fieldset>).)*?".preg_quote($control, '/').'/su',
                $component,
                "Campo {$legend} sem rótulo"
            );
        }

        foreach (['income', 'expense'] as $type) {
            $this->assertStringContainsString("{ value: '{$type}'", $component);
        }
    }

    /** @test */
    public function category_preview_is_bound_to_the_form_and_its_initial_values_are_accepted()
    {
        $component = $this->source('js/Components/CategoryForm.vue');

        // Só o trecho da prévia: o que ela mostra precisa vir do formulário
        $this->assertSame(1, preg_match('/>Prévia<\/p>(.*?)<Link\b/su', $component, $preview), 'Formulário sem prévia');
        $this->assertStringContainsString('<CategoryIcon :icon="form.icon" :color="color"', $preview[1]);
        $this->assertStringContainsString("{{ form.name || 'Nome da categoria' }}", $preview[1]);
        $this->assertStringContainsString("{{ form.type === 'income' ? 'Receita' : 'Despesa' }}", $preview[1]);

        // Valores com que a tela de criação abre (definidos no componente da página)
        $page = $this->source('js/Pages/Categories/Create.vue');
        $initial = [];

        foreach (['type', 'icon'] as $field) {
            $this->assertSame(1, preg_match("/{$field}: '([^']+)'/", $page, $match), "Valor inicial de {$field}");
            $initial[$field] = $match[1];
        }

        // Só o nome preenchido: o resto, como está na prévia, precisa ser aceito e gravado
        $this->actingAs($this->user)
            ->post(route('categories.store'), ['name' => 'Só o nome', 'description' => ''] + $initial)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', $initial + ['name' => 'Só o nome', 'user_id' => $this->user->id]);
    }

    private function source(string $path): string
    {
        return file_get_contents(resource_path($path));
    }
}
