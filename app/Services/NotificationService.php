<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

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

        return $this->create($partner, $type, $title, $message, $data);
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
    protected function invalidateUnreadCountCache(int $userId): void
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
