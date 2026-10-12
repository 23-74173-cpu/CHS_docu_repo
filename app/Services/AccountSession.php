<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AccountSession
{
    private const CACHE_PREFIX = 'auth.active-session:';

    private const LOCK_PREFIX = 'auth.active-session-lock:';

    public static function establish(User $user, bool $remember): void
    {
        Cache::lock(self::lockKey($user), 5)->block(5, function () use ($user, $remember): void {
            $user->forceFill(['remember_token' => Str::random(60)])->save();

            $authenticated = $user->fresh();
            Auth::login($authenticated, $remember);
            request()->session()->regenerate();

            $sessionId = request()->session()->getId();
            $authenticated->forceFill(['active_session_id' => $sessionId])->save();
            Auth::setUser($authenticated);
            Cache::forever(self::cacheKey($user), $sessionId);
        });
    }

    public static function logout(?User $user = null): void
    {
        $user ??= Auth::user();
        $sessionId = request()->session()->getId();

        if ($user) {
            Cache::lock(self::lockKey($user), 5)->block(5, function () use ($user, $sessionId): void {
                Auth::logout();

                if ($user->active_session_id === $sessionId) {
                    $user->forceFill([
                        'active_session_id' => null,
                        'remember_token' => null,
                    ])->save();
                    Cache::forget(self::cacheKey($user));
                }
            });

            return;
        }

        Auth::logout();
    }

    public static function revoke(User $user): void
    {
        Cache::lock(self::lockKey($user), 5)->block(5, function () use ($user): void {
            $user->forceFill([
                'active_session_id' => null,
                'remember_token' => null,
            ])->save();
            Cache::forget(self::cacheKey($user));
        });
    }

    public static function activeSessionId(User $user): ?string
    {
        return Cache::remember(
            self::cacheKey($user),
            now()->addMinutes(10),
            fn () => $user->newQuery()->whereKey($user->getKey())->value('active_session_id'),
        );
    }

    public static function forget(User $user): void
    {
        Cache::forget(self::cacheKey($user));
    }

    private static function cacheKey(User $user): string
    {
        return self::CACHE_PREFIX.$user->getKey();
    }

    private static function lockKey(User $user): string
    {
        return self::LOCK_PREFIX.$user->getKey();
    }
}
