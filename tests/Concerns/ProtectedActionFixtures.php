<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Cache\FileStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTruncation;

/**
 * Feature fixtures for routes that record security audits (ProtectedCommand, SecurityAudit,
 * AuditProtectedDenials). Same pattern as PasswordPolicyTest (QA-8.9-01, 02 and 06):
 * - the audit writer must own a top-level transaction, so RefreshDatabase's per-test
 *   transaction cannot be used; truncation reaches only the connection TestCase pins to the
 *   disposable schema;
 * - audit rows need the synthetic QA origin;
 * - ActorStepUp needs a durable, lock-capable cache: a private per-test FileStore under the
 *   runner's temporary storage, removed even when the test fails.
 */
trait ProtectedActionFixtures
{
    use DatabaseTruncation;

    protected function setUpProtectedActionFixtures(): void
    {
        config(['security-audit.origin_uuid' => '019a52bc-0000-7000-8000-000000000001']);
        $directory = $this->app->storagePath('framework/testing/protected-action-'.bin2hex(random_bytes(8)));
        (new Filesystem)->makeDirectory($directory, 0700, true);
        $this->app->instance('cache.store', new Repository(new FileStore(new Filesystem, $directory)));
        $this->beforeApplicationDestroyed(fn () => (new Filesystem)->deleteDirectory($directory));
    }

    private ?int $boundSessionUserId = null;

    /** Bind the account's single active session to the session cookie the requests carry (QA-8.9-03). */
    protected function signInBound(User $user): static
    {
        if ($this->boundSessionUserId !== null) {
            unset($this->defaultCookies[config('session.cookie')]);
            $this->flushSession();
            $this->boundSessionUserId = null;
        }
        $this->startSession();
        $sessionId = $this->app['session']->getId();
        $user->forceFill(['active_session_id' => $sessionId])->save();
        $this->withCookie(config('session.cookie'), $sessionId)->actingAs($user);
        $this->boundSessionUserId = (int) $user->getKey();

        return $this;
    }

    /**
     * Acting as anyone else drops the bound session cookie and its data, so later requests
     * get their own session exactly as with plain actingAs() (no state leaks across actors).
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($this->boundSessionUserId !== null && $this->boundSessionUserId !== (int) $user->getAuthIdentifier()) {
            unset($this->defaultCookies[config('session.cookie')]);
            $this->flushSession();
            $this->boundSessionUserId = null;
        }

        return parent::actingAs($user, $guard);
    }

    protected function tearDownProtectedActionFixtures(): void
    {
        $this->truncateTablesForAllConnections();
    }
}
