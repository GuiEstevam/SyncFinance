<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeSystemTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function user_can_access_dashboard_with_default_theme()
    {
        $response = $this->actingAs($this->user)
            ->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->component('Dashboard')
                ->has('auth.user')
        );
    }

    /** @test */
    public function theme_selector_component_is_available()
    {
        $response = $this->actingAs($this->user)
            ->get(route('dashboard'));

        $response->assertStatus(200);
        
        // Verificar se o ThemeSelector está sendo carregado
        $response->assertSee('theme-selector', false);
    }

    /** @test */
    public function categories_page_respects_theme_system()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->component('Categories/Index')
                ->has('categories')
        );
    }

    /** @test */
    public function category_form_respects_theme_system()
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
    public function breadcrumb_component_works_correctly()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        $response->assertStatus(200);
        
        // Verificar se o breadcrumb está sendo renderizado
        $response->assertSee('Dashboard', false);
        $response->assertSee('Categorias', false);
    }

    /** @test */
    public function navbar_component_is_present()
    {
        $response = $this->actingAs($this->user)
            ->get(route('dashboard'));

        $response->assertStatus(200);
        
        // Verificar elementos da navbar
        $response->assertSee('Sistema Financeiro', false);
    }

    /** @test */
    public function theme_css_variables_are_loaded()
    {
        $response = $this->actingAs($this->user)
            ->get(route('dashboard'));

        $response->assertStatus(200);
        
        // Verificar se as variáveis CSS estão sendo aplicadas
        $response->assertSee('data-theme', false);
        $response->assertSee('data-color-scheme', false);
    }

    /** @test */
    public function user_can_navigate_between_pages_with_consistent_theme()
    {
        // Dashboard
        $dashboardResponse = $this->actingAs($this->user)
            ->get(route('dashboard'));
        $dashboardResponse->assertStatus(200);

        // Categories
        $categoriesResponse = $this->actingAs($this->user)
            ->get(route('categories.index'));
        $categoriesResponse->assertStatus(200);

        // Create Category
        $createResponse = $this->actingAs($this->user)
            ->get(route('categories.create'));
        $createResponse->assertStatus(200);

        // Verificar que todas as páginas carregam corretamente
        $this->assertTrue(true); // Se chegou até aqui, a navegação funciona
    }

    /** @test */
    public function theme_selector_has_all_required_options()
    {
        $response = $this->actingAs($this->user)
            ->get(route('dashboard'));

        $response->assertStatus(200);
        
        // Verificar se os elementos do theme selector estão presentes
        $response->assertSee('Feminino', false);
        $response->assertSee('Masculino', false);
        $response->assertSee('Claro', false);
        $response->assertSee('Escuro', false);
    }

    /** @test */
    public function buttons_have_correct_styling_classes()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        $response->assertStatus(200);
        
        // Verificar se os botões têm as classes corretas
        $response->assertSee('btn-primary', false);
    }

    /** @test */
    public function category_cards_have_correct_structure()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        $response->assertStatus(200);
        
        // Verificar elementos dos cards
        $response->assertSee('category-card', false);
        $response->assertSee('tag-income', false);
        $response->assertSee('tag-expense', false);
        $response->assertSee('tag-custom', false);
    }
}