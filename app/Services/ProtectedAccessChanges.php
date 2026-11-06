<?php

namespace App\Services;

use App\Enums\SecurityAuditAction;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\CouncilRosterEntry;
use App\Models\Folder;
use App\Models\User;
use App\Support\AuthorityDelta;
use App\Support\ProtectedGrantState;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ProtectedAccessChanges
{
    public function __construct(private ProtectedCommand $commands) {}

    /** @param array{name: string, email: string, committee_key: string, active: mixed} $data */
    public function roster(Request $request, array $data): void
    {
        $this->commands->run($request, function (ProtectedCommandScope $scope) use ($data): void {
            Gate::forUser($scope->actor)->authorize('manageMembers', User::class);
            abort_unless(array_key_exists($data['committee_key'], (array) config('committees.operational', [])) && CommitteeRegistry::isKnown($data['committee_key']), 404);
            $existing = CouncilRosterEntry::query()->where('email', $data['email'])->where('committee_key', $data['committee_key'])->lockForUpdate()->first();
            $deactivate = $existing !== null && $existing->active && ! (bool) $data['active'];
            if ($deactivate) {
                $scope->protect(SecurityAuditAction::RosterDeactivated, (string) $existing->id);
            }
            if ($existing === null) {
                // No updateOrCreate retry: a concurrent insert must conflict, not
                // silently turn an unprotected new-row insert into deactivation.
                CouncilRosterEntry::create($data);
            } else {
                $existing->update($data);
            }
            if ($deactivate) {
                $scope->record(SecurityAuditAction::RosterDeactivated, $existing, ['active' => true], ['active' => false]);
            }
        });
    }

    public function folderGrant(Request $request, Folder $target, string $type, int|string $subject, bool $canManage, ?CarbonInterface $expires): void
    {
        $this->commands->run($request, function (ProtectedCommandScope $scope) use ($target, $type, $subject, $canManage, $expires): void {
            if ($target->getConnection() !== $scope->connection) {
                throw new \LogicException('Folder target must use the owning connection.');
            }
            $folder = $target->newQuery()->lockForUpdate()->findOrFail($target->id);
            Gate::forUser($scope->actor)->authorize('grant', $folder);
            $existing = $folder->grants()->where('user_id', $type === 'user' ? (int) $subject : null)
                ->where('committee_key', $type === 'committee' ? (string) $subject : null)->lockForUpdate()->first();
            $before = $existing === null ? null : ProtectedGrantState::folder($existing);
            $desired = ['folder_id' => (string) $folder->id, 'subject_type' => $type, 'subject_key' => (string) $subject,
                'can_view' => true, 'can_manage' => $canManage, 'expires_at' => ProtectedGrantState::time($expires)];
            $changed = $before !== $desired;
            if ($changed) {
                $scope->protect(SecurityAuditAction::FolderGrantChanged, $existing === null ? null : (string) $existing->id);
            }
            $grant = FolderService::grant($scope->actor, $folder, $type, $subject, $canManage, $expires);
            if ($changed) {
                $scope->record(SecurityAuditAction::FolderGrantChanged, $grant, $before, ProtectedGrantState::folder($grant));
            }
        });
    }

    /** @param list<int|string> $reviewers @param list<int|string> $approvers */
    public function authorities(Request $request, string $committee, array $reviewers, array $approvers): void
    {
        $this->commands->run($request, function (ProtectedCommandScope $scope) use ($committee, $reviewers, $approvers): void {
            Gate::forUser($scope->actor)->authorize('manageWorkflowAuthorities', User::class);
            abort_unless(CommitteeRegistry::isKnown($committee), 404);
            // Shared admin rows serialize even initially empty authority sets and
            // scope changes; user locks stabilize candidate assignment eligibility.
            User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->lockForUpdate()->get();
            $existing = CommitteeWorkflowAuthority::query()->where('committee_key', $committee)->orderBy('id')->lockForUpdate()->get();
            $ids = array_unique([...$reviewers, ...$approvers, ...$existing->pluck('user_id')->all()]);
            User::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $rows = $existing->map(fn ($row): array => ['stage' => $row->stage, 'user_id' => (string) $row->user_id, 'active' => $row->active])->all();
            $chunks = AuthorityDelta::chunks($committee, $rows, $reviewers, $approvers);
            if ($chunks !== []) {
                $scope->protect(SecurityAuditAction::WorkflowAuthorityChanged, $committee);
            }
            // Existing eligibility, at-least-one and operational-committee checks
            // run again under the same locks; existing domain events are retained.
            CommitteeWorkflowAuthorities::configure($scope->actor, $committee, $reviewers, $approvers);
            if ($chunks !== []) {
                $actual = CommitteeWorkflowAuthority::query()->where('committee_key', $committee)->get()->map(fn ($row): array => [
                    'stage' => $row->stage, 'user_id' => (string) $row->user_id, 'active' => $row->active,
                ])->all();
                if (AuthorityDelta::chunks($committee, $actual, $reviewers, $approvers) !== []) {
                    throw new \LogicException('Persisted authority state does not match the requested change.');
                }
                $resource = CommitteeWorkflowAuthority::query()->where('committee_key', $committee)->firstOrFail();
                foreach ($chunks as $chunk) {
                    $scope->record(SecurityAuditAction::WorkflowAuthorityChanged, $resource, $chunk['before'], $chunk['after'], $chunk['details']);
                }
            }
        });
    }
}
