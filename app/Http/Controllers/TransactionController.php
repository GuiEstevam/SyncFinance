<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\TransactionService;
use App\Support\QueryFilters;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TransactionController extends Controller
{
    use AuthorizesRequests;

    protected TransactionService $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Construir query base
        $query = Transaction::with(TransactionService::viewRelations());

        // Limite de acesso: só transações do usuário e do parceiro. Os filtros abaixo apenas restringem.
        $query->whereIn('created_by', array_filter([$user->id, $user->partner_id]));

        // Valor inválido na URL é ignorado
        $filters = [
            'type' => QueryFilters::oneOf($request, 'type', ['income', 'expense']),
            'status' => QueryFilters::oneOf($request, 'status', ['pending', 'approved', 'rejected', 'under_review']),
            'start_date' => QueryFilters::date($request, 'start_date'),
            'end_date' => QueryFilters::date($request, 'end_date'),
            'created_by' => QueryFilters::oneOf($request, 'created_by', $user->hasPartner()
                ? [(string) $user->id, 'partner']
                : [(string) $user->id]),
            'per_page' => QueryFilters::oneOf($request, 'per_page', ['10', '20', '50', '100']),
        ];

        // Aplicar outros filtros
        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        // Intervalo invertido não filtra, mas as datas seguem no endereço: a pessoa ainda está ajustando
        [$startDate, $endDate] = QueryFilters::dateRange($request);

        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }

        // Total de cada aba com os mesmos filtros, sem depender da aba nem da página
        $byCreator = (clone $query)->toBase()
            ->selectRaw('created_by, count(*) as total')
            ->groupBy('created_by')
            ->pluck('total', 'created_by');
        $tabCounts = [
            'individual' => (int) $byCreator->get($user->id, 0),
            'partner' => (int) $byCreator->get($user->partner_id, 0),
            'unified' => (int) $byCreator->sum(),
        ];

        // Filtro das abas; sem valor válido mantém a visão do casal
        if ($filters['created_by']) {
            $query->where('created_by', $filters['created_by'] === 'partner' ? $user->partner_id : $user->id);
        }

        // Permitir seleção de itens por página (padrão: 10)
        $perPage = (int) ($filters['per_page'] ?? 10);
        $page = QueryFilters::positiveInt($request, 'page') ?? 1;

        $transactions = $query->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page)
            ->appends(array_filter($filters));

        // Buscar categorias ativas do usuário e padrão
        $categories = Category::where('is_active', true)
            ->where(function ($query) use ($user) {
                $query->whereNull('user_id') // Categorias padrão
                    ->orWhere('user_id', $user->id); // Categorias do usuário
            })
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        // Transação a abrir ao chegar, por um aviso (?open=) ou depois de salvar; pode não estar nesta página da lista
        $openId = QueryFilters::positiveInt($request, 'open') ?? $request->session()->get('open_transaction_id');

        // A tela lê os filtros do endereço da página: devolve sem os que foram ignorados
        $this->dropIgnoredFiltersFromUrl($request, $filters);

        $response = Inertia::render('Transactions/Index', [
            'openTransaction' => $openId
                ? Transaction::with(TransactionService::viewRelations())
                    ->whereIn('created_by', array_filter([$user->id, $user->partner_id]))
                    ->find($openId)
                : null,
            'transactions' => $transactions,
            'tabCounts' => $tabCounts,
            'categories' => $categories,
            'canCreate' => true,
            'hasPartner' => $user->hasPartner(),
            'partnerName' => $user->partner()->value('name'),
        ]);

        Inertia::resolveUrlUsing();

        return $response;
    }

    /**
     * @param  array<string, ?string>  $filters
     */
    private function dropIgnoredFiltersFromUrl(Request $request, array $filters): void
    {
        $ignored = array_keys(array_filter(
            $filters,
            fn ($value, $key) => $value === null && $request->query($key) !== null,
            ARRAY_FILTER_USE_BOTH
        ));

        if (! $ignored) {
            return;
        }

        $query = Arr::query(Arr::except($request->query(), $ignored));
        $url = $request->getBaseUrl().$request->getPathInfo().($query === '' ? '' : '?'.$query);

        Inertia::resolveUrlUsing(fn () => $url);
    }

    /**
     * Show the form for creating a new resource.
     * Redireciona para a página de transações onde o modal será aberto.
     */
    public function create()
    {
        return redirect()->route('transactions.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTransactionRequest $request)
    {
        $user = Auth::user();
        $transaction = $this->transactionService->createTransaction($user, $request->validated());

        return redirect()->route('transactions.index')
            ->with('success', $this->transactionService->getCreatedMessage($transaction))
            ->with('open_transaction_id', $transaction->id);
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        return redirect()->route('transactions.index')
            ->with('open_transaction_id', $transaction->id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        return redirect()->route('transactions.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTransactionRequest $request, Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        $transaction = $this->transactionService->updateTransaction($transaction, $request->validated(), Auth::user(), $corrected);

        return redirect()->route('transactions.index')
            ->with('success', $corrected
                ? 'Transação corrigida! Aguardando aprovação.'
                : 'Transação atualizada com sucesso!')
            ->with('open_transaction_id', $transaction->id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Transaction $transaction)
    {
        $this->authorize('delete', $transaction);

        $this->transactionService->deleteTransaction($transaction, Auth::user());

        return redirect()->route('transactions.index')
            ->with('success', 'Transação excluída com sucesso!');
    }

    /**
     * Approve a transaction
     */
    public function approve(Transaction $transaction)
    {
        $this->authorize('approve', $transaction);

        $this->transactionService->approveTransaction($transaction, Auth::user());

        return redirect()->route('transactions.index')
            ->with('success', 'Transação aprovada com sucesso!');
    }

    /**
     * Recusa uma transação do parceiro
     */
    public function reject(Transaction $transaction)
    {
        $this->authorize('reject', $transaction);

        $this->transactionService->rejectTransaction($transaction, Auth::user());

        return redirect()->route('transactions.index')
            ->with('success', 'Transação recusada. Quem criou será avisado.');
    }

    /**
     * Request review for a transaction (for couples only)
     */
    public function requestReview(Transaction $transaction)
    {
        $this->authorize('requestReview', $transaction);

        $this->transactionService->requestReview($transaction, Auth::user());

        return redirect()->route('transactions.index')
            ->with('success', 'Revisão solicitada. O criador da transação será notificado.');
    }
}
