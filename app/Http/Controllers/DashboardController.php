<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Buscar categorias para estatísticas
        $categories = Category::query()
            ->where(function ($query) use ($user) {
                $query->whereNull('user_id') // Globais
                      ->orWhere('user_id', $user->id); // Personalizadas
            })
            ->where('is_active', true)
            ->get()
            ->groupBy('type');

        // Calcular estatísticas básicas
        $stats = [
            'total_categories' => $categories->flatten()->count(),
            'income_categories' => $categories->get('income', collect())->count(),
            'expense_categories' => $categories->get('expense', collect())->count(),
        ];

        // Dados mockados para demonstração (até implementarmos transações)
        $dashboardData = [
            'balance' => 12547.50,
            'monthly_income' => 8500.00,
            'monthly_expenses' => 6247.50,
            'recent_transactions' => [
                ['id' => 1, 'description' => 'Supermercado', 'amount' => -245.80, 'date' => '2024-01-15', 'category' => 'Alimentação'],
                ['id' => 2, 'description' => 'Salário', 'amount' => 4500.00, 'date' => '2024-01-14', 'category' => 'Receita'],
                ['id' => 3, 'description' => 'Uber', 'amount' => -18.50, 'date' => '2024-01-13', 'category' => 'Transporte'],
                ['id' => 4, 'description' => 'Netflix', 'amount' => -32.90, 'date' => '2024-01-12', 'category' => 'Lazer'],
                ['id' => 5, 'description' => 'Freelance', 'amount' => 1200.00, 'date' => '2024-01-11', 'category' => 'Receita'],
            ],
            'goals' => [
                ['id' => 1, 'title' => 'Viagem de Casamento', 'target' => 15000, 'current' => 8750, 'progress' => 58],
                ['id' => 2, 'title' => 'Móveis para Casa', 'target' => 8000, 'current' => 3200, 'progress' => 40],
            ],
        ];

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'dashboard' => $dashboardData,
        ]);
    }
}