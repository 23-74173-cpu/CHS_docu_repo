<?php

namespace App\Services;

use App\Models\CommitteeWorkflowAuthority;
use App\Models\CommitteeWorkflowAuthorityEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommitteeWorkflowAuthorities
{
    /** @return array<int, string> */
    public static function committees(): array
    {
        return CommitteeRegistry::keys();
    }

    public static function isOperationalCommittee(string $committeeKey): bool
    {
        return CommitteeRegistry::isKnown($committeeKey);
    }

    public static function isEligibleReviewer(User $user, string $committeeKey): bool
    {
        return self::hasEligibleAssignment($user, $committeeKey, 'Project Head')
            && self::hasActiveAuthority($user, $committeeKey, CommitteeWorkflowAuthority::STAGE_REVIEW);
    }

    /** A Committee Member reviewer must have an active Member assignment in this committee. */
    public static function isEligibleCommitteeMemberReviewer(User $user, string $committeeKey): bool
    {
        return self::hasEligibleAssignment($user, $committeeKey, 'Member');
    }

    /** Ensure a workflow still has an eligible FO after excluding prior actors. */
    public static function hasEligibleApproverOutside(string $committeeKey, array $excludedUserIds): bool
    {
        $excludedUserIds = array_values(array_unique(array_map('intval', $excludedUserIds)));

        return CommitteeWorkflowAuthority::query()
            ->where('committee_key', $committeeKey)
            ->where('stage', CommitteeWorkflowAuthority::STAGE_APPROVAL)
            ->where('active', true)
            ->when($excludedUserIds !== [], fn (Builder $query): Builder => $query->whereNotIn('user_id', $excludedUserIds))
            ->whereHas('user', fn (Builder $query): Builder => self::eligibleUserQuery($query, $committeeKey, 'Facilitating Officer'))
            ->exists();
    }

    public static function isEligibleApprover(User $user, string $committeeKey): bool
    {
        return $user->isMember()
            && self::hasEligibleAssignment($user, $committeeKey, 'Facilitating Officer')
            && self::hasActiveAuthority($user, $committeeKey, CommitteeWorkflowAuthority::STAGE_APPROVAL);
    }

    public static function isEligibleApproverForAssignment(User $user, string $committeeKey, ?int $assignmentId): bool
    {
        return $assignmentId !== null
            && self::isEligibleApprover($user, $committeeKey)
            && $user->activeCommitteeAssignments()
                ->whereKey($assignmentId)
                ->where('committee_key', $committeeKey)
                ->whereRaw('LOWER(TRIM(position)) = ?', ['facilitating officer'])
                ->exists();
    }

    /** An internal submission also needs a distinct Committee Member reviewer. */
    public static function hasEligibleCommitteeMember(string $committeeKey): bool
    {
        return User::query()
            ->where('role', User::ROLE_MEMBER)
            ->whereHas('activeCommitteeAssignments', fn (Builder $query): Builder => $query
                ->where('committee_key', $committeeKey)
                ->whereRaw('LOWER(TRIM(position)) = ?', ['member']))
            ->exists();
    }

    public static function hasConfiguredAuthorities(string $committeeKey): bool
    {
        return CommitteeWorkflowAuthority::query()
            ->where('committee_key', $committeeKey)
            ->where('active', true)
            ->where('stage', CommitteeWorkflowAuthority::STAGE_REVIEW)
            ->whereHas('user', fn (Builder $query): Builder => self::eligibleUserQuery($query, $committeeKey, 'Project Head'))
            ->exists()
            && CommitteeWorkflowAuthority::query()
                ->where('committee_key', $committeeKey)
                ->where('active', true)
                ->where('stage', CommitteeWorkflowAuthority::STAGE_APPROVAL)
                ->whereHas('user', fn (Builder $query): Builder => self::eligibleUserQuery($query, $committeeKey, 'Facilitating Officer'))
                ->exists();
    }

    /** @return Collection<int, User> */
    public static function eligibleUsers(string $committeeKey, string $position): Collection
    {
        return self::eligibleUserQuery(User::query(), $committeeKey, $position)
            ->with(['activeCommitteeAssignments' => fn ($query) => $query
                ->where('committee_key', $committeeKey)
                ->whereRaw('LOWER(TRIM(position)) = ?', [strtolower($position)])])
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, CommitteeWorkflowAuthority> */
    public static function activeAuthorities(string $committeeKey, string $stage): Collection
    {
        return CommitteeWorkflowAuthority::query()
            ->where('committee_key', $committeeKey)
            ->where('stage', $stage)
            ->where('active', true)
            ->with(['user.activeCommitteeAssignments'])
            ->orderBy('id')
            ->get();
    }

    /** @param array<int, int|string> $userIds */
    public static function invalidUserIds(string $committeeKey, string $position, array $userIds): array
    {
        $eligibleIds = self::eligibleUsers($committeeKey, $position)->modelKeys();
        $eligibleIds = array_map('intval', $eligibleIds);

        return collect($userIds)
            ->map(fn (int|string $id): int => (int) $id)
            ->reject(fn (int $id): bool => in_array($id, $eligibleIds, true))
            ->values()
            ->all();
    }

    /** @param array<int, int|string> $reviewerIds @param array<int, int|string> $approverIds */
    public static function configure(User $actor, string $committeeKey, array $reviewerIds, array $approverIds): void
    {
        abort_unless($actor->isSuperAdmin(), 403);
        abort_unless(self::isOperationalCommittee($committeeKey), 404);

        if ($reviewerIds === [] || $approverIds === []) {
            throw ValidationException::withMessages([
                'committee_key' => 'Each operational committee needs at least one eligible reviewer and approver.',
            ]);
        }

        $invalidReviewers = self::invalidUserIds($committeeKey, 'Project Head', $reviewerIds);
        $invalidApprovers = self::invalidUserIds($committeeKey, 'Facilitating Officer', $approverIds);
        if ($invalidReviewers !== [] || $invalidApprovers !== []) {
            $errors = [];
            if ($invalidReviewers !== []) {
                $errors['reviewer_ids'] = 'Select only active Project Head Members assigned to this committee.';
            }
            if ($invalidApprovers !== []) {
                $errors['approver_ids'] = 'Select only active Facilitating Officer Members assigned to this committee.';
            }
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($actor, $committeeKey, $reviewerIds, $approverIds): void {
            foreach ([
                CommitteeWorkflowAuthority::STAGE_REVIEW => array_map('intval', $reviewerIds),
                CommitteeWorkflowAuthority::STAGE_APPROVAL => array_map('intval', $approverIds),
            ] as $stage => $selectedIds) {
                $existing = CommitteeWorkflowAuthority::query()
                    ->where('committee_key', $committeeKey)
                    ->where('stage', $stage)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('user_id');

                foreach ($selectedIds as $userId) {
                    $authority = $existing->get($userId);
                    $previousActive = $authority?->active;
                    if ($authority === null) {
                        $authority = CommitteeWorkflowAuthority::create([
                            'committee_key' => $committeeKey,
                            'stage' => $stage,
                            'user_id' => $userId,
                            'active' => true,
                        ]);
                    } elseif (! $authority->active) {
                        $authority->update(['active' => true]);
                    }

                    if ($previousActive !== true) {
                        self::recordAuthorityEvent($authority, $actor, 'activated', $previousActive, true);
                    }
                }

                foreach ($existing as $authority) {
                    if ($authority->active && ! in_array((int) $authority->user_id, $selectedIds, true)) {
                        $authority->update(['active' => false]);
                        self::recordAuthorityEvent($authority, $actor, 'deactivated', true, false);
                    }
                }
            }
        });
    }

    private static function hasEligibleAssignment(User $user, string $committeeKey, string $position): bool
    {
        return User::query()
            ->whereKey($user->id)
            ->where('role', User::ROLE_MEMBER)
            ->whereHas('activeCommitteeAssignments', fn (Builder $query): Builder => $query
                ->where('committee_key', $committeeKey)
                ->whereRaw('LOWER(TRIM(position)) = ?', [strtolower($position)]))
            ->exists();
    }

    private static function hasActiveAuthority(User $user, string $committeeKey, string $stage): bool
    {
        return CommitteeWorkflowAuthority::query()
            ->where('committee_key', $committeeKey)
            ->where('stage', $stage)
            ->where('user_id', $user->id)
            ->where('active', true)
            ->exists();
    }

    private static function eligibleUserQuery(Builder $query, string $committeeKey, string $position): Builder
    {
        return $query
            ->where('role', User::ROLE_MEMBER)
            ->whereHas('activeCommitteeAssignments', fn (Builder $assignments): Builder => $assignments
                ->where('committee_key', $committeeKey)
                ->whereRaw('LOWER(TRIM(position)) = ?', [strtolower($position)]));
    }

    private static function recordAuthorityEvent(
        CommitteeWorkflowAuthority $authority,
        User $actor,
        string $action,
        ?bool $previousActive,
        bool $newActive,
    ): void {
        CommitteeWorkflowAuthorityEvent::create([
            'authority_id' => $authority->id,
            'actor_id' => $actor->id,
            'target_user_id' => $authority->user_id,
            'committee_key' => $authority->committee_key,
            'stage' => $authority->stage,
            'action' => $action,
            'previous_active' => $previousActive,
            'new_active' => $newActive,
        ]);
    }
}
