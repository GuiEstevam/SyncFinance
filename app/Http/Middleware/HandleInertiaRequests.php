<?php

namespace App\Http\Middleware;

use App\Http\Resources\UserResource;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $unreadNotificationsCount = $user
            ? app(NotificationService::class)->getUnreadCount($user)
            : 0;

        return [
            ...parent::share($request),
            'auth' => [
                // resolve() evita o embrulho `data`; o closure reflete o que o controller alterar no usuário.
                'user' => fn () => $user ? (new UserResource($user))->resolve($request) : null,
            ],
            'unreadNotificationsCount' => $unreadNotificationsCount,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'open_transaction_id' => fn () => $request->session()->get('open_transaction_id'),
                'newGoal' => fn () => $request->session()->get('newGoal'),
                'updatedGoal' => fn () => $request->session()->get('updatedGoal'),
                'comment_sync' => fn () => $request->session()->get('comment_sync'),
            ],
        ];
    }
}
