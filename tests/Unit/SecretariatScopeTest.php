<?php

namespace Tests\Unit;

use App\Models\CommitteeRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Policies\CommitteeRequestPolicy;
use PHPUnit\Framework\TestCase;

/**
 * Pure contracts only: no application bootstrap, database, queue or network.
 * Run with vendor/autoload.php and --no-configuration.
 */
final class SecretariatScopeTest extends TestCase
{
    private function member(array $attributes = [], array $assignments = []): User
    {
        $user = new User;
        $user->setRawAttributes(array_merge([
            'id' => 11,
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
            'position' => 'Member',
        ], $attributes));
        $user->exists = true;
        $user->setRelation('committeeAssignments', collect(array_map(function (array $assignment): UserCommitteeAssignment {
            $model = new UserCommitteeAssignment;
            $model->setRawAttributes($assignment);
            $model->exists = true;

            return $model;
        }, $assignments)));

        return $user;
    }

    /** @return array<int, array<string, mixed>> */
    private function assignments(string $committee, string $position, bool $active = true, ?string $expiresAt = null): array
    {
        return [[
            'committee_key' => $committee,
            'position' => $position,
            'active' => $active,
            'expires_at' => $expiresAt,
        ]];
    }

    public function test_secretariat_authority_is_scoped_to_the_assigned_committee(): void
    {
        $user = $this->member(assignments: array_merge(
            $this->assignments('cfim', 'Secretary General'),
            $this->assignments('cads', 'Member'),
        ));

        $this->assertTrue($user->isSecretariat());
        $this->assertTrue($user->isSecretariatFor('cfim'));
        $this->assertFalse($user->isSecretariatFor('cads'));
        $this->assertFalse($user->isSecretariatFor('chear'));
        $this->assertFalse($user->isSecretariatFor(''));
    }

    public function test_inactive_or_expired_secretariat_assignment_does_not_qualify(): void
    {
        $inactive = $this->member(assignments: $this->assignments('cads', 'Secretariat', false));
        $expired = $this->member(assignments: $this->assignments('cads', 'Secretariat', true, '2020-01-01 00:00:00'));

        $this->assertFalse($inactive->isSecretariatFor('cads'));
        $this->assertFalse($expired->isSecretariatFor('cads'));
    }

    public function test_cads_remarks_policy_rejects_secretariat_from_another_committee(): void
    {
        $request = new CommitteeRequest;
        $request->setRawAttributes(['id' => 5, 'committee_key' => 'cads', 'status' => CommitteeRequest::STATUS_PENDING]);
        $request->exists = true;

        $elsewhere = $this->member(assignments: $this->assignments('cfim', 'Secretariat'));
        $scoped = $this->member(assignments: $this->assignments('cads', 'Secretariat'));

        $policy = new CommitteeRequestPolicy;

        $this->assertFalse($policy->updateRemarks($elsewhere, $request));
        $this->assertTrue($policy->updateRemarks($scoped, $request));
    }

    public function test_legacy_single_committee_position_remains_fallback_only_for_its_committee(): void
    {
        $user = $this->member(['committee_key' => 'cads', 'position' => 'Secretary General']);

        $this->assertTrue($user->isSecretariatFor('cads'));
        $this->assertFalse($user->isSecretariatFor('cfim'));
    }
}
