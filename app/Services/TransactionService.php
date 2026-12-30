<?php

namespace App\Services;

use App\Events\TransactionApproved as TransactionApprovedEvent;
use App\Events\TransactionCorrected as TransactionCorrectedEvent;
use App\Events\TransactionCreated as TransactionCreatedEvent;
use App\Events\TransactionRejected as TransactionRejectedEvent;
use App\Events\TransactionReviewRequested as TransactionReviewRequestedEvent;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    /**
     * Restringe um usuário relacionado ao que pode ir para o navegador: id, nome e foto.
     * profile_photo_path é lido só para montar profile_photo_url.
     */
    public static function publicUser(): \Closure
    {
        return fn ($relation) => $relation
            ->select(['id', 'name', 'profile_photo_path'])
            ->afterQuery(fn ($users) => $users->each->setVisible(['id', 'name', 'profile_photo_url']));
    }

    /**
     * Relações de uma transação exibidas na interface
     */
    public static function viewRelations(): array
    {
        return [
            'category',
            'createdBy' => self::publicUser(),
            'approvedBy' => self::publicUser(),
            'comments.user' => self::publicUser(),
        ];
    }

    /**
     * Sem parceiro não há quem aprove: entra aprovada. Com parceiro, vale o limite de auto-aprovação.
     */
    public function determineTransactionStatus(User $user, float $amount): string
    {
        if (! $user->hasPartner() || $user->canAutoApprove($amount)) {
            return 'approved';
        }

        return 'pending';
    }

    /**
     * Cria uma transação com auto-aprovação quando aplicável
     */
    public function createTransaction(User $user, array $data): Transaction
    {
        $status = $this->determineTransactionStatus($user, (float) $data['amount']);

        $transaction = Transaction::create([
            'description' => $data['description'],
            'amount' => $data['amount'],
            'type' => $data['type'],
            'category_id' => $data['category_id'],
            'date' => $data['date'],
            'notes' => $data['notes'] ?? null,
            'created_by' => $user->id,
            'status' => $status,
        ]);

        if ($status === 'approved') {
            $transaction->update([
                'approved_by' => $user->id,
                'approved_at' => now(),
                'auto_approved' => true,
            ]);
        }

        $transaction->load(self::viewRelations());

        event(new TransactionCreatedEvent($transaction, $user));

        return $transaction;
    }

    /**
     * Atualiza uma transação e recarrega relações usadas na UI.
     * Corrigir uma transação em revisão a devolve para a aprovação do parceiro;
     * $corrected informa se foi o caso, pelo status gravado no momento da edição.
     */
    public function updateTransaction(Transaction $transaction, array $data, User $actor, ?bool &$corrected = null): Transaction
    {
        $this->writeLocked($transaction, $actor, 'update', function (Transaction $locked) use ($data, &$corrected) {
            $corrected = $locked->status === 'under_review';

            if ($corrected) {
                $data = array_merge($data, ['status' => 'pending', 'approved_by' => null, 'approved_at' => null]);
            }

            $locked->update($data);
        });

        if ($corrected) {
            event(new TransactionCorrectedEvent($transaction, $transaction->createdBy));
        }

        $transaction->refresh();
        $transaction->load(self::viewRelations());

        return $transaction;
    }

    /**
     * Mensagem de sucesso após criação
     */
    public function getCreatedMessage(Transaction $transaction): string
    {
        return $transaction->status === 'approved'
            ? 'Transação criada e aprovada automaticamente!'
            : 'Transação criada com sucesso! Aguardando aprovação.';
    }

    /**
     * Aprova uma transação, desde que ela ainda seja a que a pessoa viu
     *
     * @param  array{amount: mixed, type: string, date: mixed, category_id: mixed}  $seen
     */
    public function approveTransaction(Transaction $transaction, User $approver, array $seen): void
    {
        $this->writeLocked($transaction, $approver, 'approve', fn (Transaction $locked) => $locked->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'auto_approved' => false,
        ]), $seen);

        event(new TransactionApprovedEvent($transaction, $approver));
    }

    /**
     * Recusa uma transação do parceiro
     */
    public function rejectTransaction(Transaction $transaction, User $approver): void
    {
        $this->writeLocked($transaction, $approver, 'reject', fn (Transaction $locked) => $locked->update([
            'status' => 'rejected',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]));

        event(new TransactionRejectedEvent($transaction, $approver));
    }

    /**
     * Devolve a transação do parceiro para quem criou revisar
     */
    public function requestReview(Transaction $transaction, User $reviewer): void
    {
        $this->writeLocked($transaction, $reviewer, 'requestReview', fn (Transaction $locked) => $locked->update([
            'status' => 'under_review',
            'approved_by' => $reviewer->id,
            'approved_at' => now(),
        ]));

        event(new TransactionReviewRequestedEvent($transaction, $reviewer));
    }

    /**
     * Exclui uma transação
     */
    public function deleteTransaction(Transaction $transaction, User $actor): void
    {
        $this->writeLocked($transaction, $actor, 'delete', function (Transaction $locked) use ($transaction) {
            $locked->delete();
            $transaction->exists = false;
        });
    }

    /**
     * Grava com o registro travado, repetindo a policy sobre o estado atual:
     * a cópia recebida pode ter sido lida antes de outra requisição responder, editar ou excluir.
     * Com $seen, recusa também se o que a pessoa viu na tela já não confere.
     * Os eventos ficam com quem chama, depois da gravação.
     *
     * @throws ValidationException
     */
    private function writeLocked(Transaction $transaction, User $actor, string $ability, \Closure $write, ?array $seen = null): void
    {
        DB::transaction(function () use ($transaction, $actor, $ability, $write, $seen) {
            $locked = Transaction::whereKey($transaction->getKey())->lockForUpdate()->first();

            if (! $locked
                || Gate::forUser($actor)->denies($ability, $locked)
                || ($seen !== null && $this->comparable($seen) !== $this->comparable($locked->getAttributes()))) {
                Log::info('Ação em transação recusada: estado mudou', [
                    'transaction_id' => $transaction->getKey(),
                    'action' => $ability,
                    'status' => $locked?->status,
                ]);

                // `http_error` faz a tela mostrar a mensagem como erro
                throw ValidationException::withMessages([
                    'http_error' => $locked
                        ? 'Esta transação mudou enquanto você a via e a ação não foi aplicada. Atualize a tela e confira.'
                        : 'Esta transação já foi excluída.',
                ]);
            }

            $write($locked);

            // Mantém o objeto de quem chamou em dia
            $transaction->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * O que decide uma aprovação, sem diferença de formato: valor em centavos e data sem hora.
     */
    private function comparable(array $data): array
    {
        return [
            (int) round((float) $data['amount'] * 100),
            $data['type'],
            Carbon::parse($data['date'])->toDateString(),
            isset($data['category_id']) ? (int) $data['category_id'] : null,
        ];
    }
}
