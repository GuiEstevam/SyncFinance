<?php

namespace App\Http\Controllers;

use App\Events\CommentCreated as CommentCreatedEvent;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\UpdateCommentRequest;
use App\Models\Transaction;
use App\Models\TransactionComment;
use App\Services\TransactionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    use AuthorizesRequests;

    /**
     * Store a newly created comment.
     */
    public function store(StoreCommentRequest $request, Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        $comment = TransactionComment::create([
            'transaction_id' => $transaction->id,
            'user_id' => Auth::id(),
            'comment' => $request->comment,
        ]);
        $comment->load(['user' => TransactionService::publicUser()]);

        event(new CommentCreatedEvent($comment, $transaction, Auth::user()));

        return redirect()->back()
            ->with('success', 'Comentário adicionado com sucesso!')
            ->with('comment_sync', [
                'transaction_id' => $transaction->id,
                'action' => 'created',
                'comment' => $comment,
            ]);
    }

    /**
     * Update the specified comment.
     */
    public function update(UpdateCommentRequest $request, TransactionComment $comment)
    {
        $this->authorize('update', $comment);

        $comment->update([
            'comment' => $request->comment,
        ]);
        $comment->load(['user' => TransactionService::publicUser()]);

        return redirect()->back()
            ->with('success', 'Comentário atualizado com sucesso!')
            ->with('comment_sync', [
                'transaction_id' => $comment->transaction_id,
                'action' => 'updated',
                'comment' => $comment,
            ]);
    }

    /**
     * Remove the specified comment.
     */
    public function destroy(TransactionComment $comment)
    {
        $this->authorize('delete', $comment);

        $transactionId = $comment->transaction_id;
        $commentId = $comment->id;
        $comment->delete();

        return redirect()->back()
            ->with('success', 'Comentário excluído com sucesso!')
            ->with('comment_sync', [
                'transaction_id' => $transactionId,
                'action' => 'deleted',
                'comment_id' => $commentId,
            ]);
    }
}
