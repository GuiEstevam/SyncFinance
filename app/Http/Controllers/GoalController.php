<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddContributionRequest;
use App\Http\Requests\StoreGoalRequest;
use App\Http\Requests\UpdateGoalRequest;
use App\Models\FinancialGoal;
use App\Services\ColorPaletteService;
use App\Services\GoalService;
use App\Support\QueryFilters;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class GoalController extends Controller
{
    use AuthorizesRequests;

    protected GoalService $goalService;

    public function __construct(GoalService $goalService)
    {
        $this->goalService = $goalService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = $user->financialGoals()->orderBy('created_at', 'desc');

        // Filtros
        $status = QueryFilters::oneOf($request, 'status', ['active', 'paused', 'completed', 'cancelled']);
        $priority = QueryFilters::oneOf($request, 'priority', ['low', 'medium', 'high']);

        if ($status) {
            $query->where('status', $status);
        }

        if ($priority) {
            $query->where('priority', $priority);
        }

        $goals = $this->goalService->toGoalArrays($query->get());

        $statistics = $this->goalService->getGoalStatistics($user);
        $upcomingGoals = $this->goalService->getUpcomingGoals($user, 30);

        return Inertia::render('Goals/Index', [
            'goals' => $goals,
            'statistics' => $statistics,
            'upcomingGoals' => $upcomingGoals->map(function ($goal) {
                $progress = $this->goalService->calculateProgress($goal);

                return [
                    'id' => $goal->id,
                    'name' => $goal->name,
                    'target_date' => $goal->target_date?->format('Y-m-d'),
                    'progress' => $progress,
                ];
            }),
            'filters' => [
                'status' => $status,
                'priority' => $priority,
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     * Redireciona para a lista onde o modal de criação será aberto.
     */
    public function create()
    {
        return redirect()->route('goals.index', ['create' => 1]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreGoalRequest $request, ColorPaletteService $colors)
    {
        $user = Auth::user();

        $goal = FinancialGoal::create([
            'name' => $request->name,
            'description' => $request->description,
            'target_amount' => $request->target_amount,
            'current_amount' => 0,
            'target_date' => $request->target_date,
            'status' => 'active',
            'priority' => $request->priority,
            'color' => $colors->nextForGoal($user),
            'icon' => $request->icon ?? 'flag-outline',
            'user_id' => $user->id,
            'contributions' => [],
        ]);

        return redirect()->route('goals.index')
            ->with('success', 'Meta criada com sucesso!')
            ->with('newGoal', $this->goalService->toGoalArray($goal));
    }

    /**
     * Display the specified resource.
     * Not used anymore - details are shown via modal
     */
    public function show(FinancialGoal $goal)
    {
        $this->authorize('view', $goal);

        // Redirecionar para a lista - detalhes são mostrados via modal
        return redirect()->route('goals.index');
    }

    /**
     * Show the form for editing the specified resource.
     * Not used anymore - editing is done via modal
     */
    public function edit(FinancialGoal $goal)
    {
        $this->authorize('update', $goal);

        // Redirecionar para a lista - edição é feita via modal
        return redirect()->route('goals.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateGoalRequest $request, FinancialGoal $goal)
    {
        $this->authorize('update', $goal);

        $goal->update($request->validated());

        // Atualizar status se necessário
        $this->goalService->updateGoalStatus($goal);

        $goal->refresh();

        // Volta para onde a pessoa estava: a meta também é editada pelo Início
        return redirect()->back(fallback: route('goals.index'))
            ->with('success', 'Meta atualizada com sucesso!')
            ->with('updatedGoal', $this->goalService->toGoalArray($goal));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FinancialGoal $goal)
    {
        $this->authorize('delete', $goal);

        $goal->delete();

        return redirect()->route('goals.index')
            ->with('success', 'Meta excluída com sucesso!');
    }

    /**
     * Adicionar contribuição à meta
     */
    public function addContribution(AddContributionRequest $request, FinancialGoal $goal)
    {
        $this->authorize('addContribution', $goal);

        $success = $this->goalService->addContribution(
            $goal,
            $request->amount,
            $request->description
        );

        if ($success) {
            return redirect()->back()
                ->with('success', 'Contribuição adicionada com sucesso!');
        }

        $message = 'Erro ao adicionar contribuição.';

        // `http_error` faz a tela tratar como erro, e não como sucesso
        return redirect()->back()
            ->withErrors(['http_error' => $message])
            ->with('error', $message);
    }

    /**
     * Marcar meta como concluída
     */
    public function markAsCompleted(FinancialGoal $goal)
    {
        $this->authorize('markAsCompleted', $goal);

        $goal->markAsCompleted();

        return redirect()->back()
            ->with('success', 'Meta marcada como concluída!');
    }
}
