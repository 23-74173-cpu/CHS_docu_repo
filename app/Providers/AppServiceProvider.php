<?php

namespace App\Providers;

use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Bell alerts: latest documents shared with the member's committee.
        // Scoped to visible shares only; admins and unassigned members get none.
        View::composer('components.topbar', function ($view) {
            $alerts = collect();
            $user = Auth::user();
            if ($user && $user->isMember() && $user->committeeKeys() !== []) {
                $alerts = DocumentShare::with('document')
                    ->whereIn('committee_key', $user->committeeKeys())
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->get();
            }
            $view->with('shareAlerts', $alerts);

            // Bell dropdown: unread database notifications for any role.
            [$bellNotifications, $unreadCount] = $user ? self::bellData($user) : [collect(), 0];
            $view->with('bellNotifications', $bellNotifications)->with('bellUnreadCount', $unreadCount);
        });

        // Sidebar badge: pending incoming requests for the user's
        // committee (all pending rows for admins).
        View::composer(['layouts.member', 'layouts.admin'], function ($view) {
            $count = 0;
            $user = Auth::user();
            if ($user && $user->isAdmin()) {
                $count = DocumentRequest::pending()->count();
            } elseif ($user && $user->isMember() && $user->committeeKeys() !== []) {
                $count = DocumentRequest::pending()
                    ->whereIn('to_committee_key', $user->committeeKeys())
                    ->count();
            }
            $view->with('pendingRequests', $count);
        });

        // Safety net: public email domains must never gate production sign-in.
        // The default stays school-only; this only fires if someone adds a
        // public domain via GOOGLE_ALLOWED_DOMAINS in production.
        if (app()->environment('production')) {
            $public = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com'];
            $leaked = array_intersect(
                array_map('strtolower', config('auth-google.allowed_domains', [])),
                $public
            );
            if ($leaked !== []) {
                Log::warning('Google sign-in allows public email domains in production: '.implode(', ', $leaked));
            }
        }
    }

    /**
     * Unread bell data for the topbar composer.
     *
     * A stale file-cache entry can unserialize into __PHP_Incomplete_Class
     * (class missing when the payload was written) and 500 every portal
     * page at $bellItems->count(). Validate the cached value, forget the
     * poisoned key so the next request rebuilds it, and fall back to an
     * empty bell rather than failing the whole page.
     *
     * @return array{0: Collection, 1: int}
     */
    private static function bellData(User $user): array
    {
        $bellNotifications = collect();
        $unreadCount = 0;

        try {
            if (app()->environment('testing')) {
                $unreadCount = (int) $user->unreadNotifications()->count();
                $bellNotifications = $user->unreadNotifications()->limit(5)->get();
            } else {
                $unreadCount = (int) Cache::remember('ui.unread-count.'.$user->id, now()->addSeconds(5), fn () => $user->unreadNotifications()->count());
                $bellNotifications = Cache::remember('ui.unread-items.'.$user->id, now()->addSeconds(5), fn () => $user->unreadNotifications()->limit(5)->get());
            }
        } catch (\Throwable $e) {
            report($e);
        }

        if ($bellNotifications instanceof \__PHP_Incomplete_Class) {
            Cache::forget('ui.unread-items.'.$user->id);
            $bellNotifications = collect();
            $unreadCount = 0;
        }

        return [$bellNotifications, $unreadCount];
    }
}
