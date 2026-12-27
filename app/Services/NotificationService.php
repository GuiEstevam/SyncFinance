<?php

namespace App\Services;

use App\Models\FinancialGoal;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * Tipos de notificação suportados
     */
    public const TYPE_TRANSACTION_CREATED = 'transaction_created';

    public const TYPE_TRANSACTION_APPROVED = 'transaction_approved';

    public const TYPE_TRANSACTION_REJECTED = 'transaction_rejected';

    public const TYPE_TRANSACTION_CORRECTED = 'transaction_corrected';

    public const TYPE_TRANSACTION_REVIEW_REQUESTED = 'transaction_review_requested';

    public const TYPE_COMMENT_CREATED = 'comment_created';

    public const TYPE_GOAL_UPCOMING = 'goal_upcoming';

    public const TYPE_GOAL_ACHIEVED = 'goal_achieved';

    public const TYPE_PARTNER_INVITATION = 'partner_invitation';

    public const TYPE_PARTNER_INVITATION_ACCEPTED = 'partner_invitation_accepted';

    public const TYPE_PARTNER_INVITATION_DECLINED = 'partner_invitation_declined';

    public const TYPE_PARTNER_UNLINKED = 'partner_unlinked';

    /**
     * Valores aceitos no filtro da lista
     */
    public const FILTERS = [
        'all',
        'unread',
        self::TYPE_TRANSACTION_CREATED,
        self::TYPE_TRANSACTION_APPROVED,
        self::TYPE_TRANSACTION_REJECTED,
        self::TYPE_TRANSACTION_CORRECTED,
        self::TYPE_TRANSACTION_REVIEW_REQUESTED,
        self::TYPE_COMMENT_CREATED,
        self::TYPE_GOAL_UPCOMING,
        self::TYPE_GOAL_ACHIEVED,
        self::TYPE_PARTNER_INVITATION,
        self::TYPE_PARTNER_INVITATION_ACCEPTED,
        self::TYPE_PARTNER_INVITATION_DECLINED,
        self::TYPE_PARTNER_UNLINKED,
    ];

    /**
     * Cria uma notificação para um usuário (ex.: parceiro)
     * Só notifica se o destinatário existir; não exige que tenha parceiro.
     */
    public function create(
        User $user,
        string $type,
        string $title,
        string $message,
        ?array $data = null
    ): ?Notification {
        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data ?? [],
        ]);
        $this->invalidateUnreadCountCache($user->id);

        return $notification;
    }

    /**
     * Notifica o parceiro do usuário (se existir) sobre uma ação
     */
    public function notifyPartner(
        User $actor,
        string $type,
        string $title,
        string $message,
        ?array $data = null
    ): ?Notification {
        $partner = $actor->getPartner();
        if (! $partner) {
            return null;
        }

        // Quem causou o aviso: permite apagá-lo se essa pessoa excluir a conta
        return $this->create($partner, $type, $title, $message, ['actor_id' => $actor->id] + ($data ?? []));
    }

    /**
     * Apaga dos outros usuários os avisos causados por quem está excluindo a conta.
     * Precisa rodar antes de as transações e metas dessa pessoa saírem.
     *
     * @return array<int> ids de quem perdeu avisos, para limpar o contador depois da gravação
     */
    public function deleteCausedBy(User $actor, ?int $partnerId): array
    {
        $prefix = $actor->name.' ';

        $caused = Notification::where('user_id', '!=', $actor->id)
            ->where(fn ($query) => $query
                ->where('data->actor_id', $actor->id)
                // Avisos antigos não guardam o autor: vale o registro citado ou o nome que abre o texto
                ->orWhere(fn ($old) => $old
                    ->whereNull('data->actor_id')
                    ->where(fn ($match) => $match
                        ->whereIn('data->transaction_id', Transaction::where('created_by', $actor->id)->select('id'))
                        ->orWhereIn('data->goal_id', FinancialGoal::where('user_id', $actor->id)->select('id'))
                        ->orWhere(fn ($named) => $named
                            ->where('user_id', $partnerId)
                            ->whereRaw('substr(message, 1, ?) = ?', [mb_strlen($prefix), $prefix])))));

        $recipients = (clone $caused)->distinct()->pluck('user_id')->all();
        $caused->delete();

        return $recipients;
    }

    /**
     * Apaga os avisos de convites que já foram respondidos, cancelados ou perderam o destinatário.
     *
     * @param  array<int>  $invitationIds
     */
    public function deletePartnerInvitations(array $invitationIds): void
    {
        $notices = Notification::byType(self::TYPE_PARTNER_INVITATION)->whereIn('data->invitation_id', $invitationIds);
        $recipients = (clone $notices)->distinct()->pluck('user_id');
        $notices->delete();

        DB::afterCommit(fn () => $recipients->each(fn ($userId) => $this->invalidateUnreadCountCache($userId)));
    }

    /**
     * Marca uma notificação como lida
     */
    public function markAsRead(Notification $notification, User $user): bool
    {
        if ($notification->user_id !== $user->id) {
            return false;
        }
        $notification->markAsRead();
        $this->invalidateUnreadCountCache($user->id);

        return true;
    }

    /**
     * Marca todas as notificações do usuário como lidas
     */
    public function markAllAsRead(User $user): int
    {
        $count = $user->notifications()->unread()->update(['read_at' => now()]);
        $this->invalidateUnreadCountCache($user->id);

        return $count;
    }

    /**
     * Retorna a quantidade de notificações não lidas do usuário (com cache de 60s).
     */
    public function getUnreadCount(User $user): int
    {
        $key = 'notifications.unread_count.'.$user->id;

        return (int) Cache::remember($key, 60, function () use ($user) {
            return $user->notifications()->unread()->count();
        });
    }

    /**
     * Invalida o cache do contador de não lidas para um usuário.
     */
    public function invalidateUnreadCountCache(int $userId): void
    {
        Cache::forget('notifications.unread_count.'.$userId);
    }

    /**
     * Lista notificações do usuário com paginação e filtros
     *
     * @param  string|null  $filter  'all'|'unread'|type
     */
    public function getForUser(User $user, ?string $filter = null, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $query = $user->notifications()->orderBy('created_at', 'desc');

        if ($filter === 'unread') {
            $query->unread();
        } elseif ($filter && $filter !== 'all') {
            $query->byType($filter);
        }

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Retorna as últimas N notificações não lidas (para dropdown)
     */
    public function getRecentUnread(User $user, int $limit = 10): Collection
    {
        return $user->notifications()
            ->unread()
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
}
