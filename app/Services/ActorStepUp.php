<?php

namespace App\Services;

use App\Exceptions\ActorVerificationException;
use App\Http\Middleware\CaptureActorPassword;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cache\FileStore;
use Illuminate\Cache\MemcachedStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RedisStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/** One body credential check per submission; no session freshness or reusable proof. */
final class ActorStepUp
{
    public function __construct(private Hasher $hasher, private CacheRepository $cache) {}

    public function verify(#[SensitiveParameter] Request $request, string $field = 'actor_password'): void
    {
        if (! in_array($field, ['actor_password', 'current_password'], true)) {
            throw new \LogicException('Unsupported verification field.');
        }
        $capture = $field === 'actor_password' ? $request->attributes->get(CaptureActorPassword::ATTRIBUTE) : null;
        $password = $capture instanceof \SensitiveParameterValue ? $capture->getValue() : ($request->request->all()[$field] ?? null);
        $request->attributes->remove(CaptureActorPassword::ATTRIBUTE);
        unset($capture);
        $request->request->remove($field);
        $request->query->remove($field);
        $actor = $request->user();
        if (! $actor instanceof User || ! SecurityAuditContext::isId((string) $actor->getAuthIdentifier())) {
            throw new AuthenticationException;
        }

        try {
            if (! $this->cache instanceof Repository || ! $this->cache->getStore() instanceof LockProvider
                || ! in_array($this->cache->getStore()::class, [FileStore::class, RedisStore::class, MemcachedStore::class], true) || ! is_string($request->ip())) {
                throw new ServiceUnavailableHttpException;
            }
            $actorKey = 'actor-step-up:actor:'.hash('sha256', (string) $actor->getAuthIdentifier());
            $ipKey = 'actor-step-up:ip:'.hash('sha256', $request->ip());
            $store = $this->cache->getStore();
            // Fixed IP→actor ordering serializes check+failed-hit across routes/workers.
            $store->lock($ipKey.':lock', 15)->block(2, function () use ($store, $actorKey, $ipKey, $actor, $password, $field): void {
                $store->lock($actorKey.':lock', 15)->block(2, function () use ($actorKey, $ipKey, $actor, $password, $field): void {
                    $limiter = new RateLimiter($this->cache);
                    // Counters must survive a rollback of the business transaction:
                    // database/array/null/failover stores are deliberately unsupported.
                    foreach ([$actorKey, $ipKey] as $key) {
                        $count = $limiter->increment($key, 60, 0);
                        if ((int) $limiter->attempts($key) !== $count || $limiter->availableIn($key) < 1) {
                            throw new ServiceUnavailableHttpException;
                        }
                    }
                    if ($limiter->tooManyAttempts($actorKey, 5) || $limiter->tooManyAttempts($ipKey, 30)) {
                        throw new ThrottleRequestsException('Too many verification attempts. Try again later.', null, [
                            'Retry-After' => max($limiter->availableIn($actorKey), $limiter->availableIn($ipKey), 1),
                        ]);
                    }
                    if (($reason = $this->failureReason($password, $actor->getAuthPassword())) !== null) {
                        foreach ([$actorKey, $ipKey] as $key) {
                            $count = $limiter->hit($key, 60);
                            if ($count < 1 || (int) $limiter->attempts($key) !== $count || $limiter->availableIn($key) < 1) {
                                throw new ServiceUnavailableHttpException;
                            }
                        }
                        throw ActorVerificationException::rejected($field, $reason);
                    }
                    // A success must not erase failures accumulated on other routes.
                });
            });
        } catch (ValidationException|ThrottleRequestsException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new ServiceUnavailableHttpException(null, 'Password verification is temporarily unavailable. No changes were made.');
        } finally {
            $password = null;
        }
    }

    private function failureReason(#[SensitiveParameter] mixed $password, #[SensitiveParameter] mixed $hash): ?string
    {
        if (! is_string($hash) || $hash === '') {
            return 'local_proof_unavailable';
        }
        if ($password === null || $password === '') {
            return 'proof_missing';
        }
        if (! is_string($password) || strlen($password) > 1024) {
            return 'proof_invalid';
        }
        try {
            if (! in_array($this->hasher->info($hash)['algoName'] ?? null, ['bcrypt', 'argon2i', 'argon2id'], true)) {
                return 'local_proof_unavailable';
            }

            return $this->hasher->check($password, $hash) ? null : 'proof_invalid';
        } catch (Throwable) {
            return 'local_proof_unavailable';
        }
    }
}
