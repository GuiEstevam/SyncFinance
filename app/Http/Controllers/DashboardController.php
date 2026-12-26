<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\Dashboard\DashboardTransactionPresenter;
use App\Services\DashboardService;
use App\Services\GoalService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    protected $dashboardService;

    protected $goalService;

    public function __construct(DashboardService $dashboardService, GoalService $goalService)
    {
        $this->dashboardService = $dashboardService;
        $this->goalService = $goalService;
    }

    public function index(Request $request, DashboardTransactionPresenter $transactionPresenter)
    {
        $user = $request->user();
        $period = $request->get('period', 'current');
        $customStart = $request->get('start_date');
        $customEnd = $request->get('end_date');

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
        $dashboardData = $this->dashboardService->getDashboardData($user, null, null, $period, $customStart, $customEnd);

        // Obter dados comparativos
        $comparisonData = $this->dashboardService->getComparisonData($user);

        // Obter metas ativas
        $activeGoals = $user->financialGoals()
            ->where('status', 'active')
            ->orderBy('target_date', 'asc')
            ->limit(3)
            ->get()
            ->map(fn ($goal) => $this->goalService->toGoalArray($goal));

        $goalStatistics = $this->goalService->getGoalStatistics($user);

        // Buscar categorias para o modal de criação de transações
        $transactionCategories = Category::where('is_active', true)
            ->where(function ($query) use ($user) {
                $query->whereNull('user_id') // Categorias padrão
                    ->orWhere('user_id', $user->id); // Categorias do usuário
            })
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'dashboard' => $dashboardData,
            'transactionDetails' => $transactionPresenter->details(
                $dashboardData['recent_transactions'],
                $dashboardData['pending_for_approval']
            ),
            'comparison' => $comparisonData,
            'activeGoals' => $activeGoals,
            'goalStatistics' => $goalStatistics,
            'categories' => $transactionCategories,
            'selectedPeriod' => $period,
            'periodInfo' => $this->getPeriodInfo($period, $customStart, $customEnd),
        ]);
    }

    /**
     * Obter informações do período selecionado
     */
    private function getPeriodInfo(string $period, ?string $customStart = null, ?string $customEnd = null): array
    {
        $now = \Carbon\Carbon::now();

        if ($period === 'custom' && $customStart && $customEnd) {
            try {
                $start = \Carbon\Carbon::parse($customStart);
                $end = \Carbon\Carbon::parse($customEnd);
                if ($start->lte($end)) {
                    return [
                        'label' => 'Período Personalizado',
                        'description' => $start->format('d/m/Y').' - '.$end->format('d/m/Y'),
                        'start_date' => $start->format('d/m/Y'),
                        'end_date' => $end->format('d/m/Y'),
                    ];
                }
            } catch (\Exception $e) {
                // Fall through
            }
        }

        return match ($period) {
            'current' => [
                'label' => 'Mês Atual',
                'description' => $now->format('F Y'),
                'start_date' => $now->copy()->startOfMonth()->format('d/m/Y'),
                'end_date' => $now->copy()->endOfMonth()->format('d/m/Y'),
            ],
            'last' => [
                'label' => 'Mês Anterior',
                'description' => $now->copy()->subMonthNoOverflow()->format('F Y'),
                'start_date' => $now->copy()->subMonthNoOverflow()->startOfMonth()->format('d/m/Y'),
                'end_date' => $now->copy()->subMonthNoOverflow()->endOfMonth()->format('d/m/Y'),
            ],
            'last3' => [
                'label' => 'Últimos 3 Meses',
                'description' => $now->copy()->subMonthsNoOverflow(2)->format('M/Y').' - '.$now->format('M/Y'),
                'start_date' => $now->copy()->subMonthsNoOverflow(2)->startOfMonth()->format('d/m/Y'),
                'end_date' => $now->copy()->endOfMonth()->format('d/m/Y'),
            ],
            'last6' => [
                'label' => 'Últimos 6 Meses',
                'description' => $now->copy()->subMonthsNoOverflow(5)->format('M/Y').' - '.$now->format('M/Y'),
                'start_date' => $now->copy()->subMonthsNoOverflow(5)->startOfMonth()->format('d/m/Y'),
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
