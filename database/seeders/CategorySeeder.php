<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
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
                'icon' => 'briefcase',
                'description' => 'Salário mensal',
            ],
            [
                'name' => 'Freelance',
                'type' => 'income',
                'color' => '#3B82F6',
                'icon' => 'code',
                'description' => 'Trabalhos freelancer',
            ],
            [
                'name' => 'Investimentos',
                'type' => 'income',
                'color' => '#8B5CF6',
                'icon' => 'trending-up',
                'description' => 'Rendimentos de investimentos',
            ],
            [
                'name' => 'Vendas',
                'type' => 'income',
                'color' => '#F59E0B',
                'icon' => 'shopping-bag',
                'description' => 'Vendas de produtos ou serviços',
            ],
            [
                'name' => 'Outros',
                'type' => 'income',
                'color' => '#6B7280',
                'icon' => 'plus-circle',
                'description' => 'Outras receitas',
            ],
        ];

        // Categorias de Despesas
        $expenseCategories = [
            [
                'name' => 'Alimentação',
                'type' => 'expense',
                'color' => '#EF4444',
                'icon' => 'utensils',
                'description' => 'Supermercado, restaurantes, delivery',
            ],
            [
                'name' => 'Transporte',
                'type' => 'expense',
                'color' => '#3B82F6',
                'icon' => 'car',
                'description' => 'Combustível, transporte público, Uber',
            ],
            [
                'name' => 'Moradia',
                'type' => 'expense',
                'color' => '#8B5CF6',
                'icon' => 'home',
                'description' => 'Aluguel, condomínio, IPTU',
            ],
            [
                'name' => 'Saúde',
                'type' => 'expense',
                'color' => '#10B981',
                'icon' => 'heart',
                'description' => 'Médicos, medicamentos, plano de saúde',
            ],
            [
                'name' => 'Educação',
                'type' => 'expense',
                'color' => '#F59E0B',
                'icon' => 'book',
                'description' => 'Cursos, livros, mensalidades',
            ],
            [
                'name' => 'Lazer',
                'type' => 'expense',
                'color' => '#EC4899',
                'icon' => 'film',
                'description' => 'Cinema, shows, viagens',
            ],
            [
                'name' => 'Roupas',
                'type' => 'expense',
                'color' => '#F97316',
                'icon' => 'shirt',
                'description' => 'Roupas, calçados, acessórios',
            ],
            [
                'name' => 'Tecnologia',
                'type' => 'expense',
                'color' => '#6366F1',
                'icon' => 'smartphone',
                'description' => 'Celular, internet, streaming',
            ],
            [
                'name' => 'Casa',
                'type' => 'expense',
                'color' => '#84CC16',
                'icon' => 'wrench',
                'description' => 'Manutenção, móveis, eletrodomésticos',
            ],
            [
                'name' => 'Outros',
                'type' => 'expense',
                'color' => '#6B7280',
                'icon' => 'more-horizontal',
                'description' => 'Outras despesas',
            ],
        ];

        // Criar categorias de receitas
        foreach ($incomeCategories as $category) {
            Category::create($category);
        }

        // Criar categorias de despesas
        foreach ($expenseCategories as $category) {
            Category::create($category);
        }
    }
}
