<?php

namespace Tests\Unit;

use App\Enums\SecurityAuditAction;
use App\Models\User;
use App\Services\AccountSession;
use App\Services\ProtectedActionEvents;
use Illuminate\Config\Repository;
use PHPUnit\Framework\TestCase;

final class BatchCStateTest extends TestCase
{
    public function test_revocation_state_cannot_be_a_live_or_legacy_untracked_session(): void
    {
        $this->assertTrue(method_exists(AccountSession::class, 'revocationState'), 'Durable revocation marker is missing.');
        $state = AccountSession::revocationState();
        $this->assertStringStartsWith('revoked:', $state['active_session_id']);
        $this->assertNull($state['remember_token']);
        $this->assertNotSame($state['active_session_id'], AccountSession::revocationState()['active_session_id']);
    }

    public function test_denial_drops_target_key_and_never_claims_password_verification(): void
    {
        $factory = new ProtectedActionEvents(new Repository(['security-audit' => ['origin_uuid' => '019a4567-1234-7123-8123-123456789abc']]));
        $actor = new User;
        $actor->setRawAttributes(['id' => 11, 'role' => 'member']);
        $row = $factory->rejected($factory->context($actor), SecurityAuditAction::AccountDeleted, 'user', '99', 'policy_denied', false)->toRow(new \DateTimeImmutable('now'));
        $this->assertNull($row['resource_key']);
        $this->assertSame('denied', $row['outcome']);
        $this->assertSame('not_attempted', $row['verification']);
    }

    public function test_post_commit_failure_event_preserves_causation_without_sensitive_data(): void
    {
        $factory = new ProtectedActionEvents(new Repository(['security-audit' => ['origin_uuid' => '019a4567-1234-7123-8123-123456789abc']]));
        $actor = new User;
        $actor->setRawAttributes(['id' => 11, 'role' => 'member']);
        $row = $factory->effect($factory->context($actor), 2, '99', '019a4567-1234-7123-8123-123456789abc', 'profile_media_cleanup', false)->toRow(new \DateTimeImmutable('now'));
        $this->assertSame('external_effect', $row['phase']);
        $this->assertSame('failure', $row['outcome']);
        $this->assertStringNotContainsString('path', $row['after_state']);
    }
}
