<?php

namespace App\Services;

use App\Enums\SecurityAuditAction;
use App\Exceptions\ActorVerificationException;
use App\Models\User;
use App\Support\DatabaseCompatibility;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/** Database-only commands. Do not put storage, mail or external-session effects here. */
final class ProtectedAction
{
    public function __construct(private ActorStepUp $proof, private ProtectedActionEvents $events, private SecurityAudit $audit) {}

    public function run(#[SensitiveParameter] Request $request, Model $resource, string $ability, SecurityAuditAction $action, Closure $before, Closure $mutation, Closure $after, ?Closure $authorize = null, ?Closure $changed = null): mixed
    {
        if (! $request->user() instanceof User) {
            throw new AuthenticationException;
        }
        $connection = $resource->getConnection();
        if (! DatabaseCompatibility::isTransactionalDriver($connection->getDriverName()) || DB::connection() !== $connection || $connection->transactionLevel() !== 0) {
            throw new ServiceUnavailableHttpException(null, 'Protected changes require the owning database transaction.');
        }
        $originalResolver = $request->getUserResolver();
        $context = null;
        $passed = false;
        try {
            return $connection->transaction(function () use ($request, $resource, $connection, $ability, $action, $before, $mutation, $after, $authorize, $changed, &$context, &$passed): mixed {
                $actor = (new User)->setConnection($connection->getName())->newQuery()->lockForUpdate()->findOrFail($request->user()->getKey());
                if (! $request->hasSession() || ! is_string($actor->active_session_id) || ! hash_equals($actor->active_session_id, $request->session()->getId())) {
                    throw new AuthenticationException;
                }
                $request->setUserResolver(fn () => $actor);
                $locked = $resource->newQuery()->lockForUpdate()->findOrFail($resource->getKey());
                if ($authorize === null) {
                    Gate::forUser($actor)->authorize($ability, $locked);
                } else {
                    $authorize($actor, $locked);
                }
                if ($changed !== null && ! $changed($locked)) {
                    return null; // Authorized persisted no-op: no writes or success event.
                }
                $context = $this->events->context($actor);
                $this->proof->verify($request);
                $passed = true;
                $beforeState = $before($locked);
                $result = $mutation($actor, $locked);
                $afterState = $after($locked);
                $this->audit->appendRequiredSuccess($connection, $this->events->success(
                    $context, 1, $action, $action->resourceTypes()[0], (string) $locked->getKey(),
                    $beforeState, $afterState, CommitteeRegistry::keys(),
                ), $locked);

                return $result;
            }, 1);
        } catch (Throwable $exception) {
            if ($context !== null) {
                $reason = match (true) {
                    $exception instanceof ActorVerificationException => $exception->reasonCode,
                    $exception instanceof ThrottleRequestsException => 'throttled',
                    $exception instanceof ValidationException => 'validation_failed',
                    default => 'result_unknown',
                };
                try {
                    // transaction() has already rolled back. Never put observations
                    // inside the doomed owning transaction or claim a failed commit.
                    $this->audit->appendObservation($connection, $this->events->rejected(
                        $context, $action, $action->resourceTypes()[0], (string) $resource->getKey(), $reason, $passed,
                    ));
                    $attempt = $request->attributes->get('protected.attempt');
                    if ($attempt instanceof ProtectedAttempt) {
                        $attempt->failureObserved = true;
                    }
                } catch (Throwable) {
                    throw new ServiceUnavailableHttpException(null, 'Security auditing is unavailable. Reload before retrying this action.');
                }
            }
            if ($exception instanceof ValidationException || $exception instanceof AuthorizationException || $exception instanceof HttpExceptionInterface || $exception instanceof AuthenticationException) {
                throw $exception;
            }
            throw new ServiceUnavailableHttpException(null, 'The protected change could not be confirmed. Reload before retrying.');
        } finally {
            $request->setUserResolver($originalResolver);
            $request->request->remove('actor_password');
            $request->query->remove('actor_password');
        }
    }
}
