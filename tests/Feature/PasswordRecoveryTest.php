<?php

namespace Tests\Feature;

use App\Enums\SecurityAuditAction;
use App\Models\SecurityAuditEvent;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\FileStore;
use Illuminate\Cache\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use DatabaseTruncation;

    private const ORIGIN = '019a52bc-0000-7000-8000-000000000001';

    private const ACTOR_PASSWORD = 'Council recovery actor password 2026!';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'security-audit.origin_uuid' => self::ORIGIN,
            'password-recovery.enabled' => true,
            'mail.default' => 'array',
        ]);
        Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response('')]);
        Mail::fake();
        Notification::fake();

        $directory = $this->app->storagePath('framework/testing/password-recovery-'.bin2hex(random_bytes(8)));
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

    private function verifiedUser(array $attributes = []): User
    {
        return User::factory()->create($attributes + [
            'role' => User::ROLE_MEMBER,
            'email_verified_at' => now(),
        ]);
    }

    private function signIn(User $actor): static
    {
        $this->startSession();
        $sessionId = $this->app['session']->getId();
        $actor->forceFill(['active_session_id' => $sessionId])->save();

        return $this->withCookie(config('session.cookie'), $sessionId)->actingAs($actor);
    }

    public function test_reset_link_responses_do_not_disclose_account_eligibility(): void
    {
        $verified = $this->verifiedUser();
        $unverified = User::factory()->create(['role' => User::ROLE_MEMBER, 'email_verified_at' => null]);

        $knownResponse = $this->from(route('password.request'))->post(route('password.email'), ['email' => $verified->email]);
        $unverifiedResponse = $this->from(route('password.request'))->post(route('password.email'), ['email' => $unverified->email]);
        $unknownResponse = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'unknown@example.test']);

        $knownResponse->assertSessionHas('status', 'If an eligible account exists and recovery is enabled, instructions will be sent to its verified email address.');
        $unverifiedResponse->assertSessionHas('status', 'If an eligible account exists and recovery is enabled, instructions will be sent to its verified email address.');
        $unknownResponse->assertSessionHas('status', 'If an eligible account exists and recovery is enabled, instructions will be sent to its verified email address.');
        Notification::assertSentTo($verified, ResetPassword::class);
        Notification::assertNotSentTo($unverified, ResetPassword::class);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $unverified->email]);
    }

    public function test_password_reset_is_single_use_audited_and_revokes_the_existing_session(): void
    {
        $user = $this->verifiedUser();
        $user->forceFill(['active_session_id' => Str::random(40), 'remember_token' => Str::random(40)])->save();
        $oldPassword = 'Original local account password 2026!';
        $user->forceFill(['password' => Hash::make($oldPassword)])->save();
        $token = Password::broker()->createToken($user);
        $newPassword = 'Replacement local password phrase 2026!';
        $payload = ['email' => $user->email, 'password' => $newPassword, 'password_confirmation' => $newPassword];

        $this->post(route('password.update', $token), $payload)->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Password reset. Sign in with your new password.');

        $user->refresh();
        $this->assertTrue(Hash::check($newPassword, $user->password));
        $this->assertStringStartsWith('revoked:', $user->active_session_id);
        $this->assertNull($user->remember_token);
        $this->assertFalse(Password::broker()->tokenExists($user, $token));
        $this->assertSame(1, SecurityAuditEvent::query()->where('actor_key', (string) $user->id)
            ->where('action', SecurityAuditAction::CredentialPasswordReset->value)
            ->where('verification_method', 'email_reset_token')->count());

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update', $token), $payload)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
    }

    public function test_reset_token_older_than_thirty_minutes_is_rejected(): void
    {
        $user = $this->verifiedUser();
        $token = Password::broker()->createToken($user);
        DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subMinutes(31)]);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update', $token), [
                'email' => $user->email,
                'password' => 'Replacement local password phrase 2026!',
                'password_confirmation' => 'Replacement local password phrase 2026!',
            ])->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('Replacement local password phrase 2026!', $user->fresh()->password));
    }

    public function test_verified_administrator_can_use_the_same_self_service_reset(): void
    {
        $administrator = $this->verifiedUser([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);
        $token = Password::broker()->createToken($administrator);
        $password = 'Replacement adviser password phrase 2026!';

        $this->post(route('password.update', $token), [
            'email' => $administrator->email,
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check($password, $administrator->fresh()->password));
        $this->assertSame(1, SecurityAuditEvent::query()->where('actor_key', (string) $administrator->id)
            ->where('action', SecurityAuditAction::CredentialPasswordReset->value)->count());
    }

    public function test_mail_switch_off_suppresses_password_recovery_delivery(): void
    {
        $user = $this->verifiedUser();
        config(['password-recovery.enabled' => false]);

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertNotSentTo($user, ResetPassword::class);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_administrator_can_assist_unverified_admin_recovery_with_proof_and_session_revocation(): void
    {
        $actor = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
            'password' => Hash::make(self::ACTOR_PASSWORD),
        ]);
        $target = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_VP_EXTERNAL,
            'email_verified_at' => null,
        ]);
        $target->forceFill(['active_session_id' => Str::random(40)])->save();
        $newPassword = 'Temporary administrator password 2026!';

        $this->signIn($actor)->put(route('admin.accounts.password.reset', $target), [
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
            'actor_password' => self::ACTOR_PASSWORD,
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $target->refresh();
        $this->assertTrue(Hash::check($newPassword, $target->password));
        $this->assertStringStartsWith('revoked:', $target->active_session_id);
        $this->assertSame(1, SecurityAuditEvent::query()->where('actor_key', (string) $actor->id)
            ->where('resource_key', (string) $target->id)
            ->where('action', SecurityAuditAction::CredentialPasswordReset->value)
            ->where('verification_method', 'local_password')->count());
        Notification::assertNothingSent();
    }

    public function test_existing_member_account_password_recovery_also_revokes_the_target_session(): void
    {
        $actor = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
            'password' => Hash::make(self::ACTOR_PASSWORD),
        ]);
        $member = User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'email_verified_at' => null,
        ]);
        $member->forceFill(['active_session_id' => Str::random(40)])->save();
        $password = 'Temporary member password phrase 2026!';

        $this->signIn($actor)->put(route('admin.members.update', $member), [
            'name' => $member->name,
            'email' => $member->email,
            'password' => $password,
            'password_confirmation' => $password,
            'assignments_present' => '1',
            'assignments' => [],
            'actor_password' => self::ACTOR_PASSWORD,
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $member->refresh();
        $this->assertTrue(Hash::check($password, $member->password));
        $this->assertStringStartsWith('revoked:', $member->active_session_id);
        $this->assertSame(1, SecurityAuditEvent::query()->where('actor_key', (string) $actor->id)
            ->where('resource_key', (string) $member->id)
            ->where('action', SecurityAuditAction::CredentialPasswordChanged->value)->count());
    }
}
