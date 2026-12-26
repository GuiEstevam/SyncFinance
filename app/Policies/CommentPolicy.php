<?php

namespace App\Policies;

use Illuminate\Auth\Access\Response;
use App\Models\TransactionComment;
use App\Models\User;

class CommentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, TransactionComment $comment): bool
    {
        return true; // Comentários são visíveis para quem pode ver a transação
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, TransactionComment $comment): bool
    {
        // Só pode editar próprio comentário
        return $comment->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, TransactionComment $comment): bool
    {
        // Só pode deletar próprio comentário
        return $comment->user_id === $user->id;
    }
}
