<?php

namespace App\Policies;

use Illuminate\Auth\Access\Response;
use App\Models\FinancialGoal;
use App\Models\User;

class GoalPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Usuários autenticados podem ver suas metas
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, FinancialGoal $goal): bool
    {
        // Só pode ver própria meta
        return (int) $goal->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true; // Usuários autenticados podem criar metas
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, FinancialGoal $goal): bool
    {
        // Só pode editar própria meta
        return (int) $goal->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, FinancialGoal $goal): bool
    {
        // Só pode deletar própria meta
        return (int) $goal->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can add contribution to the goal.
     */
    public function addContribution(User $user, FinancialGoal $goal): bool
    {
        // Só pode adicionar contribuição à própria meta
        return (int) $goal->user_id === (int) $user->id && $goal->status === 'active';
    }

    /**
     * Determine whether the user can mark goal as completed.
     */
    public function markAsCompleted(User $user, FinancialGoal $goal): bool
    {
        // Só pode marcar própria meta como concluída
        return (int) $goal->user_id === (int) $user->id && $goal->status === 'active';
    }
}
