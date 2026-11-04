<?php

namespace App\Services;

use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Computes the portal indicators once per request and caches them for a short
 * window.
 *
 * Every portal page previously ran the topbar share-alert query, the bell
 * queries, and the sidebar pending-request count on each render. This service
 * resolves the user's committee membership once, computes the three indicators
 * from that single scope, and memoizes the bundle per request.
 *
 * Caching is deliberately disabled in the testing environment so feature tests
 * observe live state; production uses the configured store with a short TTL
 * (the accepted "short TTL" freshness model). The cache key embeds the user's
 * role and committee fingerprint, so a role or committee change can never serve
 * another scope's data.
 */
final class PortalIndicators
{
    public const CACHE_TTL_SECONDS = 45;

    /** @var array<int, array<string, mixed>> */
    private array $memo = [];

    public function forgetNotifications(int $userId): void
    {
        unset($this->memo[$userId]);
        Cache::forget('ui.unread-count.'.$userId);
        Cache::forget('ui.unread-items.'.$userId);
    }

    /**
     * @return array{
     *     shareAlerts: Collection<int, DocumentShare>,
     *     bellNotifications: Collection<int, mixed>,
     *     bellUnreadCount: int,
     *     pendingRequests: int
     * }
     */
    public function for(?User $user): array
    {
        if (! $user instanceof User) {
            return self::empty();
        }

        if (isset($this->memo[$user->id])) {
            return $this->memo[$user->id];
        }

        // Resolve membership once so every indicator shares one lookup and one
        // scope fingerprint.
        $keys = $user->committeeKeys();
        [$bellNotifications, $bellUnreadCount] = $this->bell($user);

        return $this->memo[$user->id] = [
            'shareAlerts' => $this->shareAlerts($user, $keys),
            'bellNotifications' => $bellNotifications,
            'bellUnreadCount' => $bellUnreadCount,
            'pendingRequests' => $this->pendingRequests($user, $keys),
        ];
    }

    /**
     * Latest documents shared with the member's committee. Scoped to visible
     * shares only; admins and unassigned members get none.
     *
     * @param  array<int, string>  $keys
     * @return Collection<int, DocumentShare>
     */
    private function shareAlerts(User $user, array $keys): Collection
    {
        if (! $user->isMember() || $keys === []) {
            return collect();
        }

        $cacheKey = $this->key('share-alerts', $user, $keys);
        $compute = fn (): array => DocumentShare::query()
            ->whereIn('committee_key', $keys)
            ->orderByDesc('created_at')
            ->limit(5)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (! $this->cacheEnabled()) {
            $ids = $compute();
        } else {
            try {
                $ids = Cache::remember($cacheKey, $this->ttl(), $compute);
            } catch (\Throwable $exception) {
                report($exception);

                return $this->loadShareAlerts($compute());
            }

            if (! $this->validShareAlertIds($ids)) {
                Cache::forget($cacheKey);
                $ids = $compute();
                Cache::put($cacheKey, $ids, $this->ttl());
            }
        }

        return $this->loadShareAlerts($ids);
    }

    private function validShareAlertIds(mixed $value): bool
    {
        return is_array($value)
            && array_is_list($value)
            && count($value) <= 5
            && collect($value)->every(static fn (mixed $id): bool => is_int($id) && $id > 0);
    }

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, DocumentShare>
     */
    private function loadShareAlerts(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        $shares = DocumentShare::with('document')->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(static fn (int $id): ?DocumentShare => $shares->get($id))
            ->filter(static fn (?DocumentShare $share): bool => $share instanceof DocumentShare)
            ->values();
    }

    /**
     * Pending incoming requests for the user's committee (all pending rows for
     * admins).
     *
     * @param  array<int, string>  $keys
     */
    private function pendingRequests(User $user, array $keys): int
    {
        if ($user->isAdmin()) {
            $compute = fn (): int => DocumentRequest::pending()->count();
        } elseif ($user->isMember() && $keys !== []) {
            $compute = fn (): int => DocumentRequest::pending()
                ->whereIn('to_committee_key', $keys)
                ->count();
        } else {
            return 0;
        }

        return (int) $this->cached('pending-count', $user, $keys, $compute);
    }

    /**
     * Unread bell data for the topbar.
     *
     * A stale cache entry can unserialize into __PHP_Incomplete_Class (class
     * missing when the payload was written) and 500 every portal page at
     * $bellItems->count(). Validate the cached value, forget the poisoned key
     * so the next request rebuilds it, and fall back to an empty bell rather
     * than failing the whole page.
     *
     * @return array{0: Collection<int, mixed>, 1: int}
     */
    private function bell(User $user): array
    {
        try {
            if (! $this->cacheEnabled()) {
                return [
                    $user->unreadNotifications()->limit(5)->get(),
                    (int) $user->unreadNotifications()->count(),
                ];
            }

            $unreadCount = (int) Cache::remember(
                'ui.unread-count.'.$user->id,
                $this->ttl(),
                fn (): int => (int) $user->unreadNotifications()->count(),
            );
            $bellNotifications = Cache::remember(
                'ui.unread-items.'.$user->id,
                $this->ttl(),
                fn () => $user->unreadNotifications()->limit(5)->get(),
            );
        } catch (\Throwable $e) {
            report($e);

            return [collect(), 0];
        }

        if ($bellNotifications instanceof \__PHP_Incomplete_Class) {
            Cache::forget('ui.unread-items.'.$user->id);

            return [collect(), 0];
        }

        return [$bellNotifications, $unreadCount];
    }

    /**
     * @param  array<int, string>  $keys
     * @param  callable(): mixed  $compute
     */
    private function cached(string $name, User $user, array $keys, callable $compute): mixed
    {
        if (! $this->cacheEnabled()) {
            return $compute();
        }

        return Cache::remember($this->key($name, $user, $keys), $this->ttl(), $compute);
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function key(string $name, User $user, array $keys): string
    {
        // Role + committee fingerprint: a scope change must never reuse another
        // scope's cached counts.
        $scope = $user->role.'|'.implode(',', $keys);

        return 'ui.'.$name.'.'.$user->id.'.'.substr(sha1($scope), 0, 12);
    }

    private function cacheEnabled(): bool
    {
        return ! app()->environment('testing');
    }

    private function ttl(): DateTimeInterface
    {
        return now()->addSeconds(self::CACHE_TTL_SECONDS);
    }

    /**
     * @return array{
     *     shareAlerts: Collection<int, mixed>,
     *     bellNotifications: Collection<int, mixed>,
     *     bellUnreadCount: int,
     *     pendingRequests: int
     * }
     */
    private static function empty(): array
    {
        return [
            'shareAlerts' => collect(),
            'bellNotifications' => collect(),
            'bellUnreadCount' => 0,
            'pendingRequests' => 0,
        ];
    }
}
