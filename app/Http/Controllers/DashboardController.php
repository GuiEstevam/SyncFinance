<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $period = $request->get('period', 'current'); // Default: mês atual
        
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

        // Obter dados do dashboard usando o service
        $dashboardData = $this->dashboardService->getDashboardData($user, null, null, $period);
        
        // Obter dados comparativos
        $comparisonData = $this->dashboardService->getComparisonData($user);

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'dashboard' => $dashboardData,
            'comparison' => $comparisonData,
            'auth' => [
                'user' => $user
            ],
            'selectedPeriod' => $period,
            'periodInfo' => $this->getPeriodInfo($period),
        ]);
    }

    /**
     * Obter informações do período selecionado
     */
    private function getPeriodInfo(string $period): array
    {
        $now = \Carbon\Carbon::now();
        
        return match($period) {
            'current' => [
                'label' => 'Mês Atual',
                'description' => $now->format('F Y'),
                'start_date' => $now->copy()->startOfMonth()->format('d/m/Y'),
                'end_date' => $now->copy()->endOfMonth()->format('d/m/Y'),
            ],
            'last' => [
                'label' => 'Mês Anterior',
                'description' => $now->copy()->subMonth()->format('F Y'),
                'start_date' => $now->copy()->subMonth()->startOfMonth()->format('d/m/Y'),
                'end_date' => $now->copy()->subMonth()->endOfMonth()->format('d/m/Y'),
            ],
            'last3' => [
                'label' => 'Últimos 3 Meses',
                'description' => $now->copy()->subMonths(2)->format('M/Y') . ' - ' . $now->format('M/Y'),
                'start_date' => $now->copy()->subMonths(2)->startOfMonth()->format('d/m/Y'),
                'end_date' => $now->copy()->endOfMonth()->format('d/m/Y'),
            ],
            'last6' => [
                'label' => 'Últimos 6 Meses',
                'description' => $now->copy()->subMonths(5)->format('M/Y') . ' - ' . $now->format('M/Y'),
                'start_date' => $now->copy()->subMonths(5)->startOfMonth()->format('d/m/Y'),
                'end_date' => $now->copy()->endOfMonth()->format('d/m/Y'),
            ],
            'year' => [
                'label' => 'Ano Atual',
                'description' => $now->format('Y'),
                'start_date' => $now->copy()->startOfYear()->format('d/m/Y'),
                'end_date' => $now->copy()->endOfYear()->format('d/m/Y'),
            ],
            'custom' => [
                'label' => 'Período Personalizado',
                'description' => 'Selecione datas específicas',
                'start_date' => $now->copy()->startOfMonth()->format('d/m/Y'),
                'end_date' => $now->copy()->endOfMonth()->format('d/m/Y'),
            ],
            default => [
                'label' => 'Mês Atual',
                'description' => $now->format('F Y'),
                'start_date' => $now->copy()->startOfMonth()->format('d/m/Y'),
                'end_date' => $now->copy()->endOfMonth()->format('d/m/Y'),
            ],
        };
    }
}