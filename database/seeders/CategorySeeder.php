<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Categorias de Receitas
        $incomeCategories = [
            [
                'name' => 'Salário',
                'type' => 'income',
                'color' => '#10B981',
                'icon' => 'ion-briefcase-outline',
                'description' => 'Salário mensal',
            ],
            [
                'name' => 'Freelance',
                'type' => 'income',
                'color' => '#3B82F6',
                'icon' => 'ion-laptop-outline',
                'description' => 'Trabalhos freelancer',
            ],
            [
                'name' => 'Investimentos',
                'type' => 'income',
                'color' => '#8B5CF6',
                'icon' => 'ion-trending-up-outline',
                'description' => 'Rendimentos de investimentos',
            ],
            [
                'name' => 'Vendas',
                'type' => 'income',
                'color' => '#F59E0B',
                'icon' => 'ion-bag-handle-outline',
                'description' => 'Vendas de produtos ou serviços',
            ],
            [
                'name' => 'Outros',
                'type' => 'income',
                'color' => '#6B7280',
                'icon' => 'ion-add-circle-outline',
                'description' => 'Outras receitas',
            ],
        ];

        // Categorias de Despesas
        $expenseCategories = [
            [
                'name' => 'Alimentação',
                'type' => 'expense',
                'color' => '#EF4444',
                'icon' => 'ion-restaurant-outline',
                'description' => 'Supermercado, restaurantes, delivery',
            ],
            [
                'name' => 'Transporte',
                'type' => 'expense',
                'color' => '#3B82F6',
                'icon' => 'ion-car-outline',
                'description' => 'Combustível, transporte público, Uber',
            ],
            [
                'name' => 'Moradia',
                'type' => 'expense',
                'color' => '#8B5CF6',
                'icon' => 'ion-home-outline',
                'description' => 'Aluguel, condomínio, IPTU',
            ],
            [
                'name' => 'Saúde',
                'type' => 'expense',
                'color' => '#10B981',
                'icon' => 'ion-heart-outline',
                'description' => 'Médicos, medicamentos, plano de saúde',
            ],
            [
                'name' => 'Educação',
                'type' => 'expense',
                'color' => '#F59E0B',
                'icon' => 'ion-book-outline',
                'description' => 'Cursos, livros, mensalidades',
            ],
            [
                'name' => 'Lazer',
                'type' => 'expense',
                'color' => '#EC4899',
                'icon' => 'ion-film-outline',
                'description' => 'Cinema, shows, viagens',
            ],
            [
                'name' => 'Roupas',
                'type' => 'expense',
                'color' => '#F97316',
                'icon' => 'ion-shirt-outline',
                'description' => 'Roupas, calçados, acessórios',
            ],
            [
                'name' => 'Tecnologia',
                'type' => 'expense',
                'color' => '#6366F1',
                'icon' => 'ion-phone-portrait-outline',
                'description' => 'Celular, internet, streaming',
            ],
            [
                'name' => 'Casa',
                'type' => 'expense',
                'color' => '#84CC16',
                'icon' => 'ion-construct-outline',
                'description' => 'Manutenção, móveis, eletrodomésticos',
            ],
            [
                'name' => 'Outros',
                'type' => 'expense',
                'color' => '#6B7280',
                'icon' => 'ion-ellipsis-horizontal-circle-outline',
                'description' => 'Outras despesas',
            ],
        ];

        // Criar categorias de receitas
        foreach ($incomeCategories as $category) {
            $this->createOnce($category);
        }

        // Criar categorias de despesas
        foreach ($expenseCategories as $category) {
            $this->createOnce($category);
        }
    }

    /**
     * Rodar o seeder de novo não duplica nem desfaz ajustes feitos nas categorias padrão.
     */
    private function createOnce(array $category): void
    {
        Category::firstOrCreate(
            ['name' => $category['name'], 'type' => $category['type'], 'user_id' => null],
            $category
        );
    }
}
