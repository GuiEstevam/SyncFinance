<?php

namespace App\Services\Dashboard;

use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\TransactionComment;
use App\Models\User;
use Carbon\Carbon;

class DashboardTimelineBuilder
{
    /**
     * Histórico de decisões: transações, comentários, contribuições e metas concluídas.
     */
    public function build(User $user): array
    {
        $events = collect();
        $userIds = $user->hasPartner()
            ? [$user->id, $user->partner_id]
            : [$user->id];

        $transactions = Transaction::with(['category', 'createdBy'])
            ->whereIn('created_by', $userIds)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($transactions as $t) {
            $events->push([
                'type' => 'transaction',
                'icon' => $t->type === 'income' ? 'trending-up-outline' : 'trending-down-outline',
                'title' => $t->status === 'approved' ? 'Transação aprovada' : 'Transação registrada',
                'description' => $t->description . ' - ' . number_format($t->amount, 2, ',', '.'),
                'date' => $t->created_at->toIso8601String(),
                'link' => null,
            ]);
        }

        $transactionIds = Transaction::whereIn('created_by', $userIds)->pluck('id');
        $comments = TransactionComment::with(['transaction', 'user'])
            ->whereIn('transaction_id', $transactionIds)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($comments as $c) {
            $desc = $c->transaction ? mb_strimwidth($c->transaction->description ?? '', 0, 40) : 'Transação';
            $events->push([
                'type' => 'comment',
                'icon' => 'chatbubble-ellipses-outline',
                'title' => 'Comentário em transação',
                'description' => $c->user ? $c->user->name . ' comentou em "' . $desc . '"' : 'Comentário adicionado',
                'date' => $c->created_at->toIso8601String(),
                'link' => null,
            ]);
        }

        $goals = FinancialGoal::where('user_id', $user->id)
            ->where('status', 'active')
            ->get();

        foreach ($goals as $goal) {
            $contributions = $goal->contributions ?? [];
            foreach (array_slice(array_reverse($contributions), 0, 5) as $contrib) {
                $date = $contrib['date'] ?? $contrib['created_at'] ?? null;
                if (!$date) {
                    continue;
                }
                try {
                    $dt = Carbon::parse($date);
                } catch (\Exception $e) {
                    continue;
                }
                $events->push([
                    'type' => 'contribution',
                    'icon' => 'wallet-outline',
                    'title' => 'Contribuição em meta',
                    'description' => number_format($contrib['amount'] ?? 0, 2, ',', '.') . ' em "' . $goal->name . '"',
                    'date' => $dt->toIso8601String(),
                    'link' => null,
                ]);
            }
        }

        $completedGoals = FinancialGoal::where('user_id', $user->id)
            ->where('status', 'completed')
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($completedGoals as $goal) {
            $events->push([
                'type' => 'goal_completed',
                'icon' => 'checkmark-circle-outline',
                'title' => 'Meta concluída',
                'description' => '"' . $goal->name . '"',
                'date' => $goal->updated_at->toIso8601String(),
                'link' => null,
            ]);
        }

        return $events->sortByDesc('date')->take(15)->values()->toArray();
    }
}
