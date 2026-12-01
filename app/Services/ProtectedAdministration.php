<?php

namespace App\Services;

use App\Enums\SecurityAuditAction;
use App\Models\Folder;
use App\Models\FolderActivity;
use App\Models\FolderGrant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final class ProtectedAdministration
{
    public function __construct(private ProtectedCommand $commands) {}

    /** True means DB committed but an independently audited external effect needs attention. */
    public function deleteMember(Request $request, User $target): bool
    {
        $result = $this->commands->run($request, function (ProtectedCommandScope $scope) use ($target): void {
            Gate::forUser($scope->actor)->authorize('manageMembers', User::class);
            if ($target->getConnection() !== $scope->connection) {
                throw new \LogicException('Account target must use the owning connection.');
            }
            $member = $target->newQuery()->lockForUpdate()->findOrFail($target->id);
            abort_unless($member->isMember(), 403);
            $scope->protect(SecurityAuditAction::AccountDeleted, (string) $member->id);
            $photo = new ProfilePhotoChange(Storage::disk('public'), $member->photo_path);
            $hasPhoto = $photo->requiresVerification();
            AccountSession::markRevoked($member);
            $folders = Folder::query()->where('owner_id', $member->id)->where('scope', Folder::SCOPE_PERSONAL)->orderByDesc('depth')->lockForUpdate()->get();
            $details = [
                'assignment_count' => $member->committeeAssignments()->count(), 'folder_count' => $folders->count(),
                'placement_count' => $member->folderPlacements()->count(),
                'grant_count' => FolderGrant::query()->whereIn('folder_id', $folders->modelKeys())->count(),
            ];
            if ($folders->isNotEmpty()) {
                $member->folderPlacements()->delete();
                FolderActivity::query()->whereIn('folder_id', $folders->modelKeys())->delete();
                FolderGrant::query()->whereIn('folder_id', $folders->modelKeys())->delete();
                foreach ($folders as $folder) {
                    $folder->delete();
                }
            }
            $member->delete();
            $event = $scope->record(SecurityAuditAction::AccountDeleted, $member, ['role' => 'member'], ['role' => 'member', 'deleted' => true], $details);
            $scope->afterCommit(fn (): bool => $scope->effect($member, $event, 'session_revocation', function () use ($member): bool {
                AccountSession::forget($member);

                return true;
            }));
            if ($hasPhoto) {
                $photoEvent = $scope->record(SecurityAuditAction::ProfileMediaChanged, $member, null,
                    ['removed' => true, 'replaced' => false, 'cleanup_pending' => true], ['effect_code' => 'account_media_cleanup']);
                $scope->afterCommit(fn (): bool => $scope->effect($member, $photoEvent, 'account_media_cleanup', $photo->commit(...)));
            }
        });

        return $result['effects_pending'];
    }

    public function scope(Request $request, User $target, ?string $role, ?string $position): bool
    {
        $result = $this->commands->run($request, function (ProtectedCommandScope $scope) use ($target, $role, $position): void {
            Gate::forUser($scope->actor)->authorize('manageMembers', User::class);
            if ($target->getConnection() !== $scope->connection) {
                throw new \LogicException('Scope target must use the owning connection.');
            }
            // Serialize scope changes, uniqueness and the last-Adviser guard together.
            $admins = User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->lockForUpdate()->get();
            $administrator = $admins->firstWhere('id', $target->id);
            abort_unless($administrator !== null, 404);
            if (! in_array($role, [null, User::ADMIN_ROLE_ADVISER, User::ADMIN_ROLE_EXECUTIVE], true)
                || ! in_array($position, [null, User::ADMIN_POSITION_PRESIDENT, User::ADMIN_POSITION_VP_INTERNAL, User::ADMIN_POSITION_VP_EXTERNAL], true)) {
                throw ValidationException::withMessages(['admin_role' => 'Choose an existing administrative scope.']);
            }
            if (($role === User::ADMIN_ROLE_EXECUTIVE) !== ($position !== null)) {
                throw ValidationException::withMessages(['admin_role' => 'Executive accounts require exactly one executive position.']);
            }
            $others = $admins->where('id', '!=', $administrator->id);
            if ($role === User::ADMIN_ROLE_ADVISER && $others->contains('admin_role', User::ADMIN_ROLE_ADVISER)) {
                throw ValidationException::withMessages(['admin_role' => 'Only one Adviser Super Admin may be active.']);
            }
            if ($role === User::ADMIN_ROLE_EXECUTIVE && $others->where('admin_role', $role)->contains('admin_position', $position)) {
                throw ValidationException::withMessages(['admin_position' => 'That executive position is already assigned.']);
            }
            if ($administrator->isSuperAdmin() && $role !== User::ADMIN_ROLE_ADVISER && $admins->where('admin_role', User::ADMIN_ROLE_ADVISER)->count() <= 1) {
                throw ValidationException::withMessages(['admin_role' => 'The last Adviser Super Admin cannot be demoted.']);
            }
            $before = ['admin_role' => $administrator->admin_role, 'admin_position' => $administrator->admin_position];
            $after = ['admin_role' => $role, 'admin_position' => $position];
            $changed = $before !== $after;
            if ($changed) {
                $scope->protect(SecurityAuditAction::AdministratorScopeChanged, (string) $administrator->id);
            }
            $administrator->forceFill($after);
            // Preserve no-op session revocation, but not a reusable proof requirement.
            AccountSession::markRevoked($administrator);
            $event = $changed ? $scope->record(SecurityAuditAction::AdministratorScopeChanged, $administrator, $before, $after) : null;
            $cleanup = function () use ($administrator): bool {
                AccountSession::forget($administrator);

                return true;
            };
            $scope->afterCommit($event === null ? $cleanup : fn (): bool => $scope->effect($administrator, $event, 'session_revocation', $cleanup));
        });

        return $result['effects_pending'];
    }

    public function resetPassword(#[SensitiveParameter] Request $request, User $target, #[SensitiveParameter] string $password): bool
    {
        $result = $this->commands->run($request, function (ProtectedCommandScope $scope) use ($target, $password): void {
            Gate::forUser($scope->actor)->authorize('manageMembers', User::class);
            if ($target->getConnection() !== $scope->connection) {
                throw new \LogicException('Account recovery target must use the owning connection.');
            }

            $account = $target->newQuery()->lockForUpdate()->findOrFail($target->getKey());
            abort_unless(in_array($account->role, [User::ROLE_MEMBER, User::ROLE_ADMIN], true), 404);
            abort_unless($account->email_verified_at === null, 404);
            abort_if($account->is($scope->actor), 403);

            $scope->protect(SecurityAuditAction::CredentialPasswordReset, (string) $account->id);
            $account->password = $password;
            AccountSession::markRevoked($account);
            $event = $scope->record(
                SecurityAuditAction::CredentialPasswordReset,
                $account,
                null,
                ['changed' => true, 'credential_kind' => 'local'],
            );
            $scope->afterCommit(fn (): bool => $scope->effect(
                $account,
                $event,
                'session_revocation',
                function () use ($account): bool {
                    AccountSession::forget($account);

                    return true;
                },
            ));
        });

        return $result['effects_pending'];
    }
}
