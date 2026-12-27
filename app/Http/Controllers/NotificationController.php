<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use App\Support\QueryFilters;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class NotificationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Lista notificações do usuário com paginação e filtros.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $filter = QueryFilters::oneOf($request, 'filter', NotificationService::FILTERS) ?? 'all';
        $perPage = (int) (QueryFilters::oneOf($request, 'per_page', ['10', '15', '25', '50']) ?? 15);
        $page = QueryFilters::positiveInt($request, 'page') ?? 1;

        $notifications = $this->notificationService->getForUser($user, $filter, $perPage, $page);

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $this->notificationService->getUnreadCount($user),
            'filter' => $filter,
        ]);
    }

    /**
     * Exibe uma notificação e marca como lida.
     */
    public function show(Notification $notification)
    {
        $this->authorize('view', $notification);
        $user = Auth::user();

        $this->notificationService->markAsRead($notification, $user);

        $notification->refresh();

        return Inertia::render('Notifications/Show', [
            'notification' => [
                'id' => $notification->id,
                'type' => $notification->type,
                'title' => $notification->title,
                'message' => $notification->message,
                'data' => $notification->data,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Marca uma notificação como lida (via PATCH para uso em dropdown/lista).
     */
    public function markAsRead(Notification $notification)
    {
        $this->authorize('update', $notification);
        $user = Auth::user();

        $this->notificationService->markAsRead($notification, $user);

        return response()->json([
            'success' => true,
            'unread_count' => $this->notificationService->getUnreadCount($user),
        ]);
    }

    /**
     * Marca todas as notificações do usuário como lidas.
     */
    public function markAllAsRead(Request $request)
    {
        $user = Auth::user();
        $count = $this->notificationService->markAllAsRead($user);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'marked_count' => $count,
                'unread_count' => 0,
            ]);
        }

        return redirect()->route('notifications.index')
            ->with('success', "{$count} notificação(ões) marcada(s) como lida(s).");
    }

    /**
     * Retorna apenas o contador de não lidas (para badge na navbar).
     */
    public function unreadCount()
    {
        $user = Auth::user();

        return response()->json([
            'count' => $this->notificationService->getUnreadCount($user),
        ]);
    }

    /**
     * Retorna últimas notificações não lidas (para dropdown).
     */
    public function recent(Request $request)
    {
        $user = Auth::user();
        $limit = min(QueryFilters::positiveInt($request, 'limit') ?? 10, 20);
        $notifications = $this->notificationService->getRecentUnread($user, $limit);

        return response()->json([
            'notifications' => $notifications->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'message' => $n->message,
                'data' => $n->data,
                'created_at' => $n->created_at->toIso8601String(),
            ]),
            'unread_count' => $this->notificationService->getUnreadCount($user),
        ]);
    }
}
