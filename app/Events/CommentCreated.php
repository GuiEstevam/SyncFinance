<?php

namespace App\Events;

use App\Models\Transaction;
use App\Models\TransactionComment;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CommentCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public TransactionComment $comment,
        public Transaction $transaction,
        public User $user
    ) {}
}
