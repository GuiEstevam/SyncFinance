<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TransactionPolicy
{
    /**
     * Dias em que uma transação aprovada ainda pode ser editada (RN008.1).
     */
    private const APPROVED_EDIT_DAYS = 30;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Usuários autenticados podem ver transações
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Transaction $transaction): bool
    {
        // Pode ver se criou a transação
        if ($transaction->created_by === $user->id) {
            return true;
        }

        // Pode ver se tem parceiro e a transação é do parceiro
        if ($user->hasPartner() && $transaction->created_by === $user->getPartner()->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true; // Usuários autenticados podem criar transações
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Transaction $transaction): bool
    {
        if ($transaction->created_by !== $user->id) {
            return false;
        }

        // Em revisão, o parceiro pediu justamente que quem criou corrigisse
        if (in_array($transaction->status, ['pending', 'under_review'])) {
            return true;
        }

        // Sem parceiro, a transação já nasce aprovada: precisa dar para corrigir um erro
        return ! $user->hasPartner()
            && $transaction->status === 'approved'
            && ($transaction->approved_at ?? $transaction->created_at)->gte(now()->subDays(self::APPROVED_EDIT_DAYS));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        if ($transaction->created_by !== $user->id) {
            return false;
        }

        // Sem parceiro, também a aprovada
        return in_array($transaction->status, ['pending', 'under_review', 'rejected'])
            || (! $user->hasPartner() && $transaction->status === 'approved');
    }

    /**
     * Determine whether the user can approve the model.
     */
    public function approve(User $user, Transaction $transaction): bool|Response
    {
        if (! $this->canAnswer($user, $transaction)) {
            return false;
        }

        // Só pode aprovar transações pendentes ou em revisão
        return in_array($transaction->status, ['pending', 'under_review'])
            ? true
            : $this->alreadyAnswered($transaction);
    }

    /**
     * Recusar é responder ao parceiro: quem está sozinho exclui a própria transação.
     */
    public function reject(User $user, Transaction $transaction): bool|Response
    {
        return $user->hasPartner() ? $this->approve($user, $transaction) : false;
    }

    /**
     * Determine whether the user can request review for the model.
     */
    public function requestReview(User $user, Transaction $transaction): bool|Response
    {
        // Só pode solicitar revisão de transação do parceiro (não própria)
        if (! $user->hasPartner() || ! $this->canAnswer($user, $transaction)) {
            return false;
        }

        // Só pode solicitar revisão de transações pendentes
        return $transaction->status === 'pending' ? true : $this->alreadyAnswered($transaction);
    }

    /**
     * Com parceiro, responde pelas transações dele; sem parceiro, só pelas próprias.
     */
    private function canAnswer(User $user, Transaction $transaction): bool
    {
        return $transaction->created_by === ($user->hasPartner() ? $user->getPartner()->id : $user->id);
    }

    /**
     * Recusa com o motivo, só para quem poderia responder: a tela pode estar desatualizada.
     */
    private function alreadyAnswered(Transaction $transaction): Response
    {
        return Response::deny(match ($transaction->status) {
            'approved' => 'Esta transação já foi aprovada.',
            'rejected' => 'Esta transação já foi recusada.',
            'under_review' => 'Esta transação já está em revisão.',
            default => 'Esta transação já foi respondida.',
        });
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Transaction $transaction): bool
    {
        return false; // Não implementado
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Transaction $transaction): bool
    {
        return false; // Não implementado
    }
}
