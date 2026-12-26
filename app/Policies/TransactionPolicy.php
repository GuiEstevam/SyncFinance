<?php

namespace App\Policies;

use Illuminate\Auth\Access\Response;
use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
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
        // Só pode editar se criou a transação e ela ainda está pendente
        return $transaction->created_by === $user->id && 
               $transaction->status === 'pending';
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        // Só pode deletar se criou a transação e ela ainda está pendente
        return $transaction->created_by === $user->id && 
               $transaction->status === 'pending';
    }

    /**
     * Determine whether the user can approve the model.
     */
    public function approve(User $user, Transaction $transaction): bool
    {
        // Só pode aprovar transações pendentes ou em revisão
        if (!in_array($transaction->status, ['pending', 'under_review'])) {
            return false;
        }

        // Se NÃO tem parceiro: aprova apenas as próprias transações
        if (!$user->hasPartner()) {
            return $transaction->created_by === $user->id;
        }

        // Se TEM parceiro: só pode aprovar transação do parceiro (não própria)
        if ($user->hasPartner() && $transaction->created_by === $user->getPartner()->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can request review for the model.
     */
    public function requestReview(User $user, Transaction $transaction): bool
    {
        // Só pode solicitar revisão de transações pendentes
        if ($transaction->status !== 'pending') {
            return false;
        }

        // Só pode solicitar revisão se TEM parceiro
        if (!$user->hasPartner()) {
            return false;
        }

        // Só pode solicitar revisão de transação do parceiro (não própria)
        if ($transaction->created_by === $user->getPartner()->id) {
            return true;
        }

        return false;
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