<?php

namespace Tests\Unit;

use App\Enums\SecurityAuditAction;
use App\Models\User;
use App\Services\MemberAccountChanges;
use App\Services\ProtectedActionEvents;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Config\Repository;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

final class ProtectedActionEventsTest extends TestCase
{
    public function test_success_has_server_identity_and_no_password_or_request_payload(): void
    {
        $this->assertTrue(class_exists(ProtectedActionEvents::class), 'Protected-action event factory is missing.');
        $events = new ProtectedActionEvents(new Repository(['security-audit' => ['origin_uuid' => '019a4567-1234-7123-8123-123456789abc']]));
        $actor = new User;
        $actor->setRawAttributes(['id' => 12, 'role' => 'member', 'admin_role' => null, 'admin_position' => null]);
        $context = $events->context($actor);
        $event = $events->success($context, 1, SecurityAuditAction::FolderArchived, 'folder', '34', ['archived' => false], ['archived' => true], ['cfim']);
        $row = $event->toRow(new \DateTimeImmutable('now'));
        $this->assertSame('12', $row['actor_key']);
        $this->assertSame('34', $row['resource_key']);
        $this->assertSame('local_password', $row['verification_method']);
        $this->assertSame('database_commit', $row['phase']);
        $this->assertNotSame($context->requestUuid, $context->operationUuid);
        $this->assertStringNotContainsString('password', $row['after_state']);
    }

    public function test_missing_origin_refuses_instead_of_inventing_a_runtime_identity(): void
    {
        $this->assertTrue(class_exists(ProtectedActionEvents::class));
        $actor = new User;
        $actor->setRawAttributes(['id' => 12, 'role' => 'member']);
        $this->expectException(\InvalidArgumentException::class);
        (new ProtectedActionEvents(new Repository))->context($actor);
    }

    public function test_rejections_and_unknown_results_have_no_before_after_payloads(): void
    {
        $events = new ProtectedActionEvents(new Repository(['security-audit' => ['origin_uuid' => '019a4567-1234-7123-8123-123456789abc']]));
        $actor = new User;
        $actor->setRawAttributes(['id' => 12, 'role' => 'member']);
        $context = $events->context($actor);
        foreach (['proof_missing', 'proof_invalid', 'local_proof_unavailable', 'throttled', 'result_unknown'] as $reason) {
            $row = $events->rejected($context, SecurityAuditAction::FolderArchived, 'folder', '34', $reason, false)->toRow(new \DateTimeImmutable('now'));
            $this->assertNull($row['before_state']);
            $this->assertNull($row['after_state']);
            $this->assertSame($reason === 'result_unknown' ? 'observation' : 'admission', $row['phase']);
        }
    }

    public function test_workflow_authority_rejection_accepts_its_known_committee_resource_key(): void
    {
        $events = new ProtectedActionEvents(new Repository(['security-audit' => ['origin_uuid' => '019a4567-1234-7123-8123-123456789abc']]));
        $actor = new User;
        $actor->setRawAttributes(['id' => 12, 'role' => 'admin', 'admin_role' => 'adviser', 'admin_position' => null]);
        $context = $events->context($actor);

        $event = $events->rejected(
            $context,
            SecurityAuditAction::WorkflowAuthorityChanged,
            'authority_set',
            'cads',
            'proof_missing',
            false,
            ['cfim', 'chear', 'cads'],
        );

        $this->assertSame('cads', $event->toRow(new \DateTimeImmutable('now'))['resource_key']);
    }

    public function test_unauthenticated_member_command_refuses_before_resolving_a_database(): void
    {
        $request = Request::create('/admin/members', 'PUT');
        $request->setUserResolver(fn () => null);
        $command = (new \ReflectionClass(MemberAccountChanges::class))->newInstanceWithoutConstructor();
        $this->expectException(AuthenticationException::class);
        $command->update($request, new User, [], []);
    }
}
