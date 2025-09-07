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

        // Calcular dados reais das transações
        $currentMonth = now()->month;
        $currentYear = now()->year;
        
        // Buscar transações aprovadas do usuário do mês atual
        $transactions = \App\Models\Transaction::where('created_by', $user->id)
            ->where('status', 'approved')
            ->get()
            ->filter(function($transaction) use ($currentMonth, $currentYear) {
                $transactionDate = \Carbon\Carbon::parse($transaction->date);
                return $transactionDate->month == $currentMonth && $transactionDate->year == $currentYear;
            });
        
        // Calcular receitas e despesas do mês
        $monthlyIncome = $transactions->where('type', 'income')->sum('amount');
        $monthlyExpenses = $transactions->where('type', 'expense')->sum('amount');
        $balance = $monthlyIncome - $monthlyExpenses;
        
        // Buscar transações recentes (últimas 5)
        $recentTransactions = \App\Models\Transaction::with('category')
            ->where('created_by', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'description' => $transaction->description,
                    'amount' => $transaction->type === 'income' ? $transaction->amount : -$transaction->amount,
                    'date' => $transaction->date,
                    'category' => $transaction->category->name ?? 'Sem categoria',
                ];
            });
        
        $dashboardData = [
            'balance' => $balance,
            'monthly_income' => $monthlyIncome,
            'monthly_expenses' => $monthlyExpenses,
            'recent_transactions' => $recentTransactions,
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