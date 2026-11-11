<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountSession;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class AdministratorSafeguardsTest extends TestCase
{
    use ProtectedActionFixtures;

    private function adviser(string $email = 'adviser@g.batstate-u.edu.ph'): User
    {
        return User::create([
            'name' => 'Adviser Admin',
            'email' => $email,
            'password' => 'adviser-pass-1',
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);
    }

    private function legacyAdmin(string $email = 'legacy@g.batstate-u.edu.ph'): User
    {
        return User::create([
            'name' => 'Legacy Admin',
            'email' => $email,
            'password' => 'legacy-pass-1',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function executive(string $position = User::ADMIN_POSITION_PRESIDENT, string $email = 'president@g.batstate-u.edu.ph'): User
    {
        return User::create([
            'name' => 'Executive Admin',
            'email' => $email,
            'password' => 'executive-pass-1',
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => $position,
        ]);
    }

    private function member(string $email = 'member@g.batstate-u.edu.ph'): User
    {
        return User::create([
            'name' => 'Committee Member',
            'email' => $email,
            'password' => 'member-pass-1',
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
        ]);
    }

    public function test_bootstrap_command_creates_the_explicit_adviser_super_admin(): void
    {
        $this->artisan('admin:create', [
            'email' => 'adviser@g.batstate-u.edu.ph',
            '--name' => 'Council Adviser',
            '--password' => 'bootstrap-pass-1',
            '--admin-role' => User::ADMIN_ROLE_ADVISER,
        ])->assertSuccessful();

        $adviser = User::where('email', 'adviser@g.batstate-u.edu.ph')->firstOrFail();
        $this->assertTrue($adviser->isSuperAdmin());
        $this->assertTrue($adviser->canManageSensitiveAdministration());
        $this->assertSame('Adviser', $adviser->administrativeTitle());
        $this->assertTrue(Auth::attempt(['email' => 'adviser@g.batstate-u.edu.ph', 'password' => 'bootstrap-pass-1']));
    }

    public function test_bootstrap_command_refuses_a_second_adviser_super_admin(): void
    {
        $this->adviser();

        $this->artisan('admin:create', [
            'email' => 'second-adviser@g.batstate-u.edu.ph',
            '--password' => 'bootstrap-pass-1',
            '--admin-role' => User::ADMIN_ROLE_ADVISER,
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'second-adviser@g.batstate-u.edu.ph']);
    }

    public function test_bootstrap_command_refuses_invalid_role_combinations(): void
    {
        $this->artisan('admin:create', [
            'email' => 'bad-adviser@g.batstate-u.edu.ph',
            '--password' => 'bootstrap-pass-1',
            '--admin-role' => User::ADMIN_ROLE_ADVISER,
            '--admin-position' => User::ADMIN_POSITION_PRESIDENT,
        ])->assertFailed();

        $this->artisan('admin:create', [
            'email' => 'positionless-executive@g.batstate-u.edu.ph',
            '--password' => 'bootstrap-pass-1',
            '--admin-role' => User::ADMIN_ROLE_EXECUTIVE,
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'bad-adviser@g.batstate-u.edu.ph']);
        $this->assertDatabaseMissing('users', ['email' => 'positionless-executive@g.batstate-u.edu.ph']);
    }

    public function test_bootstrap_command_refuses_a_duplicate_executive_position(): void
    {
        $this->executive();

        $this->artisan('admin:create', [
            'email' => 'second-president@g.batstate-u.edu.ph',
            '--password' => 'bootstrap-pass-1',
            '--admin-role' => User::ADMIN_ROLE_EXECUTIVE,
            '--admin-position' => User::ADMIN_POSITION_PRESIDENT,
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'second-president@g.batstate-u.edu.ph']);
    }

    public function test_super_admin_assigns_and_removes_an_executive_scope(): void
    {
        $adviser = $this->adviser();
        $target = $this->legacyAdmin();

        // A real scope change is a protected action: session-bound actor plus fresh proof.
        $this->signInBound($adviser)
            ->put(route('admin.administrators.scope.update', $target), [
                'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
                'admin_position' => User::ADMIN_POSITION_VP_INTERNAL,
                'actor_password' => 'adviser-pass-1',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $target->refresh();
        $this->assertTrue($target->isExecutiveAdmin());
        $this->assertSame(User::ADMIN_POSITION_VP_INTERNAL, $target->admin_position);
        $this->assertFalse($target->canManageSensitiveAdministration());

        $this->signInBound($adviser)
            ->put(route('admin.administrators.scope.update', $target), [
                'admin_role' => null,
                'admin_position' => null,
                'actor_password' => 'adviser-pass-1',
            ])
            ->assertRedirect();

        $target->refresh();
        $this->assertTrue($target->isLegacyAdmin());
        $this->assertTrue($target->canManageSensitiveAdministration());
    }

    public function test_scope_assignment_rejects_a_duplicate_executive_position(): void
    {
        $adviser = $this->adviser();
        $this->executive(User::ADMIN_POSITION_VP_INTERNAL, 'vp-internal@g.batstate-u.edu.ph');
        $target = $this->legacyAdmin();

        $this->actingAs($adviser)
            ->from(route('admin.administrators'))
            ->put(route('admin.administrators.scope.update', $target), [
                'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
                'admin_position' => User::ADMIN_POSITION_VP_INTERNAL,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('admin_position');

        $this->assertTrue($target->refresh()->isLegacyAdmin());
    }

    public function test_scope_assignment_rejects_a_second_adviser(): void
    {
        $adviser = $this->adviser();
        $target = $this->legacyAdmin();

        $this->actingAs($adviser)
            ->from(route('admin.administrators'))
            ->put(route('admin.administrators.scope.update', $target), [
                'admin_role' => User::ADMIN_ROLE_ADVISER,
                'admin_position' => null,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('admin_role');

        $this->assertTrue($target->refresh()->isLegacyAdmin());
    }

    public function test_last_adviser_super_admin_cannot_be_demoted(): void
    {
        $adviser = $this->adviser();

        $this->actingAs($adviser)
            ->from(route('admin.administrators'))
            ->put(route('admin.administrators.scope.update', $adviser), [
                'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
                'admin_position' => User::ADMIN_POSITION_PRESIDENT,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('admin_role');

        $this->assertTrue($adviser->refresh()->isSuperAdmin());
    }

    public function test_administrator_accounts_cannot_be_deleted_through_member_management(): void
    {
        $adviser = $this->adviser();
        $executive = $this->executive();

        $this->actingAs($adviser)->delete(route('admin.members.destroy', $executive))->assertForbidden();
        $this->actingAs($adviser)->delete(route('admin.members.destroy', $adviser))->assertForbidden();

        $this->assertDatabaseHas('users', ['email' => 'president@g.batstate-u.edu.ph']);
        $this->assertDatabaseHas('users', ['email' => 'adviser@g.batstate-u.edu.ph']);
    }

    public function test_scope_update_targets_only_administrator_accounts(): void
    {
        $adviser = $this->adviser();
        $member = $this->member();

        $this->actingAs($adviser)
            ->put(route('admin.administrators.scope.update', $member), [
                'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
                'admin_position' => User::ADMIN_POSITION_PRESIDENT,
            ])
            ->assertNotFound();

        $this->assertTrue($member->refresh()->isMember());
    }

    public function test_executive_cannot_escalate_its_own_privileges(): void
    {
        $this->adviser();
        $executive = $this->executive();

        $this->actingAs($executive)->get(route('admin.administrators'))->assertForbidden();
        $this->actingAs($executive)
            ->put(route('admin.administrators.scope.update', $executive), [
                'admin_role' => User::ADMIN_ROLE_ADVISER,
                'admin_position' => null,
            ])
            ->assertForbidden();

        $this->assertTrue($executive->refresh()->isExecutiveAdmin());
    }

    public function test_member_cannot_reach_administrator_scope_management(): void
    {
        $this->adviser();
        $member = $this->member();
        $executive = $this->executive();

        $this->actingAs($member)->get(route('admin.administrators'))->assertForbidden();
        $this->actingAs($member)
            ->put(route('admin.administrators.scope.update', $executive), [
                'admin_role' => null,
                'admin_position' => null,
            ])
            ->assertForbidden();

        $this->assertTrue($executive->refresh()->isExecutiveAdmin());
    }

    public function test_guest_is_redirected_from_administrator_scope_management(): void
    {
        $target = $this->legacyAdmin();

        $this->get(route('admin.administrators'))->assertRedirect(route('login'));
        $this->put(route('admin.administrators.scope.update', $target))->assertRedirect(route('login'));
    }

    public function test_privilege_change_revokes_the_target_session(): void
    {
        $adviser = $this->adviser();
        $target = $this->legacyAdmin();
        $target->forceFill(['active_session_id' => 'live-session-marker', 'remember_token' => 'live-remember-token'])->save();
        $staleToken = $target->remember_token;

        $this->signInBound($adviser)
            ->put(route('admin.administrators.scope.update', $target), [
                'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
                'admin_position' => User::ADMIN_POSITION_VP_EXTERNAL,
                'actor_password' => 'adviser-pass-1',
            ])
            ->assertRedirect();

        // Revocation writes a marker no normal session ID can equal; null would mean an
        // untracked legacy session that EnsureActiveSession lets through.
        $target->refresh();
        $this->assertStringStartsWith('revoked:', $target->active_session_id);
        $this->assertNull($target->remember_token);
        $this->assertSame($target->active_session_id, AccountSession::activeSessionId($target));
        $this->assertNull(Auth::guard()->getProvider()->retrieveByToken($target->id, $staleToken));
    }

    public function test_stale_session_after_revocation_is_signed_out(): void
    {
        $adviser = $this->adviser();
        $target = $this->legacyAdmin('stale@g.batstate-u.edu.ph');

        $this->signInBound($adviser)
            ->put(route('admin.administrators.scope.update', $target), [
                'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
                'admin_position' => User::ADMIN_POSITION_VP_EXTERNAL,
                'actor_password' => 'adviser-pass-1',
            ])
            ->assertRedirect();

        $this->assertTrue($target->refresh()->isExecutiveAdmin(), 'the protected scope change was applied');
        $target->forceFill(['active_session_id' => 'superseded-session'])->save();
        AccountSession::forget($target);

        $this->actingAs($target)
            ->get('/admin/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    /** @return array<string, array{string, int}> */
    public static function executiveDeniedRoutes(): array
    {
        return [
            'administrators index' => ['/admin/administrators', 403],
            'member accounts' => ['/admin/members', 403],
            'cms content' => ['/admin/content', 403],
            'cms preview' => ['/admin/preview', 403],
            'committee directory' => ['/admin/committees', 403],
            'documents' => ['/admin/documents', 403],
            'document request metadata oversight' => ['/admin/requests', 200],
        ];
    }

    #[DataProvider('executiveDeniedRoutes')]
    public function test_executive_sensitive_routes_follow_the_permission_matrix(string $path, int $status): void
    {
        $this->adviser();
        $executive = $this->executive();

        $response = $this->actingAs($executive)->get($path)->assertStatus($status);
        if ($status === 200) {
            $response->assertSee('Executive oversight is read-only')->assertDontSee('Approve and share')->assertDontSee('Recover request');
        }
    }

    public function test_executive_is_denied_super_admin_write_routes(): void
    {
        $this->adviser();
        $executive = $this->executive();
        $member = $this->member('escalation@g.batstate-u.edu.ph');

        $this->actingAs($executive)->post(route('admin.publish'))->assertForbidden();
        $this->actingAs($executive)->put(route('admin.content.update'))->assertForbidden();
        $this->actingAs($executive)->post(route('admin.members.store'), [
            'name' => 'Nope',
            'email' => 'nope@g.batstate-u.edu.ph',
            'password' => 'nope-pass-12',
            'password_confirmation' => 'nope-pass-12',
        ])->assertForbidden();
        $this->actingAs($executive)->put(route('admin.members.update', $member), [
            'name' => 'Nope',
            'email' => 'escalation@g.batstate-u.edu.ph',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'nope@g.batstate-u.edu.ph']);
    }

    public function test_executive_keeps_its_scoped_dashboard_and_assignment_queue(): void
    {
        $this->adviser();
        $executive = $this->executive();

        $this->actingAs($executive)->get('/admin/dashboard')->assertOk();
        $this->actingAs($executive)->get('/admin/committee-requests')->assertOk();
        $this->actingAs($executive)->get('/admin/analytics')->assertOk();
    }

    public function test_legacy_admin_retains_sensitive_administration_during_transition(): void
    {
        $legacy = $this->legacyAdmin();
        $target = $this->legacyAdmin('target@g.batstate-u.edu.ph');

        $this->actingAs($legacy)->get(route('admin.administrators'))->assertOk();
        $this->signInBound($legacy)
            ->put(route('admin.administrators.scope.update', $target), [
                'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
                'admin_position' => User::ADMIN_POSITION_PRESIDENT,
                'actor_password' => 'legacy-pass-1',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertTrue($target->refresh()->isExecutiveAdmin());
    }

    public function test_scope_routes_keep_framework_csrf_protection_enabled(): void
    {
        $route = Route::getRoutes()->getByName('admin.administrators.scope.update');
        $this->assertNotNull($route);
        $this->assertContains('web', $route->gatherMiddleware());
        $this->assertNotContains(
            VerifyCsrfToken::class,
            $route->excludedMiddleware()
        );

        // The framework bypasses CSRF only while running unit tests; simulate
        // a real request environment so the token check actually executes.
        $adviser = $this->adviser();
        $target = $this->legacyAdmin();
        app()->instance('env', 'local');
        try {
            $this->actingAs($adviser)
                ->put(route('admin.administrators.scope.update', $target), [
                    'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
                    'admin_position' => User::ADMIN_POSITION_PRESIDENT,
                ])
                ->assertStatus(419);
        } finally {
            app()->instance('env', 'testing');
        }

        $this->assertTrue($target->refresh()->isLegacyAdmin());
    }
}
