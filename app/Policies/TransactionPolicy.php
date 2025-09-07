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
     * Determine whether the user can approve/reject the model.
     */
    public function approve(User $user, Transaction $transaction): bool
    {
        // Não pode aprovar própria transação
        if ($transaction->created_by === $user->id) {
            return false;
        }

        // Só pode aprovar transações pendentes
        if ($transaction->status !== 'pending') {
            return false;
        }

        // Pode aprovar se tem parceiro e a transação é do parceiro
        if ($user->hasPartner() && $transaction->created_by === $user->getPartner()->id) {
            return true;
        }

        // Para usuários sem parceiro, não pode aprovar transações de outros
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