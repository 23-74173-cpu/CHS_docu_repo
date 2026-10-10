<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Bell dropdown actions. Notifications are scoped to the signed-in user;
 * anything else 404s so IDs can't be probed.
 */
class NotificationController extends Controller
{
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
        Cache::forget('ui.unread-count.'.$userId);
        Cache::forget('ui.unread-items.'.$userId);
    }
}
