<?php

namespace App\Http\Controllers;

use App\Services\PortalIndicators;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Persistent history and bell actions. Notifications are scoped to the signed-in user;
 * anything else 404s so IDs can't be probed.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['state' => ['nullable', 'in:all,unread,read'], 'page' => ['nullable', 'integer', 'min:1']]);
        $state = $filters['state'] ?? 'all';
        $query = $request->user()->notifications();
        if ($state === 'unread') {
            $query->whereNull('read_at');
        } elseif ($state === 'read') {
            $query->whereNotNull('read_at');
        }

        return view('notifications.index', [
            'notifications' => $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString(),
            'state' => $state,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();
        self::forgetCache($request->user()->id);

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();
        self::forgetCache($request->user()->id);

        return back();
    }

    private static function forgetCache(int $userId): void
    {
        app(PortalIndicators::class)->forgetNotifications($userId);
    }
}
