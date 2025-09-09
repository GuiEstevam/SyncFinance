<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Models\Category;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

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
        $query = Transaction::with(['category', 'createdBy', 'approvedBy']);
        
        // Aplicar filtros baseados nas abas
        if ($request->has('created_by')) {
            if ($request->created_by === 'partner' && $user->hasPartner()) {
                $query->where('created_by', $user->partner_id);
            } elseif ($request->created_by == $user->id) {
                $query->where('created_by', $user->id);
            }
        } else {
            // Padrão: mostrar todas as transações (usuário + parceiro se existir)
            $query->where(function($q) use ($user) {
                $q->where('created_by', $user->id);
                if ($user->hasPartner()) {
                    $q->orWhere('created_by', $user->partner_id);
                }
            });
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
        
        $transactions = $query->orderBy('created_at', 'desc')->paginate(20);

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'canCreate' => true,
            'auth' => [
                'user' => $user
            ],
            'hasPartner' => $user->hasPartner(),
            'partnerName' => $user->hasPartner() ? $user->getPartner()->name : null,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = Auth::user();
        
        // Buscar categorias ativas do usuário e padrão
        $categories = Category::where('is_active', true)
            ->where(function($query) use ($user) {
                $query->whereNull('user_id') // Categorias padrão
                      ->orWhere('user_id', $user->id); // Categorias do usuário
            })
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        return Inertia::render('Transactions/Create', [
            'categories' => $categories,
            'form' => [
                'description' => '',
                'amount' => '',
                'type' => 'expense',
                'category_id' => '',
                'date' => now()->format('Y-m-d'),
                'notes' => '',
                'errors' => []
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTransactionRequest $request)
    {
        $user = Auth::user();
        
        // Determinar status baseado nas regras de negócio
        $status = $this->determineTransactionStatus($user, $request->amount);
        
        $transaction = Transaction::create([
            'description' => $request->description,
            'amount' => $request->amount,
            'type' => $request->type,
            'category_id' => $request->category_id,
            'date' => $request->date,
            'notes' => $request->notes,
            'created_by' => $user->id,
            'status' => $status,
        ]);

        // Se foi aprovada automaticamente, definir quem aprovou
        if ($status === 'approved') {
            $transaction->update([
                'approved_by' => $user->id,
                'approved_at' => now(),
                'auto_approved' => true,
            ]);
        }

        $message = $status === 'approved' 
            ? 'Transação criada e aprovada automaticamente!' 
            : 'Transação criada com sucesso! Aguardando aprovação.';

        return redirect()->route('transactions.show', $transaction)
            ->with('success', $message);
    }

    /**
     * Determina o status da transação baseado nas regras de auto-aprovação
     */
    private function determineTransactionStatus($user, $amount)
    {
        // Se o usuário tem limite de auto-aprovação configurado e o valor está dentro do limite
        if ($user->canAutoApprove($amount)) {
            return 'approved';
        }

        // Caso contrário, fica pendente
        return 'pending';
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        $transaction->load(['category', 'createdBy', 'approvedBy']);

        return Inertia::render('Transactions/Show', [
            'transaction' => [
                'id' => $transaction->id,
                'description' => $transaction->description,
                'amount' => $transaction->amount,
                'type' => $transaction->type,
                'category' => $transaction->category,
                'date' => $transaction->date->format('Y-m-d'),
                'notes' => $transaction->notes,
                'status' => $transaction->status,
                'auto_approved' => $transaction->auto_approved,
                'created_by' => $transaction->createdBy,
                'approved_by' => $transaction->approvedBy,
                'created_at' => $transaction->created_at,
                'updated_at' => $transaction->updated_at,
            ],
            'auth' => [
                'user' => Auth::user()
            ],
            'hasPartner' => Auth::user()->hasPartner(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        $user = Auth::user();
        
        // Buscar categorias ativas do usuário e padrão
        $categories = Category::where('is_active', true)
            ->where(function($query) use ($user) {
                $query->whereNull('user_id') // Categorias padrão
                      ->orWhere('user_id', $user->id); // Categorias do usuário
            })
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        return Inertia::render('Transactions/Edit', [
            'transaction' => [
                'id' => $transaction->id,
                'description' => $transaction->description,
                'amount' => $transaction->amount,
                'type' => $transaction->type,
                'category_id' => $transaction->category_id,
                'date' => $transaction->date->format('Y-m-d'),
                'notes' => $transaction->notes,
                'status' => $transaction->status,
            ],
            'categories' => $categories,
            'form' => [
                'description' => $transaction->description,
                'amount' => $transaction->amount,
                'type' => $transaction->type,
                'category_id' => $transaction->category_id,
                'date' => $transaction->date->format('Y-m-d'),
                'notes' => $transaction->notes,
                'errors' => []
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTransactionRequest $request, Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        $transaction->update($request->validated());

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Transação atualizada com sucesso!');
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

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Transação aprovada com sucesso!');
    }

    /**
     * Reject a transaction
     */
    public function reject(Transaction $transaction)
    {
        $this->authorize('approve', $transaction);

        $transaction->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Transação rejeitada.');
    }

    /**
     * Get transaction statistics for the authenticated user
     */
    public function statistics(Request $request)
    {
        $user = Auth::user();
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $statistics = $this->transactionService->getTransactionStatistics($user, $startDate, $endDate);

        return response()->json($statistics);
    }

    /**
     * Get monthly balance history for the authenticated user
     */
    public function balanceHistory(Request $request)
    {
        $user = Auth::user();
        $months = $request->get('months', 12);

        $history = $this->transactionService->getMonthlyBalanceHistory($user, $months);

        return response()->json($history);
    }

    /**
     * Get financial metrics for the authenticated user
     */
    public function financialMetrics()
    {
        $user = Auth::user();
        $metrics = $this->transactionService->getFinancialMetrics($user);

        return response()->json($metrics);
    }
}