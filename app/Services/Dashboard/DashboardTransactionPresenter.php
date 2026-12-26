<?php

namespace App\Services\Dashboard;

use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Support\Collection;

class DashboardTransactionPresenter
{
    public function statusLabel(string $status): string
    {
        return match ($status) {
            'approved' => 'Aprovada',
            'pending' => 'Pendente',
            'under_review' => 'Em revisão',
            'rejected' => 'Recusada',
            default => 'Desconhecido',
        };
    }

    public function mapRecent(Transaction $transaction, User $viewer, bool $isOwn): array
    {
        return [
            'id' => $transaction->id,
            'description' => $transaction->description,
            'amount' => $transaction->type === 'income' ? $transaction->amount : -$transaction->amount,
            'date' => $transaction->date,
            'category' => $transaction->category->name ?? 'Sem categoria',
            'category_icon' => $transaction->category->icon ?? null,
            'category_color' => $transaction->category->color ?? null,
            'status' => $transaction->status,
            'status_label' => $this->statusLabel($transaction->status),
            'created_by_name' => $transaction->createdBy->name ?? ($isOwn ? 'Usuário' : 'Parceiro'),
            'is_own_transaction' => $isOwn,
        ];
    }

    public function mapPendingForApproval(Transaction $transaction, User $user): array
    {
        return [
            'id' => $transaction->id,
            'description' => $transaction->description,
            'amount' => $transaction->type === 'income' ? $transaction->amount : -$transaction->amount,
            'date' => $transaction->date,
            'category' => $transaction->category->name ?? 'Sem categoria',
            'category_icon' => $transaction->category->icon ?? null,
            'category_color' => $transaction->category->color ?? null,
            'created_by_name' => $transaction->createdBy->name ?? 'Parceiro',
            'status' => $transaction->status,
            'is_own_transaction' => $transaction->created_by === $user->id,
            'reviewed_by_name' => $transaction->approvedBy->name ?? 'Parceiro',
        ];
    }

    /**
     * Transações recentes: individual / partner / unified.
     */
    public function recentGroups(User $user): array
    {
        $individual = Transaction::with(['category', 'createdBy'])
            ->where('created_by', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(fn ($t) => $this->mapRecent($t, $user, true));

        $groups = [
            'individual' => $individual,
            'partner' => collect(),
            'unified' => collect(),
        ];

        if ($user->hasPartner()) {
            $groups['partner'] = Transaction::with(['category', 'createdBy'])
                ->where('created_by', $user->partner_id)
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(fn ($t) => $this->mapRecent($t, $user, false));

            $groups['unified'] = Transaction::with(['category', 'createdBy'])
                ->where(function ($query) use ($user) {
                    $query->where('created_by', $user->id)
                        ->orWhere('created_by', $user->partner_id);
                })
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(fn ($t) => $this->mapRecent($t, $user, $t->created_by === $user->id));
        } else {
            $groups['unified'] = $individual;
        }

        return $groups;
    }

    /**
     * Transações completas das listas do Início, por id, no formato que o modal de detalhes espera.
     */
    public function details(array $recentGroups, Collection $pending): Collection
    {
        $ids = collect($recentGroups)->flatten(1)->concat($pending)->pluck('id')->unique();

        return Transaction::with(TransactionService::viewRelations())
            ->findMany($ids)
            ->keyBy('id');
    }

    /**
     * O que o casal precisa resolver: as pendentes do parceiro e as em revisão dos dois.
     */
    public function pendingForApproval(User $user): Collection
    {
        if (! $user->hasPartner()) {
            return collect();
        }

        return Transaction::with(['category', 'createdBy', 'approvedBy'])
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->where('created_by', $user->partner_id)->where('status', 'pending'))
                ->orWhere(fn ($query) => $query
                    ->whereIn('created_by', [$user->id, $user->partner_id])
                    ->where('status', 'under_review')))
            ->orderByRaw("CASE WHEN status = 'under_review' THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get()
            ->map(fn ($t) => $this->mapPendingForApproval($t, $user));
    }
}
