<?php

namespace App\Services;

use App\Models\User;
use App\Support\DatabaseCompatibility;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/** Owns DB commit separately from afterCommit effects; no automatic command retries. */
final class ProtectedCommand
{
    public function __construct(private ActorStepUp $proof, private ProtectedActionEvents $events, private SecurityAudit $audit) {}

    /** @return array{value: mixed, effects_pending: bool} */
    public function run(#[SensitiveParameter] Request $request, Closure $command): array
    {
        if (! $request->user() instanceof User) {
            throw new AuthenticationException;
        }
        $connection = DB::connection();
        if (! DatabaseCompatibility::isTransactionalDriver($connection->getDriverName()) || $connection->transactionLevel() !== 0 || $request->user()->getConnection() !== $connection) {
            throw new ServiceUnavailableHttpException(null, 'Protected changes require the owning database transaction.');
        }
        $original = $request->getUserResolver();
        $scope = null;
        $commandFailure = null;
        try {
            $value = $connection->transaction(function () use ($request, $connection, $command, &$scope, &$commandFailure): mixed {
                $actor = (new User)->setConnection($connection->getName())->newQuery()->lockForUpdate()->findOrFail($request->user()->getKey());
                if (! $request->hasSession() || ! is_string($actor->active_session_id) || ! hash_equals($actor->active_session_id, $request->session()->getId())) {
                    throw new AuthenticationException;
                }
                $request->setUserResolver(fn () => $actor);
                $scope = new ProtectedCommandScope($request, $actor, $connection, $this->proof, $this->events, $this->audit);
                try {
                    return $command($scope);
                } catch (Throwable $exception) {
                    $commandFailure = $exception;
                    throw $exception;
                }
            }, 1);
        } catch (Throwable $exception) {
            $cleaned = true;
            if ($scope !== null) {
                // If commit/rollback itself failed, the result is ambiguous. Preserve
                // both binaries; only a known callback failure + completed rollback
                // permits removing this submission's staged candidate.
                try {
                    if ($commandFailure === $exception && $connection->transactionLevel() === 0 && ! $connection->getPdo()->inTransaction()) {
                        $cleaned = $scope->finish(false);
                    }
                    $scope->observeFailure($exception);
                } catch (Throwable) {
                    throw new ServiceUnavailableHttpException(null, 'Security auditing or staged cleanup needs attention. Reload before retrying.');
                }
            }
            if (! $cleaned) {
                throw new ServiceUnavailableHttpException(null, 'The database change rolled back; staged upload cleanup needs attention.');
            }
            if ($exception instanceof AuthorizationException || $exception instanceof AuthenticationException || $exception instanceof ValidationException || $exception instanceof HttpExceptionInterface) {
                throw $exception;
            }
            throw new ServiceUnavailableHttpException(null, 'The protected change could not be confirmed. Reload before retrying.');
        } finally {
            $request->setUserResolver($original);
            $request->request->remove('actor_password');
            $request->query->remove('actor_password');
        }

        // Deliberately outside transaction catch: effect/audit failure must never
        // delete the committed replacement or claim the database save rolled back.
        return ['value' => $value, 'effects_pending' => $scope !== null && ! $scope->finish(true)];
    }
}
