<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function dashboard_page_loads_correctly()
    {
        $response = $this->actingAs($this->user)
            ->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->component('Dashboard')
                ->has('auth.user')
                ->has('stats')
                ->has('dashboard')
        );
    }

    /** @test */
    public function categories_index_page_loads_correctly()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->component('Categories/Index')
                ->has('categories')
                ->has('canCreate')
        );
    }

    /** @test */
    public function categories_create_page_loads_correctly()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.create'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->component('Categories/Create')
                ->has('form')
        );
    }

    /** @test */
    public function navigation_works_between_pages()
    {
        // Dashboard
        $dashboardResponse = $this->actingAs($this->user)
            ->get(route('dashboard'));
        $dashboardResponse->assertStatus(200);

        // Categories Index
        $categoriesResponse = $this->actingAs($this->user)
            ->get(route('categories.index'));
        $categoriesResponse->assertStatus(200);

        // Categories Create
        $createResponse = $this->actingAs($this->user)
            ->get(route('categories.create'));
        $createResponse->assertStatus(200);

        // Se chegou até aqui, a navegação funciona
        $this->assertTrue(true);
    }

    /** @test */
    public function theme_system_data_is_passed_to_frontend()
    {
        $response = $this->actingAs($this->user)
            ->get(route('dashboard'));

        $response->assertStatus(200);
        
        // Verificar se os dados do usuário estão sendo passados
        $response->assertInertia(fn ($page) => 
            $page->has('auth.user')
        );
    }

    /** @test */
    public function user_authentication_works_correctly()
    {
        // Usuário não autenticado não pode acessar dashboard
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));

        // Usuário autenticado pode acessar dashboard
        $response = $this->actingAs($this->user)
            ->get(route('dashboard'));
        $response->assertStatus(200);
    }

    /** @test */
    public function category_data_structure_is_correct()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        $response->assertStatus(200);
        
        // Verificar estrutura dos dados de categorias
        $response->assertInertia(fn ($page) => 
            $page->has('categories.income')
                ->has('categories.expense')
                ->has('canCreate')
        );
    }

    /** @test */
    public function form_data_structure_is_correct()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.create'));

        $response->assertStatus(200);
        
        // Verificar estrutura dos dados do formulário
        $response->assertInertia(fn ($page) => 
            $page->has('form.name')
                ->has('form.type')
                ->has('form.color')
                ->has('form.icon')
                ->has('form.description')
                ->has('form.errors')
        );
    }
}
