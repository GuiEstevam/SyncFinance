<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_categories_use_the_design_system_icons(): void
    {
        $this->seed(CategorySeeder::class);

        $icons = Category::orderBy('id')->get()
            ->mapWithKeys(fn (Category $category) => ["{$category->type}:{$category->name}" => $category->icon])
            ->all();

        // Tabela em docs/design-system/icones-das-categorias.md
        $this->assertSame([
            'income:Salário' => 'ion-briefcase-outline',
            'income:Freelance' => 'ion-laptop-outline',
            'income:Investimentos' => 'ion-trending-up-outline',
            'income:Vendas' => 'ion-bag-handle-outline',
            'income:Outros' => 'ion-add-circle-outline',
            'expense:Alimentação' => 'ion-restaurant-outline',
            'expense:Transporte' => 'ion-car-outline',
            'expense:Moradia' => 'ion-home-outline',
            'expense:Saúde' => 'ion-heart-outline',
            'expense:Educação' => 'ion-book-outline',
            'expense:Lazer' => 'ion-film-outline',
            'expense:Roupas' => 'ion-shirt-outline',
            'expense:Tecnologia' => 'ion-phone-portrait-outline',
            'expense:Casa' => 'ion-construct-outline',
            'expense:Outros' => 'ion-ellipsis-horizontal-circle-outline',
        ], $icons);
    }
}
