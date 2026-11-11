<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Cache\FileStore;
use Illuminate\Cache\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    // Protected profile changes and their denial audits must own a top-level transaction
    // (ProtectedCommand, SecurityAudit), so RefreshDatabase's per-test transaction cannot be
    // used. Truncation reaches only the connection TestCase pins to the disposable schema.
    use DatabaseTruncation;

    private const ORIGIN = '019a52bc-0000-7000-8000-000000000001';

    protected function setUp(): void
    {
        parent::setUp();
        config(['security-audit.origin_uuid' => self::ORIGIN]);
        // ActorStepUp requires a durable, lock-capable store for its attempt counters and
        // rejects the array store. Same private per-test FileStore as the Batch D harness,
        // under the runner's temporary storage, removed even when the test fails.
        $directory = $this->app->storagePath('framework/testing/password-policy-'.bin2hex(random_bytes(8)));
        (new Filesystem)->makeDirectory($directory, 0700, true);
        $this->app->instance('cache.store', new Repository(new FileStore(new Filesystem, $directory)));
        $this->beforeApplicationDestroyed(fn () => (new Filesystem)->deleteDirectory($directory));
    }

    protected function tearDown(): void
    {
        try {
            $this->truncateTablesForAllConnections();
        } finally {
            parent::tearDown();
        }
    }

    /** Bind the account's single active session to the session cookie the requests carry. */
    private function signIn(User $user): static
    {
        $this->startSession();
        $sessionId = $this->app['session']->getId();
        $user->forceFill(['active_session_id' => $sessionId])->save();

        return $this->withCookie(config('session.cookie'), $sessionId)->actingAs($user);
    }

    private function member(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
            'password' => Hash::make('Current password 2026!'),
        ]);
    }

    private function adviser(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);
    }

    public function test_member_password_change_rejects_passwords_shorter_than_twelve_characters(): void
    {
        $member = $this->member();

        $this->signIn($member)->from('/member/profile')->put('/member/profile/password', [
            'current_password' => 'Current password 2026!',
            'password' => 'short-pass',
            'password_confirmation' => 'short-pass',
        ])->assertRedirect('/member/profile')->assertSessionHasErrors('password');
    }

    public function test_profile_shows_password_visibility_controls_and_policy_hint(): void
    {
        $this->actingAs($this->member())->get('/member/profile')->assertOk()
            ->assertSee('Enter your current password, then choose a new one.', false)
            ->assertSee('must be at least 12 characters', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('Show current password', false)
            ->assertSee('Show new password', false);
    }

    public function test_compromised_password_is_rejected_with_a_faked_range_response(): void
    {
        $member = $this->member();
        $password = 'Example compromised passphrase 2026!';
        $hash = strtoupper(sha1($password));
        Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response(substr($hash, 5).':1')]);

        $this->signIn($member)->from('/member/profile')->put('/member/profile/password', [
            'current_password' => 'Current password 2026!',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect('/member/profile')->assertSessionHasErrors('password');
    }

    public function test_valid_passphrase_changes_a_local_password_without_touching_other_sessions_or_oauth_accounts(): void
    {
        $member = $this->member();
        Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response('')]);

        $this->signIn($member)->from('/member/profile')->put('/member/profile/password', [
            'current_password' => 'Current password 2026!',
            'password' => 'A longer valid passphrase 2026!',
            'password_confirmation' => 'A longer valid passphrase 2026!',
        ])->assertRedirect('/member/profile')->assertSessionHas('status', 'Password changed.');

        $this->assertTrue(Hash::check('A longer valid passphrase 2026!', $member->fresh()->password));

        // The form is validated before the protected no-local-password refusal, so submit a
        // payload that passes validation and must still be denied.
        $googleOnly = User::factory()->create(['role' => User::ROLE_MEMBER, 'password' => null]);
        $this->signIn($googleOnly)->put('/member/profile/password', [
            'password' => 'Another valid passphrase 2026!',
            'password_confirmation' => 'Another valid passphrase 2026!',
        ])->assertForbidden();
        $this->assertNull($googleOnly->fresh()->password);
    }

    public function test_local_password_change_leaves_unrelated_sessions_unchanged(): void
    {
        $member = $this->member();
        $other = User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'chear',
            'password' => Hash::make('Unrelated password 2026!'),
        ]);
        // A second, independent single-session binding that the member's request never carries.
        $otherSession = Str::random(40);
        $other->forceFill(['active_session_id' => $otherSession, 'remember_token' => Str::random(60)])->save();
        $before = $other->fresh()->only(['active_session_id', 'remember_token', 'password']);
        Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response('')]);

        $this->signIn($member)->from('/member/profile')->put('/member/profile/password', [
            'current_password' => 'Current password 2026!',
            'password' => 'A longer valid passphrase 2026!',
            'password_confirmation' => 'A longer valid passphrase 2026!',
        ])->assertRedirect('/member/profile')->assertSessionHas('status', 'Password changed.');

        $this->assertTrue(Hash::check('A longer valid passphrase 2026!', $member->fresh()->password));
        $this->assertSame($this->app['session']->getId(), $member->fresh()->active_session_id, 'the changing session stays bound');
        $this->assertSame($before, $other->fresh()->only(['active_session_id', 'remember_token', 'password']));
        // The unrelated session still authenticates its own account after the change.
        $this->withCookie(config('session.cookie'), $otherSession)->actingAs($other)
            ->get('/member/profile')->assertOk();
    }

    public function test_admin_created_member_passwords_use_the_same_policy(): void
    {
        $adviser = $this->adviser();

        $this->actingAs($adviser)->from('/admin/members')->post('/admin/members', [
            'name' => 'Short Password Member',
            'email' => 'short-password@example.test',
            'password' => 'short-pass',
            'password_confirmation' => 'short-pass',
        ])->assertRedirect('/admin/members')->assertSessionHasErrors('password');

        Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response('')]);
        $this->actingAs($adviser)->post('/admin/members', [
            'name' => 'Strong Password Member',
            'email' => 'strong-password@example.test',
            'password' => 'A longer valid passphrase 2026!',
            'password_confirmation' => 'A longer valid passphrase 2026!',
        ])->assertRedirect('/admin/members');
    }

    public function test_admin_create_command_uses_the_same_policy(): void
    {
        $this->artisan('admin:create', [
            'email' => 'short-admin@example.test',
            '--password' => 'short-pass',
            '--admin-role' => User::ADMIN_ROLE_ADVISER,
        ])->assertExitCode(1);

        Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response('')]);
        $this->artisan('admin:create', [
            'email' => 'valid-admin@example.test',
            '--password' => 'A longer valid passphrase 2026!',
            '--admin-role' => User::ADMIN_ROLE_ADVISER,
        ])->assertExitCode(0);

        $this->assertDatabaseHas('users', ['email' => 'valid-admin@example.test']);
    }

    public function test_wrong_current_password_is_rejected_before_a_change(): void
    {
        $member = $this->member();
        Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response('')]);

        $this->signIn($member)->from('/member/profile')->put('/member/profile/password', [
            'current_password' => 'Wrong current password',
            'password' => 'A longer valid passphrase 2026!',
            'password_confirmation' => 'A longer valid passphrase 2026!',
        ])->assertRedirect('/member/profile')->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('Current password 2026!', $member->fresh()->password));
    }
}
