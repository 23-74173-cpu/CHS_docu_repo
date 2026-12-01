<?php

namespace App\Services;

use App\Enums\SecurityAuditAction;
use App\Exceptions\ActorVerificationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use SensitiveParameter;

final class ProtectedProfileChanges
{
    public function __construct(private ProtectedCommand $commands, private Hasher $hasher) {}

    /** @param array{name: string, email: string} $data */
    public function update(Request $request, array $data): void
    {
        $this->commands->run($request, function (ProtectedCommandScope $scope) use ($data): void {
            $this->authorize($scope);
            $changed = $scope->actor->email !== $data['email'];
            if ($changed) {
                $scope->protect(SecurityAuditAction::IdentityEmailChanged, (string) $scope->actor->id);
                $scope->actor->email_verified_at = null;
            }
            $scope->actor->update($data);
            if ($changed) {
                $scope->record(SecurityAuditAction::IdentityEmailChanged, $scope->actor, null, ['changed' => true]);
            }
        });
    }

    public function password(#[SensitiveParameter] Request $request, #[SensitiveParameter] string $newPassword): void
    {
        try {
            $this->commands->run($request, function (ProtectedCommandScope $scope) use ($newPassword): void {
                $this->authorize($scope);
                // Same actor/current-password requirement, now inside the shared
                // failed-proof limiter and row lock, not an unthrottled validator.
                $scope->protect(SecurityAuditAction::CredentialPasswordChanged, (string) $scope->actor->id, 'current_password');
                $scope->actor->password = $this->hasher->make($newPassword);
                $scope->actor->save();
                $scope->record(SecurityAuditAction::CredentialPasswordChanged, $scope->actor, null, ['changed' => true, 'credential_kind' => 'local']);
            });
        } catch (ActorVerificationException $exception) {
            if ($exception->reasonCode === 'local_proof_unavailable') {
                // Preserve the existing no-local-password self-change denial.
                throw new AuthorizationException('This account has no usable local password to change.');
            }
            throw $exception;
        }
    }

    public function photo(Request $request, bool $remove): bool
    {
        $result = $this->commands->run($request, function (ProtectedCommandScope $scope) use ($request, $remove): void {
            $this->authorize($scope);
            $photo = new ProfilePhotoChange(Storage::disk('public'), $scope->actor->photo_path);
            $protected = $photo->requiresVerification();
            if ($protected) {
                $scope->protect(SecurityAuditAction::ProfileMediaChanged, (string) $scope->actor->id);
            }
            $scope->afterRollback($photo->rollback(...));
            $scope->actor->photo_path = $remove ? null : $photo->stage($request->file('photo'));
            $scope->actor->save();
            if ($protected) {
                $event = $scope->record(SecurityAuditAction::ProfileMediaChanged, $scope->actor, null,
                    ['removed' => $remove, 'replaced' => ! $remove, 'cleanup_pending' => true], ['effect_code' => 'profile_media_cleanup']);
                $scope->afterCommit(fn (): bool => $scope->effect($scope->actor, $event, 'profile_media_cleanup', $photo->commit(...)));
            } else {
                $scope->afterCommit($photo->commit(...));
            }
        });

        return $result['effects_pending'];
    }

    private function authorize(ProtectedCommandScope $scope): void
    {
        abort_unless($scope->actor->isMember(), 403);
        Gate::forUser($scope->actor)->authorize('update', $scope->actor);
    }
}
