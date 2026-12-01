<?php

namespace App\Services;

use App\Enums\SecurityAuditAction;
use App\Exceptions\ActorVerificationException;
use App\Models\User;
use App\Support\ProtectedAttempt;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

/** Request-local command state, never a reusable client proof or a persisted token. */
final class ProtectedCommandScope
{
    private ?SecurityAuditContext $context = null;

    private ?SecurityAuditAction $primary = null;

    private ?string $key = null;

    private bool $passed = false;

    private int $ordinal = 0;

    private ?bool $finished = null;

    private bool $finishResult = false;

    /** @var array<string, array{type: string, key: string}> */
    private array $successes = [];

    /** @var list<Closure> */
    private array $committed = [];

    /** @var list<Closure> */
    private array $rolledBack = [];

    public function __construct(
        private Request $request,
        public readonly User $actor,
        public readonly Connection $connection,
        private ActorStepUp $proof,
        private ProtectedActionEvents $events,
        private SecurityAudit $audit,
    ) {}

    public function protect(SecurityAuditAction $action, ?string $key, string $field = 'actor_password'): void
    {
        if ($this->passed) {
            throw new LogicException('A command must decide its whole protected intent before verification.');
        }
        $this->primary = $action;
        $this->key = $key;
        $this->context = $this->events->context($this->actor);
        $this->proof->verify($this->request, $field);
        $this->passed = true;
    }

    /** @param array<string, mixed>|null $before @param array<string, mixed> $after @param array<string, mixed>|null $details */
    public function record(SecurityAuditAction $action, Model $resource, ?array $before, array $after, ?array $details = null): string
    {
        if (! $this->passed || $this->context === null) {
            throw new LogicException('Protected success requires current command verification.');
        }
        $key = $action === SecurityAuditAction::WorkflowAuthorityChanged ? $resource->committee_key : $resource->getKey();

        $event = $this->audit->appendRequiredSuccess($this->connection, $this->events->success(
            $this->context, ++$this->ordinal, $action, $action->resourceTypes()[0], (string) $key,
            $before, $after, CommitteeRegistry::keys(), $details,
        ), $resource);
        $this->successes[$event] = ['type' => $action->resourceTypes()[0], 'key' => (string) $key];

        return $event;
    }

    public function afterCommit(Closure $effect): void
    {
        $this->committed[] = $effect;
    }

    public function afterRollback(Closure $cleanup): void
    {
        $this->rolledBack[] = $cleanup;
    }

    /** Actual effect outcome, then independently persisted observation; never rollback committed data. */
    public function effect(User $resource, string $causation, string $code, Closure $effect): bool
    {
        $this->assertOutsideTransaction();
        if ($this->finished !== true || ! $this->passed || $this->context === null
            || ($this->successes[$causation] ?? null) !== ['type' => 'user', 'key' => (string) $resource->getKey()]) {
            throw new LogicException('External effect requires its committed, verified owning intent.');
        }
        $completed = false;
        try {
            $completed = $effect() === true;
        } catch (Throwable) {
            // Record failure without propagating paths, backend exceptions or secrets.
        }
        try {
            if ($this->context === null) {
                throw new LogicException('Missing effect context.');
            }
            $this->audit->appendObservation($this->connection, $this->events->effect(
                $this->context, ++$this->ordinal, (string) $resource->getKey(), $causation, $code, $completed,
            ));
        } catch (Throwable) {
            return false; // Committed intent remains pending; surface a warning, not a replay instruction.
        }

        return $completed;
    }

    public function finish(bool $committed): bool
    {
        if ($this->finished !== null) {
            if ($this->finished !== $committed) {
                throw new LogicException('A command cannot commit after rollback or roll back after commit.');
            }

            return $this->finishResult;
        }
        try {
            $this->assertOutsideTransaction();
        } catch (Throwable $exception) {
            if (! $committed || $exception instanceof LogicException) {
                throw $exception;
            }
            // The owning transaction already returned successfully. Inspection
            // failure must be reported as pending effects, not a failed save.
            // Do not run cleanup, retry effects or permit candidate rollback.
            $this->finished = true;

            return $this->finishResult = false;
        }
        $this->finished = $committed;
        $complete = true;
        foreach ($committed ? $this->committed : $this->rolledBack as $effect) {
            try {
                $complete = ($effect() === true) && $complete;
            } catch (Throwable) {
                $complete = false;
            }
        }

        return $this->finishResult = $complete;
    }

    private function assertOutsideTransaction(): void
    {
        if ($this->connection->transactionLevel() !== 0 || $this->connection->getPdo()->inTransaction()) {
            throw new LogicException('External effects require a completed owning transaction.');
        }
    }

    public function observeFailure(Throwable $exception): void
    {
        if ($this->context === null || $this->primary === null) {
            return;
        }
        $reason = match (true) {
            $exception instanceof ActorVerificationException => $exception->reasonCode,
            $exception instanceof ThrottleRequestsException => 'throttled',
            $exception instanceof AuthorizationException && ! $this->passed => 'policy_denied',
            $exception instanceof ValidationException => 'validation_failed',
            default => 'result_unknown',
        };
        $this->audit->appendObservation($this->connection, $this->events->rejected(
            $this->context, $this->primary, $this->primary->resourceTypes()[0], $this->key, $reason, $this->passed,
            CommitteeRegistry::keys(),
        ));
        $this->request->attributes->set('protected.failure_observed', true);
        $attempt = $this->request->attributes->get('protected.attempt');
        if ($attempt instanceof ProtectedAttempt) {
            $attempt->failureObserved = true;
        }
    }
}
