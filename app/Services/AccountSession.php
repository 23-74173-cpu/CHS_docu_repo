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
            self::markRevoked($user);
            self::forget($user);
        });
    }

    public static function activeSessionId(User $user): ?string
    {
        // A stale cache hit must not keep a revoked session alive. The database
        // marker is authoritative, including while post-commit cache cleanup fails.
        $state = $user->newQuery()->whereKey($user->getKey())->first(['active_session_id']);

        return $state === null ? 'revoked:missing' : $state->active_session_id;
    }

    /** @return array{active_session_id: string, remember_token: null} */
    public static function revocationState(): array
    {
        // Null deliberately means legacy/untracked in EnsureActiveSession. A
        // revocation must therefore be a value no normal session ID can equal.
        return ['active_session_id' => 'revoked:'.Str::uuid(), 'remember_token' => null];
    }

    /** Database-only; caller owns the locked user row and transaction. */
    public static function markRevoked(User $user): void
    {
        $user->forceFill(self::revocationState())->save();
    }

    public static function forget(User $user): void
    {
        if (! Cache::forget(self::cacheKey($user)) && Cache::has(self::cacheKey($user))) {
            throw new \RuntimeException('Session cache cleanup failed.');
        }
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
