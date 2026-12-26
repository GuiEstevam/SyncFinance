<?php

namespace App\Http\Controllers;

use App\Events\TransactionApproved as TransactionApprovedEvent;
use App\Events\TransactionRejected as TransactionRejectedEvent;
use App\Events\TransactionReviewRequested as TransactionReviewRequestedEvent;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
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

        // Filtro das abas; valor vazio ou desconhecido mantém a visão do casal
        if ($request->created_by === 'partner' && $user->hasPartner()) {
            $query->where('created_by', $user->partner_id);
        } elseif ($request->created_by == $user->id) {
            $query->where('created_by', $user->id);
        }

        // Aplicar outros filtros
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->where('date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->where('date', '<=', $request->end_date);
        }

        // Permitir seleção de itens por página (padrão: 10)
        $perPage = $request->get('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 10; // Validar valores permitidos

        $transactions = $query->orderBy('created_at', 'desc')->paginate($perPage);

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

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'categories' => $categories,
            'canCreate' => true,
            'hasPartner' => $user->hasPartner(),
            'partnerName' => $user->partner()->value('name'),
        ]);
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

        $transaction = $this->transactionService->updateTransaction($transaction, $request->validated());

        return redirect()->route('transactions.index')
            ->with('success', 'Transação atualizada com sucesso!')
            ->with('open_transaction_id', $transaction->id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Transaction $transaction)
    {
        $this->authorize('delete', $transaction);

        $transaction->delete();

        return redirect()->route('transactions.index')
            ->with('success', 'Transação excluída com sucesso!');
    }

    /**
     * Approve a transaction
     */
    public function approve(Transaction $transaction)
    {
        $this->authorize('approve', $transaction);

        $transaction->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'auto_approved' => false,
        ]);

        event(new TransactionApprovedEvent($transaction, Auth::user()));

        return redirect()->route('transactions.index')
            ->with('success', 'Transação aprovada com sucesso!');
    }

    /**
     * Recusa uma transação do parceiro
     */
    public function reject(Transaction $transaction)
    {
        $this->authorize('reject', $transaction);

        $transaction->reject(Auth::id());

        event(new TransactionRejectedEvent($transaction, Auth::user()));

        return redirect()->route('transactions.index')
            ->with('success', 'Transação recusada. Quem criou será avisado.');
    }

    /**
     * Request review for a transaction (for couples only)
     */
    public function requestReview(Transaction $transaction)
    {
        $this->authorize('requestReview', $transaction);

        $transaction->update([
            'status' => 'under_review',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        event(new TransactionReviewRequestedEvent($transaction, Auth::user()));

        return redirect()->route('transactions.index')
            ->with('success', 'Revisão solicitada. O criador da transação será notificado.');
    }
}
