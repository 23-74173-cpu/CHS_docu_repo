<?php

namespace Tests\Feature;

use App\Models\SecurityAuditEvent;
use App\Models\User;
use App\Policies\SecurityAuditPolicy;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** GUARDED MYSQL ONLY. No HTTP surfaces are added by this foundation. */
class SecurityAuditPolicyTest extends TestCase
{
    /** @return iterable<string, array{string, ?string, ?string, bool}> */
    public static function identities(): iterable
    {
        yield 'canonical Super Admin/Adviser' => ['admin', 'adviser', null, true];
        yield 'Legacy Admin' => ['admin', null, null, false];
        yield 'executive president' => ['admin', 'executive', 'president', false];
        yield 'executive vice president' => ['admin', 'executive', 'vp_internal', false];
        yield 'executive external vice president' => ['admin', 'executive', 'vp_external', false];
        yield 'member titled Adviser' => ['member', null, null, false];
    }

    #[DataProvider('identities')]
    public function test_current_persisted_identity_controls_reads_and_never_permits_writes(string $role, ?string $adminRole, ?string $position, bool $allowed): void
    {
        $actor = $this->auditUser(['role' => $role, 'admin_role' => $adminRole, 'admin_position' => $position, 'position' => 'Adviser']);
        $gate = Gate::forUser($actor);
        self::assertInstanceOf(SecurityAuditPolicy::class, Gate::getPolicyFor(SecurityAuditEvent::class));
        self::assertSame($allowed, $gate->allows('viewAny', SecurityAuditEvent::class));
        self::assertSame($allowed, $gate->allows('view', new SecurityAuditEvent));
        self::assertSame($allowed, $gate->allows('export', SecurityAuditEvent::class));
        foreach (['create', 'update', 'delete', 'forceDelete', 'restore', 'deleteAny', 'forceDeleteAny'] as $ability) {
            self::assertFalse($gate->allows($ability, new SecurityAuditEvent));
        }
    }

    public function test_stale_or_dirty_super_admin_roles_cannot_override_persisted_demotion(): void
    {
        $actor = $this->auditUser(['role' => 'admin', 'admin_role' => 'adviser']);
        User::whereKey($actor->id)->update(['admin_role' => null]);
        self::assertTrue($actor->isSuperAdmin());
        self::assertFalse(Gate::forUser($actor)->allows('viewAny', SecurityAuditEvent::class));
        self::assertFalse(Gate::forUser(null)->allows('viewAny', SecurityAuditEvent::class));
    }

    public function test_committee_officer_titles_do_not_confer_audit_read_access(): void
    {
        $actor = $this->auditUser(['role' => 'member', 'admin_role' => null, 'admin_position' => null, 'committee_key' => 'cfim', 'position' => 'Chairperson']);
        foreach (['viewAny', 'export'] as $ability) {
            self::assertFalse(Gate::forUser($actor)->allows($ability, SecurityAuditEvent::class));
        }
        self::assertFalse(Gate::forUser($actor)->allows('view', new SecurityAuditEvent));
    }
}
