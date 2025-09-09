<?php

namespace App\Services;

use App\Models\User;
use App\Models\Transaction;
use Carbon\Carbon;

class DashboardService
{
    /**
     * Calcular dados do dashboard para um usuário
     */
    public function getDashboardData(User $user, int $month = null, int $year = null, string $period = 'current'): array
    {
        // Processar período selecionado
        $dateRange = $this->getDateRangeFromPeriod($period);
        $month = $dateRange['month'];
        $year = $dateRange['year'];

        // Buscar transações do usuário E do parceiro (se existir) no período selecionado
        $userTransactions = Transaction::where('created_by', $user->id)
            ->whereBetween('date', [$dateRange['start_date'], $dateRange['end_date']])
            ->get();
        $partnerTransactions = collect();
        
        if ($user->hasPartner()) {
            $partnerTransactions = Transaction::where('created_by', $user->partner_id)
                ->whereBetween('date', [$dateRange['start_date'], $dateRange['end_date']])
                ->get();
        }
        
        // Combinar todas as transações
        $allTransactions = $userTransactions->concat($partnerTransactions);

        // Separar transações por status (unificadas)
        $approvedTransactions = $allTransactions->where('status', 'approved');
        $pendingTransactions = $allTransactions->where('status', 'pending');

        // Calcular indicadores unificados para transações aprovadas (saldo real)
        $approvedIncome = $approvedTransactions->where('type', 'income')->sum('amount');
        $approvedExpenses = $approvedTransactions->where('type', 'expense')->sum('amount');
        $realBalance = $approvedIncome - $approvedExpenses;

        // Calcular indicadores unificados para transações pendentes
        $pendingIncome = $pendingTransactions->where('type', 'income')->sum('amount');
        $pendingExpenses = $pendingTransactions->where('type', 'expense')->sum('amount');
        $pendingBalance = $pendingIncome - $pendingExpenses;

        // Saldo projetado unificado (aprovadas + pendentes)
        $projectedBalance = $realBalance + $pendingBalance;

        // Verificar se tem parceiro
        $hasPartner = $user->hasPartner();
        
        // Calcular dados individuais (apenas do usuário atual)
        $userTransactions = $allTransactions->where('created_by', $user->id);
        $userApprovedTransactions = $userTransactions->where('status', 'approved');
        $userPendingTransactions = $userTransactions->where('status', 'pending');

        $userApprovedIncome = $userApprovedTransactions->where('type', 'income')->sum('amount');
        $userApprovedExpenses = $userApprovedTransactions->where('type', 'expense')->sum('amount');
        $userRealBalance = $userApprovedIncome - $userApprovedExpenses;

        $userPendingIncome = $userPendingTransactions->where('type', 'income')->sum('amount');
        $userPendingExpenses = $userPendingTransactions->where('type', 'expense')->sum('amount');
        $userPendingBalance = $userPendingIncome - $userPendingExpenses;

        $userProjectedBalance = $userRealBalance + $userPendingBalance;

        // Calcular dados do parceiro (se existir)
        $partnerData = [
            'real_balance' => 0,
            'pending_balance' => 0,
            'projected_balance' => 0,
            'approved_income' => 0,
            'approved_expenses' => 0,
            'pending_income' => 0,
            'pending_expenses' => 0,
            'total_approved_transactions' => 0,
            'total_pending_transactions' => 0,
        ];

        if ($hasPartner) {
            $partnerTransactions = $allTransactions->where('created_by', $user->partner_id);
            $partnerApprovedTransactions = $partnerTransactions->where('status', 'approved');
            $partnerPendingTransactions = $partnerTransactions->where('status', 'pending');

            $partnerApprovedIncome = $partnerApprovedTransactions->where('type', 'income')->sum('amount');
            $partnerApprovedExpenses = $partnerApprovedTransactions->where('type', 'expense')->sum('amount');
            $partnerRealBalance = $partnerApprovedIncome - $partnerApprovedExpenses;

            $partnerPendingIncome = $partnerPendingTransactions->where('type', 'income')->sum('amount');
            $partnerPendingExpenses = $partnerPendingTransactions->where('type', 'expense')->sum('amount');
            $partnerPendingBalance = $partnerPendingIncome - $partnerPendingExpenses;

            $partnerProjectedBalance = $partnerRealBalance + $partnerPendingBalance;

            $partnerData = [
                'real_balance' => $partnerRealBalance,
                'pending_balance' => $partnerPendingBalance,
                'projected_balance' => $partnerProjectedBalance,
                'approved_income' => $partnerApprovedIncome,
                'approved_expenses' => $partnerApprovedExpenses,
                'pending_income' => $partnerPendingIncome,
                'pending_expenses' => $partnerPendingExpenses,
                'total_approved_transactions' => $partnerApprovedTransactions->count(),
                'total_pending_transactions' => $partnerPendingTransactions->count(),
            ];
        }

        // Buscar transações recentes separadas por usuário
        $recentTransactions = [
            'individual' => Transaction::with(['category', 'createdBy'])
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
                        'status' => $transaction->status,
                        'status_label' => $this->getStatusLabel($transaction->status),
                        'created_by_name' => $transaction->createdBy->name ?? 'Usuário',
                        'is_own_transaction' => true,
                    ];
                }),
            'partner' => collect(),
            'unified' => collect(),
        ];

        // Buscar transações do parceiro (se existir)
        if ($user->hasPartner()) {
            $recentTransactions['partner'] = Transaction::with(['category', 'createdBy'])
                ->where('created_by', $user->partner_id)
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
                        'status' => $transaction->status,
                        'status_label' => $this->getStatusLabel($transaction->status),
                        'created_by_name' => $transaction->createdBy->name ?? 'Parceiro',
                        'is_own_transaction' => false,
                    ];
                });

            // Buscar transações unificadas (ambos os usuários)
            $recentTransactions['unified'] = Transaction::with(['category', 'createdBy'])
                ->where(function($query) use ($user) {
                    $query->where('created_by', $user->id);
                    $query->orWhere('created_by', $user->partner_id);
                })
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($transaction) use ($user) {
                    return [
                        'id' => $transaction->id,
                        'description' => $transaction->description,
                        'amount' => $transaction->type === 'income' ? $transaction->amount : -$transaction->amount,
                        'date' => $transaction->date,
                        'category' => $transaction->category->name ?? 'Sem categoria',
                        'status' => $transaction->status,
                        'status_label' => $this->getStatusLabel($transaction->status),
                        'created_by_name' => $transaction->createdBy->name ?? 'Usuário',
                        'is_own_transaction' => $transaction->created_by === $user->id,
                    ];
                });
        } else {
            // Sem parceiro, unificado = individual
            $recentTransactions['unified'] = $recentTransactions['individual'];
        }

        // Buscar transações pendentes para aprovação (do parceiro)
        $pendingForApproval = [];
        if ($user->hasPartner()) {
            $pendingForApproval = Transaction::with(['category', 'createdBy'])
                ->where('created_by', $user->partner_id)
                ->where('status', 'pending')
                ->orderBy('created_at', 'desc')
                ->limit(3)
                ->get()
                ->map(function ($transaction) {
                    return [
                        'id' => $transaction->id,
                        'description' => $transaction->description,
                        'amount' => $transaction->type === 'income' ? $transaction->amount : -$transaction->amount,
                        'date' => $transaction->date,
                        'category' => $transaction->category->name ?? 'Sem categoria',
                        'created_by_name' => $transaction->createdBy->name ?? 'Parceiro',
                    ];
                });
        }

        // Preparar dados para gráficos
        $chartData = [
            'individual' => [
                'income_vs_expenses' => [
                    'labels' => ['Receitas', 'Despesas'],
                    'datasets' => [
                        [
                            'label' => 'Valores Aprovados',
                            'data' => [$userApprovedIncome, $userApprovedExpenses],
                            'backgroundColor' => ['#10B981', '#EF4444'],
                            'borderColor' => ['#059669', '#DC2626'],
                            'borderWidth' => 1,
                        ]
                    ]
                ],
                'monthly_trend' => [
                    'labels' => $this->getLast6Months($year, $month),
                    'datasets' => [
                        [
                            'label' => 'Receitas',
                            'data' => $this->getMonthlyData($user, 'income', 6),
                            'borderColor' => '#10B981',
                            'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                            'tension' => 0.4,
                            'fill' => false,
                        ],
                        [
                            'label' => 'Despesas',
                            'data' => $this->getMonthlyData($user, 'expense', 6),
                            'borderColor' => '#EF4444',
                            'backgroundColor' => 'rgba(239, 68, 68, 0.1)',
                            'tension' => 0.4,
                            'fill' => false,
                        ]
                    ]
                ]
            ],
            'partner' => [
                'income_vs_expenses' => [
                    'labels' => ['Receitas', 'Despesas'],
                    'datasets' => [
                        [
                            'label' => 'Valores Aprovados',
                            'data' => [$partnerData['approved_income'], $partnerData['approved_expenses']],
                            'backgroundColor' => ['#10B981', '#EF4444'],
                            'borderColor' => ['#059669', '#DC2626'],
                            'borderWidth' => 1,
                        ]
                    ]
                ],
                'monthly_trend' => [
                    'labels' => $this->getLast6Months($year, $month),
                    'datasets' => [
                        [
                            'label' => 'Receitas',
                            'data' => $hasPartner ? $this->getMonthlyData($user->getPartner(), 'income', 6) : [],
                            'borderColor' => '#10B981',
                            'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                            'tension' => 0.4,
                            'fill' => false,
                        ],
                        [
                            'label' => 'Despesas',
                            'data' => $hasPartner ? $this->getMonthlyData($user->getPartner(), 'expense', 6) : [],
                            'borderColor' => '#EF4444',
                            'backgroundColor' => 'rgba(239, 68, 68, 0.1)',
                            'tension' => 0.4,
                            'fill' => false,
                        ]
                    ]
                ]
            ],
            'unified' => [
                'income_vs_expenses' => [
                    'labels' => ['Receitas', 'Despesas'],
                    'datasets' => [
                        [
                            'label' => 'Valores Aprovados',
                            'data' => [$approvedIncome, $approvedExpenses],
                            'backgroundColor' => ['#10B981', '#EF4444'],
                            'borderColor' => ['#059669', '#DC2626'],
                            'borderWidth' => 1,
                        ]
                    ]
                ],
                'monthly_trend' => [
                    'labels' => $this->getLast6Months($year, $month),
                    'datasets' => [
                        [
                            'label' => 'Receitas',
                            'data' => $this->getMonthlyData($user, 'income', 6, true),
                            'borderColor' => '#10B981',
                            'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                            'tension' => 0.4,
                            'fill' => false,
                        ],
                        [
                            'label' => 'Despesas',
                            'data' => $this->getMonthlyData($user, 'expense', 6, true),
                            'borderColor' => '#EF4444',
                            'backgroundColor' => 'rgba(239, 68, 68, 0.1)',
                            'tension' => 0.4,
                            'fill' => false,
                        ]
                    ]
                ]
            ]
        ];

        return [
            // Dados unificados (usuário + parceiro)
            'unified' => [
                'real_balance' => $realBalance,
                'pending_balance' => $pendingBalance,
                'projected_balance' => $projectedBalance,
                'approved_income' => $approvedIncome,
                'approved_expenses' => $approvedExpenses,
                'pending_income' => $pendingIncome,
                'pending_expenses' => $pendingExpenses,
                'total_approved_transactions' => $approvedTransactions->count(),
                'total_pending_transactions' => $pendingTransactions->count(),
            ],
            // Dados individuais (apenas do usuário)
            'individual' => [
                'real_balance' => $userRealBalance,
                'pending_balance' => $userPendingBalance,
                'projected_balance' => $userProjectedBalance,
                'approved_income' => $userApprovedIncome,
                'approved_expenses' => $userApprovedExpenses,
                'pending_income' => $userPendingIncome,
                'pending_expenses' => $userPendingExpenses,
                'total_approved_transactions' => $userApprovedTransactions->count(),
                'total_pending_transactions' => $userPendingTransactions->count(),
                'monthly_growth' => $this->calculateMonthlyGrowth($user, $year, $month),
                'income_trend' => $this->calculateIncomeTrend($user, $year, $month),
                'expense_trend' => $this->calculateExpenseTrend($user, $year, $month),
            ],
            // Dados do parceiro
            'partner' => $partnerData,
            // Dados compartilhados
            'recent_transactions' => $recentTransactions,
            'pending_for_approval' => $pendingForApproval,
            'chart_data' => $chartData,
            
            // Metadados
            'month' => $month,
            'year' => $year,
            'month_name' => Carbon::create($year, $month)->locale('pt_BR')->monthName,
            'has_partner' => $user->hasPartner(),
            'partner_name' => $user->hasPartner() ? $user->partner->name : null,
        ];
    }

    /**
     * Obter últimos 6 meses para gráficos
     */
    private function getLast6Months(int $currentYear, int $currentMonth): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::create($currentYear, $currentMonth)->subMonths($i);
            $months[] = $date->locale('pt_BR')->monthName;
        }
        return $months;
    }

    /**
     * Obter dados mensais para gráficos
     */
    private function getMonthlyData(User $user, string $type, int $months, bool $includePartner = false): array
    {
        $data = [];
        $currentDate = Carbon::now();
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = $currentDate->copy()->subMonths($i);
            
            $query = Transaction::where('type', $type)
                ->where('status', 'approved')
                ->whereYear('date', $date->year)
                ->whereMonth('date', $date->month);
            
            if ($includePartner && $user->hasPartner()) {
                $query->where(function($q) use ($user) {
                    $q->where('created_by', $user->id)
                      ->orWhere('created_by', $user->partner_id);
                });
            } else {
                $query->where('created_by', $user->id);
            }
            
            $data[] = $query->sum('amount');
        }
        
        return $data;
    }

    /**
     * Obter dados comparativos com mês anterior
     */
    public function getComparisonData(User $user, int $month = null, int $year = null): array
    {
        $month = $month ?? now()->month;
        $year = $year ?? now()->year;

        // Mês atual
        $currentData = $this->getDashboardData($user, $month, $year);

        // Mês anterior
        $previousMonth = $month == 1 ? 12 : $month - 1;
        $previousYear = $month == 1 ? $year - 1 : $year;
        $previousData = $this->getDashboardData($user, $previousMonth, $previousYear);

        // Calcular variações usando dados unificados
        $incomeVariation = $this->calculateVariation($currentData['unified']['approved_income'], $previousData['unified']['approved_income']);
        $expenseVariation = $this->calculateVariation($currentData['unified']['approved_expenses'], $previousData['unified']['approved_expenses']);
        $balanceVariation = $this->calculateVariation($currentData['unified']['real_balance'], $previousData['unified']['real_balance']);

        return [
            'current' => $currentData,
            'previous' => $previousData,
            'variations' => [
                'income' => $incomeVariation,
                'expenses' => $expenseVariation,
                'balance' => $balanceVariation,
            ],
        ];
    }

    /**
     * Calcular variação percentual
     */
    private function calculateVariation(float $current, float $previous): array
    {
        if ($previous == 0) {
            return [
                'percentage' => $current > 0 ? 100 : 0,
                'value' => $current,
                'trend' => $current > 0 ? 'up' : 'neutral',
            ];
        }

        $percentage = (($current - $previous) / $previous) * 100;
        $value = $current - $previous;

        return [
            'percentage' => round($percentage, 1),
            'value' => $value,
            'trend' => $percentage > 0 ? 'up' : ($percentage < 0 ? 'down' : 'neutral'),
        ];
    }

    /**
     * Obter label do status
     */
    private function getStatusLabel(string $status): string
    {
        return match($status) {
            'approved' => 'Aprovada',
            'pending' => 'Pendente',
            'rejected' => 'Rejeitada',
            default => 'Desconhecido',
        };
    }

    /**
     * Calcular crescimento mensal
     */
    private function calculateMonthlyGrowth(User $user, int $year, int $month): float
    {
        $currentMonthBalance = $this->calculateMonthlyBalance($user, $year, $month);
        
        $previousMonth = $month === 1 ? 12 : $month - 1;
        $previousYear = $month === 1 ? $year - 1 : $year;
        $previousMonthBalance = $this->calculateMonthlyBalance($user, $previousYear, $previousMonth);
        
        if ($previousMonthBalance == 0) {
            return $currentMonthBalance > 0 ? 100 : 0;
        }
        
        return (($currentMonthBalance - $previousMonthBalance) / abs($previousMonthBalance)) * 100;
    }

    /**
     * Calcular saldo mensal para um usuário específico
     */
    private function calculateMonthlyBalance(User $user, int $year, int $month): float
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        
        $transactions = Transaction::where('created_by', $user->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->where('status', 'approved')
            ->get();
        
        $income = $transactions->where('type', 'income')->sum('amount');
        $expenses = $transactions->where('type', 'expense')->sum('amount');
        
        return $income - $expenses;
    }

    /**
     * Calcular tendência de receitas (últimos 3 meses)
     */
    private function calculateIncomeTrend(User $user, int $year, int $month): float
    {
        $incomes = [];
        for ($i = 2; $i >= 0; $i--) {
            $date = Carbon::create($year, $month)->subMonths($i);
            $incomes[] = $this->getMonthlyIncome($user, $date->year, $date->month);
        }
        
        if (count($incomes) < 2) return 0;
        
        $firstMonth = $incomes[0];
        $lastMonth = $incomes[2];
        
        if ($firstMonth == 0) {
            return $lastMonth > 0 ? 100 : 0;
        }
        
        return (($lastMonth - $firstMonth) / $firstMonth) * 100;
    }

    /**
     * Calcular tendência de despesas (últimos 3 meses)
     */
    private function calculateExpenseTrend(User $user, int $year, int $month): float
    {
        $expenses = [];
        for ($i = 2; $i >= 0; $i--) {
            $date = Carbon::create($year, $month)->subMonths($i);
            $expenses[] = $this->getMonthlyExpense($user, $date->year, $date->month);
        }
        
        if (count($expenses) < 2) return 0;
        
        $firstMonth = $expenses[0];
        $lastMonth = $expenses[2];
        
        if ($firstMonth == 0) {
            return $lastMonth > 0 ? 100 : 0;
        }
        
        return (($lastMonth - $firstMonth) / $firstMonth) * 100;
    }

    /**
     * Obter receitas mensais de um usuário
     */
    private function getMonthlyIncome(User $user, int $year, int $month): float
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        
        return Transaction::where('created_by', $user->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->where('type', 'income')
            ->where('status', 'approved')
            ->sum('amount');
    }

    /**
     * Obter despesas mensais de um usuário
     */
    private function getMonthlyExpense(User $user, int $year, int $month): float
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        
        return Transaction::where('created_by', $user->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->where('type', 'expense')
            ->where('status', 'approved')
            ->sum('amount');
    }

    /**
     * Obter range de datas baseado no período selecionado
     */
    private function getDateRangeFromPeriod(string $period): array
    {
        $now = Carbon::now();
        
        return match($period) {
            'current' => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            'last' => [
                'month' => $now->copy()->subMonth()->month,
                'year' => $now->copy()->subMonth()->year,
                'start_date' => $now->copy()->subMonth()->startOfMonth(),
                'end_date' => $now->copy()->subMonth()->endOfMonth(),
            ],
            'last3' => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->subMonths(2)->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            'last6' => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->subMonths(5)->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            'year' => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->startOfYear(),
                'end_date' => $now->copy()->endOfYear(),
            ],
            'custom' => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            default => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
        };
    }
}
