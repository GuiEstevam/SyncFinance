<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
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
        $response->assertInertia(fn ($page) => $page->component('Dashboard')
            ->has('auth.user')
        );
    }

    /** @test */
    public function theme_selector_component_is_available()
    {
        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->component('Dashboard'));

        // O seletor é Vue: confere a cadeia Dashboard > AppLayout > navbar > ThemeSelector
        $this->assertStringContainsString('<AppLayout', $this->source('js/Pages/Dashboard.vue'));
        $this->assertStringContainsString('<UnifiedNavbar', $this->source('js/Layouts/AppLayout.vue'));

        [$desktop, $mobile] = $this->navbarMenus();
        $this->assertStringContainsString('<ThemeSelector', $desktop, 'Menu do computador sem o seletor de tema');
        $this->assertStringContainsString('<ThemeSelector', $mobile, 'Menu do celular sem o seletor de tema');
    }

    /** @test */
    public function categories_page_respects_theme_system()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Categories/Index')
            ->has('categories')
        );
    }

    /** @test */
    public function category_form_respects_theme_system()
    {
        $response = $this->actingAs($this->user)
            ->get(route('categories.create'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Categories/Create')
            ->has('form')
        );
    }

    /** @test */
    public function breadcrumb_component_works_correctly()
    {
        $this->actingAs($this->user)
            ->get(route('categories.index'))
            ->assertInertia(fn ($page) => $page->component('Categories/Index'));

        $page = $this->source('js/Pages/Categories/Index.vue');

        $this->assertMatchesRegularExpression("/label: 'Início',\s+url: route\('dashboard'\)/u", $page);
        $this->assertStringContainsString("label: 'Categorias'", $page);
        // A trilha chega à tela pelo cabeçalho da página
        $this->assertMatchesRegularExpression('/<PageHeader\b[^>]*\s:breadcrumbs="breadcrumbItems"/', $page);
        $this->assertStringContainsString(
            '<Breadcrumb v-if="breadcrumbs.length" :items="breadcrumbs" />',
            $this->source('js/Components/PageHeader.vue')
        );
        $this->assertStringContainsString('aria-current="page"', $this->source('js/Components/Breadcrumb.vue'));
    }

    /** @test */
    public function navbar_component_is_present()
    {
        // Dados que o AppLayout entrega à navbar
        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('auth.user.name', $this->user->name)
                ->where('unreadNotificationsCount', 0)
            );

        $layout = $this->source('js/Layouts/AppLayout.vue');
        $this->assertStringContainsString(':user="$page.props.auth.user"', $layout);
        $this->assertStringContainsString(':unread-notifications-count="$page.props.unreadNotificationsCount', $layout);
        $this->assertStringContainsString(':has-bottom-bar="true"', $layout);
        $this->assertStringContainsString('<BottomBar v-if="$page.props.auth.user"', $layout);

        $primary = ['dashboard', 'categories.index', 'transactions.index', 'goals.index'];
        $account = ['profile.show', 'partner.index'];
        [$desktop, $mobile] = $this->navbarMenus();

        // Computador: itens principais, notificações e conta no topo
        foreach ([...$primary, ...$account] as $name) {
            $this->assertNotEmpty($this->linksTo($desktop, $name), "Menu do computador sem {$name}");
        }
        $this->assertStringContainsString('<NotificationDropdown', $desktop);
        $this->assertStringContainsString('@submit.prevent="logout"', $desktop);

        // Celular: o menu do topo tem notificações e conta; os principais só aparecem sem a barra inferior
        foreach (['notifications.index', ...$account] as $name) {
            $this->assertNotEmpty($this->linksTo($mobile, $name), "Menu do celular sem {$name}");
        }
        $this->assertStringContainsString('@submit.prevent="logout"', $mobile);

        $this->assertSame(1, preg_match('/<template v-if="!props\.hasBottomBar">(.*?)<\/template>/s', $mobile, $fallback));
        foreach ($primary as $name) {
            $this->assertNotEmpty($this->linksTo($fallback[1], $name), "Menu do celular sem barra inferior sem {$name}");
            $this->assertCount(1, $this->linksTo($mobile, $name), "Menu do celular repete {$name} da barra inferior");
        }

        // Barra inferior do celular
        $bottomBar = $this->source('js/Components/BottomBar.vue');
        preg_match_all("/\broute: '([^']+)'/", $bottomBar, $items);
        $this->assertEqualsCanonicalizing($primary, $items[1]);
        $this->assertSame(2, substr_count($bottomBar, ':href="route(item.route)"'));

        foreach ([...$primary, ...$account, 'notifications.index', 'logout'] as $name) {
            $this->assertTrue(Route::has($name), "Rota {$name} não existe");
        }
    }

    /** @test */
    public function theme_css_variables_are_loaded()
    {
        $response = $this->actingAs($this->user)
            ->get(route('dashboard'));

        // O HTML aplica o tema antes da primeira pintura, com `marca` como padrão
        $response->assertSee("setAttribute('data-theme', theme || 'light')", false);
        $response->assertSee("setAttribute('data-color-scheme', scheme === 'rosa' || scheme === 'azul' ? scheme : 'marca')", false);

        // E o CSS define as cores de cada combinação de modo e esquema
        $css = $this->source('css/custom.css');

        foreach (['light', 'dark'] as $theme) {
            foreach (['marca', 'rosa', 'azul'] as $scheme) {
                $selector = "[data-theme=\"{$theme}\"][data-color-scheme=\"{$scheme}\"]";
                $this->assertSame(1, preg_match('/'.preg_quote($selector, '/').'\s*\{([^}]*)\}/', $css, $block), $selector);

                foreach (['primary', 'background', 'surface', 'text', 'border', 'success', 'error', 'info'] as $token) {
                    $this->assertMatchesRegularExpression("/--{$token}:\s*[^;]+;/", $block[1], "{$selector} sem --{$token}");
                }
            }
        }
    }

    /** @test */
    public function user_can_navigate_between_pages_with_consistent_theme()
    {
        $pages = [
            'dashboard' => 'Dashboard',
            'categories.index' => 'Categories/Index',
            'categories.create' => 'Categories/Create',
        ];

        foreach ($pages as $route => $component) {
            $response = $this->actingAs($this->user)->get(route($route));

            $response->assertInertia(fn ($page) => $page->component($component));
            $response->assertSee("setAttribute('data-color-scheme'", false);
        }
    }

    /** @test */
    public function theme_selector_has_all_required_options()
    {
        $selector = $this->source('js/Components/ThemeSelector.vue');

        preg_match_all("/\{ value: '([a-z]+)', label: '([^']+)'/u", $selector, $options);
        $this->assertSame(['marca' => 'Ameixa', 'rosa' => 'Rosa', 'azul' => 'Azul'], array_combine($options[1], $options[2]));

        foreach (['light' => 'Claro', 'dark' => 'Escuro'] as $mode => $label) {
            $this->assertStringContainsString("changeTheme('{$mode}')", $selector);
            $this->assertStringContainsString(">{$label}</span>", $selector);
        }
    }

    /** @test */
    public function buttons_have_correct_styling_classes()
    {
        $this->actingAs($this->user)
            ->get(route('categories.index'))
            ->assertInertia(fn ($page) => $page->where('canCreate', true));

        $page = $this->source('js/Pages/Categories/Index.vue');

        // Uma ação principal por tela (design system, Button.md): a do cabeçalho
        $this->assertSame(1, preg_match('/<template [^>]*#actions>(.*?)<\/template>/s', $page, $actions));
        $header = $this->linksTo($actions[1], 'categories.create');
        $this->assertCount(1, $header);
        $this->assertMatchesRegularExpression('/\sclass="[^"]*\bbtn-primary\b[^"]*"/', $header[0]);
        $this->assertSame(1, preg_match_all('/\bbtn-primary\b/', $page));

        // Os demais atalhos para criar (estado vazio) são botões secundários
        $others = array_diff($this->linksTo($page, 'categories.create'), $header);
        $this->assertNotEmpty($others);

        foreach ($others as $link) {
            $this->assertMatchesRegularExpression('/\sclass="[^"]*\bbtn-secondary\b[^"]*"/', $link);
        }

        // Botão principal: cor do esquema e formato de pílula
        $this->assertSame(1, preg_match('/\n\.btn-primary \{([^}]*)\}/', $this->source('css/custom.css'), $block));
        $this->assertStringContainsString('background: var(--primary);', $block[1]);
        $this->assertStringContainsString('border-radius: var(--radius-full);', $block[1]);
    }

    /** @test */
    public function category_cards_have_correct_structure()
    {
        $default = Category::factory()->default()->income()->create();
        $own = Category::factory()->expense()->create(['user_id' => $this->user->id]);
        $inactive = Category::factory()->expense()->inactive()->create(['user_id' => $this->user->id]);
        Category::factory()->default()->expense()->inactive()->create();
        Category::factory()->expense()->create();

        $response = $this->actingAs($this->user)
            ->get(route('categories.index'));

        // A padrão ativa e as próprias, até a desativada; `is_custom` decide a etiqueta e `can_edit`, as ações do card
        $card = fn (Category $category, bool $isCustom, bool $isActive = true) => [
            'id' => $category->id,
            'name' => $category->name,
            'type' => $category->type,
            'color' => $category->color,
            'icon' => $category->icon,
            'description' => $category->description,
            'is_active' => $isActive,
            'is_custom' => $isCustom,
            'can_edit' => $isCustom,
            'partner_name' => null,
        ];

        $categories = $response->viewData('page')['props']['categories'];
        $this->assertSame([$card($default, false)], collect($categories['income'])->values()->all());
        $this->assertSame(
            [$card($own, true), $card($inactive, true, false)],
            collect($categories['expense'])->sortBy('id')->values()->all()
        );

        // Padrão, própria, do parceiro e desativada têm ícone e texto próprios: não dependem só da cor
        $badges = $this->source('js/Components/CategoryBadges.vue');
        $this->assertStringContainsString(":name=\"partnerName ? 'people-outline' : isCustom ? 'person-outline' : 'globe-outline'\"", $badges);
        $this->assertStringContainsString("{{ partnerName ? `De \${partnerName}` : isCustom ? 'Própria' : 'Padrão' }}", $badges);
        $this->assertMatchesRegularExpression(
            '/<span v-if="!isActive"[^>]*>\s*<ion-icon name="pause-circle-outline"[^>]*><\/ion-icon>\s*Desativada\s*<\/span>/',
            $badges
        );

        $css = $this->source('css/custom.css');

        foreach (['badge-info', 'badge-inactive', 'badge-warning'] as $class) {
            $this->assertStringContainsString($class, $badges);
            $this->assertStringContainsString(".{$class}", $css);
        }

        // Lista e detalhe usam as etiquetas com os dados da categoria
        foreach (['Index', 'Show'] as $screen) {
            $this->assertMatchesRegularExpression(
                '/<CategoryBadges\b[^>]*:is-custom="category\.is_custom"\s+:partner-name="category\.partner_name"\s+:is-active="category\.is_active"/',
                $this->source("js/Pages/Categories/{$screen}.vue"),
                "{$screen} sem as etiquetas"
            );
        }

        // Editar, desativar e excluir só nas próprias
        $index = $this->source('js/Pages/Categories/Index.vue');
        $this->assertSame(1, preg_match('/<template v-if="category\.can_edit">(.*?)<\/template>/s', $index, $own));

        foreach (["route('categories.edit'", 'toggleCategory(category)', 'deleteCategory(category)'] as $action) {
            $this->assertStringContainsString($action, $own[1]);
            $this->assertSame(1, substr_count(explode('<template>', $index, 2)[1], $action), "{$action} fora das próprias");
        }

        $show = $this->source('js/Pages/Categories/Show.vue');
        $this->assertStringContainsString('<Link v-if="category.can_edit" :href="route(\'categories.edit\'', $show);
        $this->assertMatchesRegularExpression(
            '/<div v-if="category\.can_edit"[^>]*>(?:(?!<\/div>).)*@click="toggleCategory"(?:(?!<\/div>).)*showDeleteModal = true/s',
            $show
        );
    }

    private function source(string $path): string
    {
        return file_get_contents(resource_path($path));
    }

    /** @return array{0: string, 1: string} trechos da navbar para computador e para celular */
    private function navbarMenus(): array
    {
        $parts = explode('v-show="isMobileMenuOpen"', $this->source('js/Components/UnifiedNavbar.vue'));
        $this->assertCount(2, $parts);

        return $parts;
    }

    /** @return list<string> tags <Link> que apontam para a rota, em qualquer ordem de atributos */
    private function linksTo(string $source, string $route): array
    {
        preg_match_all('/<Link\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/', $source, $tags);

        return array_values(array_filter($tags[0], fn (string $tag) => str_contains($tag, ":href=\"route('{$route}')\"")));
    }
}
