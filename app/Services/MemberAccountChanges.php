<?php

namespace App\Services;

use App\Enums\SecurityAuditAction;
use App\Exceptions\ActorVerificationException;
use App\Models\User;
use App\Support\DatabaseCompatibility;
use App\Support\MemberAssignmentDelta;
use App\Support\ProtectedAttempt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/** Owns the complete database portion of a member editor submission. */
final class MemberAccountChanges
{
    public function __construct(private ActorStepUp $proof, private ProtectedActionEvents $events, private SecurityAudit $audit, private Hasher $hasher) {}

    /** @param array<string, mixed> $data @param list<array{committee_key: string, position: string, active: bool}> $assignments */
    public function update(#[SensitiveParameter] Request $request, User $target, #[SensitiveParameter] array $data, array $assignments): bool
    {
        if (! $request->user() instanceof User) {
            throw new AuthenticationException;
        }
        $connection = $target->getConnection();
        if (! DatabaseCompatibility::isTransactionalDriver($connection->getDriverName()) || DB::connection() !== $connection || $connection->transactionLevel() !== 0) {
            throw new ServiceUnavailableHttpException(null, 'Protected changes require the owning database transaction.');
        }
        $originalResolver = $request->getUserResolver();
        $context = null;
        $primary = null;
        $passed = false;
        $photo = null;
        $photoProtected = false;
        $photoEvent = null;
        $passwordEvent = null;
        $passwordChanged = is_string($data['password'] ?? null) && $data['password'] !== '';
        $ordinal = 0;
        $commandFailure = null;
        try {
            $connection->transaction(function () use ($connection, $request, $target, $data, $assignments, $passwordChanged, &$context, &$primary, &$passed, &$photo, &$photoProtected, &$photoEvent, &$passwordEvent, &$ordinal, &$commandFailure): void {
                try {
                    $actor = (new User)->setConnection($connection->getName())->newQuery()->lockForUpdate()->findOrFail($request->user()->getKey());
                    if (! $request->hasSession() || ! is_string($actor->active_session_id) || ! hash_equals($actor->active_session_id, $request->session()->getId())) {
                        throw new AuthenticationException;
                    }
                    $request->setUserResolver(fn () => $actor);
                    $member = $target->newQuery()->lockForUpdate()->findOrFail($target->getKey());
                    Gate::forUser($actor)->authorize('manageMembers', User::class);
                    abort_if($member->isAdmin(), 403);
                    $rows = $member->committeeAssignments()->lockForUpdate()->get()->map(fn ($row): array => [
                        'committee_key' => $row->committee_key, 'position' => (string) $row->position, 'active' => $row->active,
                        'expires_at' => $row->expires_at === null ? null : \DateTimeImmutable::createFromInterface($row->expires_at)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z'),
                    ])->all();
                    $delta = MemberAssignmentDelta::compare($rows, $member->committee_key, $member->position, $assignments, CommitteeRegistry::keys());
                    $emailChanged = $data['email'] !== $member->email;
                    if ($request->hasFile('photo') || $request->boolean('remove_photo')) {
                        $photo = new ProfilePhotoChange(Storage::disk('public'), $member->photo_path);
                        $photoProtected = $photo->requiresVerification();
                    }
                    if ($delta['changed'] || $emailChanged || $passwordChanged || $photoProtected) {
                        $primary = $delta['changed'] ? SecurityAuditAction::MembershipChanged : ($emailChanged ? SecurityAuditAction::IdentityEmailChanged : ($passwordChanged ? SecurityAuditAction::CredentialPasswordChanged : SecurityAuditAction::ProfileMediaChanged));
                        $context = $this->events->context($actor);
                        $this->proof->verify($request);
                        $passed = true;
                    }
                    $member->name = $data['name'];
                    $member->email = $data['email'];
                    if ($emailChanged) {
                        // The existing verification timestamp belongs to the old address.
                        $member->email_verified_at = null;
                    }
                    $member->committee_key = $assignments[0]['committee_key'] ?? null;
                    $member->position = $assignments[0]['position'] ?? null;
                    if ($passwordChanged) {
                        $member->password = $this->hasher->make($data['password']);
                        AccountSession::markRevoked($member);
                    }
                    if ($photo !== null) {
                        $member->photo_path = $request->hasFile('photo') ? $photo->stage($request->file('photo')) : null;
                    }
                    $member->save();
                    if ($delta['changed']) {
                        $member->committeeAssignments()->update(['active' => false]);
                        foreach ($assignments as $assignment) {
                            $member->committeeAssignments()->updateOrCreate(
                                ['committee_key' => $assignment['committee_key'], 'position' => $assignment['position']],
                                ['position' => $assignment['position'], 'active' => true, 'expires_at' => null],
                            );
                        }
                    }
                    if ($delta['changed']) {
                        $this->audit->appendRequiredSuccess($connection, $this->events->success($context, ++$ordinal, SecurityAuditAction::MembershipChanged, 'user', (string) $member->id, $delta['before'], $delta['after'], CommitteeRegistry::keys()), $member);
                    }
                    if ($emailChanged) {
                        $this->audit->appendRequiredSuccess($connection, $this->events->success($context, ++$ordinal, SecurityAuditAction::IdentityEmailChanged, 'user', (string) $member->id, null, ['changed' => true], []), $member);
                    }
                    if ($passwordChanged) {
                        $passwordEvent = $this->audit->appendRequiredSuccess($connection, $this->events->success($context, ++$ordinal, SecurityAuditAction::CredentialPasswordChanged, 'user', (string) $member->id, null, ['changed' => true, 'credential_kind' => 'local'], []), $member);
                    }
                    if ($photoProtected) {
                        $photoEvent = $this->audit->appendRequiredSuccess($connection, $this->events->success(
                            $context, ++$ordinal, SecurityAuditAction::ProfileMediaChanged, 'user', (string) $member->id, null,
                            ['removed' => ! $request->hasFile('photo'), 'replaced' => $request->hasFile('photo'), 'cleanup_pending' => true],
                            [], ['effect_code' => 'profile_media_cleanup'],
                        ), $member);
                    }
                } catch (Throwable $exception) {
                    $commandFailure = $exception;
                    throw $exception;
                }
            }, 1);
        } catch (Throwable $exception) {
            $cleaned = true;
            if ($photo !== null && $commandFailure === $exception) {
                try {
                    if ($connection->transactionLevel() === 0 && ! $connection->getPdo()->inTransaction()) {
                        $cleaned = $photo->rollback();
                    }
                } catch (Throwable) {
                    $cleaned = false;
                }
            }
            if ($context !== null && $primary !== null) {
                try {
                    $this->audit->appendObservation($connection, $this->events->rejected(
                        $context, $primary, 'user', (string) $target->getKey(),
                        $exception instanceof ActorVerificationException ? $exception->reasonCode : ($exception instanceof ThrottleRequestsException ? 'throttled' : 'result_unknown'), $passed,
                    ));
                    $attempt = $request->attributes->get('protected.attempt');
                    if ($attempt instanceof ProtectedAttempt) {
                        $attempt->failureObserved = true;
                    }
                } catch (Throwable) {
                    throw new ServiceUnavailableHttpException(null, 'Security auditing is unavailable. Reload before retrying this action.');
                }
            }
            if (! $cleaned) {
                throw new ServiceUnavailableHttpException(null, 'The database change rolled back; staged profile upload cleanup needs attention.');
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
        // The DB transaction has returned successfully. No exception below may
        // trigger candidate rollback or suggest that committed member data was undone.
        $effectsPending = false;
        if ($passwordChanged) {
            $revoked = false;
            try {
                AccountSession::forget($target);
                $revoked = true;
            } catch (Throwable) {
                // The database revocation marker is authoritative even if cache cleanup fails.
            }
            if ($context !== null && $passwordEvent !== null) {
                try {
                    $this->audit->appendObservation($connection, $this->events->effect(
                        $context, ++$ordinal, (string) $target->id, $passwordEvent, 'session_revocation', $revoked,
                    ));
                } catch (Throwable) {
                    $effectsPending = true;
                }
            }
            $effectsPending = $effectsPending || ! $revoked;
        }

        if ($photo === null) {
            return $effectsPending;
        }
        $completed = $photo->commit();
        if ($photoProtected && $photoEvent !== null && $context !== null) {
            try {
                $this->audit->appendObservation($connection, $this->events->effect(
                    $context, ++$ordinal, (string) $target->id, $photoEvent, 'profile_media_cleanup', $completed,
                ));
            } catch (Throwable) {
                return true;
            }
        }

        return $effectsPending || ! $completed;
    }
}
