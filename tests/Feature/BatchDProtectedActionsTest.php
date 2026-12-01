<?php

namespace Tests\Feature;

use App\Models\CommitteeWorkflowAuthority;
use App\Models\CouncilRosterEntry;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\Folder;
use App\Models\GuestDeliveryGrant;
use App\Models\GuestRequest;
use App\Models\SecurityAuditEvent;
use App\Models\User;
use App\Services\AccountSession;
use App\Services\FolderProvisioner;
use Illuminate\Cache\FileStore;
use Illuminate\Cache\Repository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/**
 * Functional mode uses only the existing locked, disposable PHPUnit runner and its exact
 * 3316 PHPUnit schema; the legacy Batch D arming path remains the default and is unchanged.
 * This mode does not claim per-case witness, grant-revocation, custody or append-only evidence.
 * DatabaseTruncation isolates each case without wrapping protected work in a transaction.
 */
#[Group('batch-d-prepared')]
final class BatchDProtectedActionsTest extends TestCase
{
    use DatabaseTruncation;

    private const ACTOR_PASSWORD = 'Synthetic Actor Verification 42!';

    private const TARGET_PASSWORD = 'Synthetic Target Verification 73!';

    private const ORIGIN = '019a52bc-0000-7000-8000-000000000001';

    private string $actorKey;

    public function createApplication(): Application
    {
        $functional = getenv('UIM_QA_BATCHD_FUNCTIONAL');
        if ($functional !== false) {
            if ($functional !== '1') {
                throw new RuntimeException('Invalid Batch D functional acceptance mode.');
            }
            $this->assertFunctionalAcceptanceRunner();

            return parent::createApplication();
        }

        // D-1: the reviewed 3316 arming path. It still refuses unless the reviewed runner supplied exactly
        // one approved, running case with its private runtime, verified ledger head and inherited locks.
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-arming.php';

        return \Qa3316BatchDArming::application();
    }

    private function assertFunctionalAcceptanceRunner(): void
    {
        $keys = [
            'APP_ENV', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME',
            'DB_PASSWORD', 'DB_URL', 'DB_SOCKET', 'DATABASE_URL', 'UIM_QA_PHPUNIT_DB',
            'UIM_QA_PHPUNIT_USERNAME', 'UIM_TEST_DISPOSABLE_DB', 'UIM_QA_ROLE', 'UIM_QA_PORT',
            'UIM_QA_EXPECTED_PORT', 'UIM_QA_EXPECTED_CURRENT_USER', 'UIM_QA_ALLOW_MIGRATIONS',
            'UIM_QA_ALLOW_TESTS', 'UIM_QA_SERVER_UUID', 'UIM_QA_MYSQL_VERSION', 'UIM_QA_LOCK_FD',
            'UIM_QA_INSTANCE_LOCK_FD', 'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET',
            'UIM_QA_BATCHD_FUNCTIONAL', 'UIM_EMAIL_NOTIFICATIONS_ENABLED', 'MAIL_MAILER',
            'SESSION_DRIVER', 'CACHE_STORE',
        ];
        $process = [];
        foreach ($keys as $key) {
            $value = getenv($key);
            $process[$key] = $value === false ? false : $value;
        }

        $failures = self::functionalRunnerContextFailures(
            $process,
            array_intersect_key($_ENV, array_flip($keys)),
            array_intersect_key($_SERVER, array_flip($keys)),
            self::openDescriptorNumbers(),
            true,
            true,
        );
        if ($failures !== []) {
            throw new RuntimeException('Batch D functional context mismatch: '.implode(', ', $failures));
        }
    }

    /**
     * @param  array<string, string|false>  $process
     * @param  array<string, mixed>  $phpEnv
     * @param  array<string, mixed>  $server
     * @param  list<int>  $openDescriptors
     * @return list<string> Names only; never include credentials or environment values.
     */
    public static function functionalRunnerContextFailures(
        array $process,
        array $phpEnv,
        array $server,
        array $openDescriptors,
        bool $requireMigrationOptIn = true,
        bool $requireFunctionalMode = true,
    ): array {
        $required = [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3316',
            'DB_DATABASE' => 'test_uim_qa3316_phpunit', 'UIM_QA_PHPUNIT_DB' => 'test_uim_qa3316_phpunit',
            'UIM_TEST_DISPOSABLE_DB' => 'test_uim_qa3316_phpunit', 'UIM_QA_ROLE' => 'phpunit', 'UIM_QA_PORT' => '3316',
            'UIM_QA_EXPECTED_PORT' => '3316', 'UIM_QA_ALLOW_TESTS' => '1',
            'MAIL_MAILER' => 'array', 'UIM_EMAIL_NOTIFICATIONS_ENABLED' => 'false',
            'UIM_QA_MYSQL_VERSION' => '8.0.45', 'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array',
        ];
        if ($requireFunctionalMode) {
            $required['UIM_QA_BATCHD_FUNCTIONAL'] = '1';
        }
        $failures = [];
        foreach ($required as $key => $expected) {
            if (($process[$key] ?? false) !== $expected) {
                $failures[] = 'getenv:'.$key;
            }
            foreach (['$_ENV' => $phpEnv, '$_SERVER' => $server] as $source => $values) {
                if (array_key_exists($key, $values) && $values[$key] !== $expected) {
                    $failures[] = $source.'.'.$key;
                }
            }
        }
        if ($requireMigrationOptIn && ($process['UIM_QA_ALLOW_MIGRATIONS'] ?? false) !== '1') {
            $failures[] = 'getenv:UIM_QA_ALLOW_MIGRATIONS';
        }

        $username = $process['UIM_QA_PHPUNIT_USERNAME'] ?? false;
        if (! is_string($username) || $username === '') {
            $failures[] = 'getenv:UIM_QA_PHPUNIT_USERNAME';
        }
        if (($process['DB_USERNAME'] ?? false) !== $username) {
            $failures[] = 'getenv:DB_USERNAME';
        }
        if (! is_string($username) || ($process['UIM_QA_EXPECTED_CURRENT_USER'] ?? false) !== $username.'@%') {
            $failures[] = 'getenv:UIM_QA_EXPECTED_CURRENT_USER';
        }
        if (($process['DB_PASSWORD'] ?? false) === false || ($process['DB_PASSWORD'] ?? '') === '') {
            $failures[] = 'getenv:DB_PASSWORD';
        }
        if (($process['UIM_QA_SERVER_UUID'] ?? false) === false || ($process['UIM_QA_SERVER_UUID'] ?? '') === '') {
            $failures[] = 'getenv:UIM_QA_SERVER_UUID';
        }
        $emptyAllowed = ['DATABASE_URL', 'DB_URL', 'DB_SOCKET', 'UIM_TEST_EXISTING_SCHEMA', 'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET'];
        foreach (['$_ENV' => $phpEnv, '$_SERVER' => $server] as $source => $values) {
            foreach ($values as $key => $value) {
                if (in_array($key, $emptyAllowed, true) && in_array($value, [false, '', null], true)) {
                    continue;
                }
                if (array_key_exists($key, $process) && $value !== $process[$key]) {
                    $failures[] = $source.'.'.$key;
                }
            }
            foreach (['UIM_QA_PHPUNIT_USERNAME', 'DB_USERNAME', 'UIM_QA_EXPECTED_CURRENT_USER', 'DB_PASSWORD',
                'UIM_QA_SERVER_UUID', 'UIM_QA_LOCK_FD', 'UIM_QA_INSTANCE_LOCK_FD'] as $key) {
                if (array_key_exists($key, $values) && $values[$key] !== ($process[$key] ?? false)) {
                    $failures[] = $source.'.'.$key;
                }
            }
        }

        foreach (['getenv' => $process, '$_ENV' => $phpEnv, '$_SERVER' => $server] as $source => $values) {
            $auditNonReset = $values['UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET'] ?? false;
            if ($auditNonReset !== false && $auditNonReset !== '' && $auditNonReset !== null) {
                $failures[] = $source.':UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET';
            }
            foreach (['DATABASE_URL', 'DB_URL', 'DB_SOCKET', 'UIM_TEST_EXISTING_SCHEMA'] as $key) {
                $value = $values[$key] ?? false;
                if ($value !== false && $value !== '' && $value !== null) {
                    $failures[] = $source.':'.$key;
                }
            }
        }
        foreach (['UIM_QA_LOCK_FD', 'UIM_QA_INSTANCE_LOCK_FD'] as $key) {
            $fd = $process[$key] ?? false;
            if (! is_string($fd) || ! preg_match('/\A[1-9][0-9]*\z/', $fd)) {
                $failures[] = 'getenv:'.$key;
            } elseif (! in_array((int) $fd, $openDescriptors, true)) {
                $failures[] = 'inherited-descriptor:'.$key;
            }
        }

        return array_values(array_unique($failures));
    }

    /** @return list<int> */
    private static function openDescriptorNumbers(): array
    {
        return array_values(array_filter(array_map(
            static fn (string $path): int => (int) basename($path),
            glob('/proc/self/fd/[0-9]*') ?: [],
        ), static fn (int $fd): bool => $fd >= 3));
    }

    protected function setUp(): void
    {
        parent::setUp();
        // Synthetic per-test fixtures for either the functional or legacy armed path.
        config(['security-audit.origin_uuid' => self::ORIGIN, 'app.debug' => false]);
        Http::preventStrayRequests();
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 200)]);
        Storage::fake('public');
        Storage::fake('documents');
        FolderProvisioner::ensureAll();
        config(['email-notifications.enabled' => false, 'mail.default' => 'array']);
        $directory = $this->app->storagePath('framework/testing/batch-d-'.bin2hex(random_bytes(8)));
        (new Filesystem)->makeDirectory($directory, 0700, true);
        $this->app->instance('cache.store', new Repository(new FileStore(new Filesystem, $directory)));
        $this->beforeApplicationDestroyed(fn () => (new Filesystem)->deleteDirectory($directory));
        // Laravel ordinarily bypasses CSRF in tests. This subclass disables only
        // that test bypass; origin/token logic and web middleware stay enabled.
        $this->app->bind(PreventRequestForgery::class, BatchDRealCsrf::class);
    }

    private function actor(string $role = 'admin', bool $googleOnly = false): User
    {
        $actor = $this->auditUser(['role' => $role, 'admin_role' => null, 'admin_position' => null,
            'password' => $googleOnly ? null : Hash::make(self::ACTOR_PASSWORD), 'google_id' => null]);
        $this->actorKey = (string) $actor->id;
        if ($googleOnly) {
            $actor->forceFill(['google_id' => 'synthetic-batch-d-'.$actor->id])->save();
        }
        $this->withSession(['_token' => 'synthetic-batch-d-csrf']);
        $this->bindActorToTestSession($actor);
        $this->actingAs($actor);

        return $actor;
    }

    private function target(): User
    {
        return $this->auditUser(['role' => 'member', 'admin_role' => null, 'admin_position' => null,
            'committee_key' => 'cfim', 'position' => 'Member', 'password' => Hash::make(self::TARGET_PASSWORD)]);
    }

    private function signIn(User $user): void
    {
        $this->actorKey = (string) $user->id;
        $this->withSession(['_token' => 'synthetic-batch-d-csrf']);
        $this->bindActorToTestSession($user);
        $this->actingAs($user);
    }

    private function bindActorToTestSession(User $user): void
    {
        $sessionId = $this->app['session']->driver()->getId();
        $this->withCookie(config('session.cookie'), $sessionId);
        $user->forceFill(['active_session_id' => $sessionId])->save();
    }

    private function member(string $committee, string $position = 'Member'): User
    {
        $user = $this->auditUser(['role' => 'member', 'committee_key' => $committee, 'position' => $position,
            'password' => Hash::make(self::ACTOR_PASSWORD)]);
        $user->committeeAssignments()->create(['committee_key' => $committee, 'position' => $position, 'active' => true]);

        return $user;
    }

    private function administrator(?string $role = null, ?string $position = null): User
    {
        return $this->auditUser(['role' => 'admin', 'admin_role' => $role, 'admin_position' => $position,
            'password' => Hash::make(self::TARGET_PASSWORD)]);
    }

    private function guestRequest(string $committee): GuestRequest
    {
        return GuestRequest::create([
            'form_id' => 'synthetic-batch-d-form',
            'google_response_id' => 'synthetic-batch-d-'.Str::uuid(),
            'committee_key' => $committee,
            'requester_name' => 'Synthetic Batch D Guest',
            'requester_email' => 'guest-'.Str::uuid().'@example.invalid',
            'request_type' => 'Document request',
            'details' => 'Synthetic Batch D guest request fixture.',
            'submitted_at' => now(),
            'raw_payload' => ['synthetic' => true],
            'status' => GuestRequest::APPROVED,
        ]);
    }

    private function csrf(array $input = []): array
    {
        return ['_token' => 'synthetic-batch-d-csrf'] + $input;
    }

    private function events(): Builder
    {
        // Append-only tests must not delete prior evidence or assume an empty ledger.
        return SecurityAuditEvent::query()->where('actor_key', $this->actorKey);
    }

    private function edit(User $target, array $changes = []): array
    {
        return array_replace(['name' => $target->name, 'email' => $target->email, 'assignments_present' => '1',
            'assignments' => [['committee_key' => 'cfim', 'position_preset' => 'Member']]], $changes);
    }

    #[DataProvider('rejectedProofs')]
    public function test_assignment_removal_rejects_invalid_actor_proof_without_mutation(mixed $proof): void
    {
        $actor = $this->actor();
        $target = $this->target();
        $target->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Member', 'active' => true]);
        $this->from('/admin/members')->put(route('admin.members.update', $target), $this->csrf($this->edit($target, [
            'assignments' => [], 'actor_password' => $proof,
        ])))->assertRedirect('/admin/members')->assertSessionHasErrors('actor_password')->assertSessionMissing('_old_input.actor_password');
        $this->assertTrue($target->committeeAssignments()->firstOrFail()->active);
        $denial = $this->events()->where('action', 'membership.changed')->latest('id')->firstOrFail();
        $this->assertSame('denied', $denial->outcome->value);
        $this->assertNull($denial->before_state);
        $this->assertNull($denial->after_state);
        $this->assertSame(0, $this->events()->where('outcome', 'success')->count());
    }

    public static function rejectedProofs(): array
    {
        return ['missing' => [null], 'wrong' => ['synthetic-wrong'], 'target-not-actor' => [self::TARGET_PASSWORD]];
    }

    public function test_remove_all_commits_a_single_attributed_membership_audit_and_repeat_reverifies(): void
    {
        $actor = $this->actor();
        $target = $this->target();
        $target->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Member', 'active' => true]);
        $payload = $this->csrf($this->edit($target, ['assignments' => [], 'actor_password' => self::ACTOR_PASSWORD]));
        $this->put(route('admin.members.update', $target), $payload)->assertRedirect(route('admin.members'));
        $this->assertFalse($target->committeeAssignments()->firstOrFail()->active);
        $this->assertNull($target->fresh()->committee_key);
        $event = $this->events()->where('action', 'membership.changed')->where('outcome', 'success')->sole();
        $this->assertSame((string) $actor->id, $event->actor_key);
        $this->assertSame((string) $target->id, $event->resource_key);
        $this->assertSame([], $event->after_state['assignments']);
        // This is now a persisted N no-op, not a reusable verification session.
        $this->put(route('admin.members.update', $target), $this->csrf($this->edit($target, ['assignments' => []])))->assertRedirect(route('admin.members'));
        $this->assertSame(1, $this->events()->where('outcome', 'success')->count());
        // A genuinely different protected delta with no new proof must reject.
        $this->put(route('admin.members.update', $target), $this->csrf($this->edit($target)))->assertSessionHasErrors('actor_password');
        $this->assertFalse($target->committeeAssignments()->firstOrFail()->active);
    }

    public function test_google_only_actor_can_save_name_only_but_cannot_change_sign_in_email(): void
    {
        $actor = $this->actor('member', true);
        $this->put(route('member.profile.update'), $this->csrf(['name' => 'Synthetic renamed member', 'email' => $actor->email]))->assertSessionHasNoErrors();
        $this->assertSame('Synthetic renamed member', $actor->fresh()->name);
        $this->put(route('member.profile.update'), $this->csrf(['name' => $actor->fresh()->name, 'email' => 'changed-batch-d@example.invalid', 'actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasErrors('actor_password');
        $this->assertSame($actor->email, $actor->fresh()->email);
        $this->assertSame(0, $this->events()->where('outcome', 'success')->count());
    }

    public function test_policy_denial_is_null_target_and_correct_password_cannot_override_it(): void
    {
        $actor = $this->actor('member');
        $target = $this->target();
        $this->delete(route('admin.members.destroy', $target), $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertForbidden();
        $this->assertNotNull($target->fresh());
        $event = $this->events()->where('reason_code', 'policy_denied')->sole();
        $this->assertNull($event->resource_key);
        $this->assertSame('not_attempted', $event->verification);
    }

    public function test_missing_csrf_rejects_before_a_protected_account_mutation(): void
    {
        $this->actor();
        $target = $this->target();
        $this->delete(route('admin.members.destroy', $target), ['actor_password' => self::ACTOR_PASSWORD])->assertStatus(419);
        $this->assertNotNull($target->fresh());
        $this->assertSame(0, $this->events()->where('outcome', 'success')->count());
        $this->assertSame(0, $this->events()->count());
    }

    public function test_required_audit_failure_rolls_back_member_and_preserves_both_prior_access_and_photo(): void
    {
        $this->actor();
        $target = $this->target();
        Storage::disk('public')->put('uim/profiles/before.png', 'synthetic original');
        $target->forceFill(['photo_path' => '/storage/uim/profiles/before.png'])->save();
        $target->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Member', 'active' => true]);
        // Fail the sink after business writes, including later observation attempts.
        // The protected mutation must roll back even when denial logging also fails.
        $this->app['db']->connection()->beforeExecuting(function ($query): void {
            if (str_starts_with(strtolower(ltrim($query)), 'insert into `security_audit_events`')) {
                throw new RuntimeException('Synthetic audit sink outage');
            }
        });
        $this->put(route('admin.members.update', $target), $this->csrf($this->edit($target, [
            'name' => 'Must roll back', 'assignments' => [], 'photo' => UploadedFile::fake()->image('replacement.png'), 'actor_password' => self::ACTOR_PASSWORD,
        ])))->assertStatus(503);
        $this->assertNotSame('Must roll back', $target->fresh()->name);
        $this->assertSame('/storage/uim/profiles/before.png', $target->fresh()->photo_path);
        $this->assertTrue($target->committeeAssignments()->firstOrFail()->active);
        Storage::disk('public')->assertExists('uim/profiles/before.png');
        $this->assertSame(['uim/profiles/before.png'], Storage::disk('public')->allFiles('uim/profiles'));
        $this->assertSame(0, $this->events()->count());
    }

    public function test_successful_photo_replacement_commits_pointer_before_cleanup_and_records_causation(): void
    {
        $actor = $this->actor('member');
        Storage::disk('public')->put('uim/profiles/before.png', 'synthetic original');
        $actor->forceFill(['photo_path' => '/storage/uim/profiles/before.png'])->save();
        $this->post(route('member.profile.photo.update'), $this->csrf(['photo' => UploadedFile::fake()->image('replacement.png'), 'actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $this->assertNotSame('/storage/uim/profiles/before.png', $actor->fresh()->photo_path);
        Storage::disk('public')->assertMissing('uim/profiles/before.png');
        $intent = $this->events()->where('action', 'profile_media.changed')->where('outcome', 'success')->sole();
        $effect = $this->events()->where('action', 'effect.completed')->sole();
        $this->assertSame($intent->event_uuid, $effect->causation_event_uuid);
        $this->assertSame($intent->operation_uuid, $effect->operation_uuid);
    }

    public function test_password_change_uses_current_actor_credential_and_never_flashes_it(): void
    {
        $actor = $this->actor('member');
        $this->put(route('member.profile.password.update'), $this->csrf([
            'current_password' => self::ACTOR_PASSWORD, 'password' => 'Synthetic Replacement Credential 2026!', 'password_confirmation' => 'Synthetic Replacement Credential 2026!',
        ]))->assertSessionHasNoErrors()->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.password');
        $this->assertTrue(Hash::check('Synthetic Replacement Credential 2026!', $actor->fresh()->password));
        $event = $this->events()->where('action', 'credential.password_changed')->sole();
        $this->assertSame(['changed' => true, 'credential_kind' => 'local'], $event->after_state);
    }

    public function test_old_photo_cleanup_failure_keeps_committed_replacement_and_records_failed_effect(): void
    {
        $actor = $this->actor('member');
        $original = Storage::disk('public');
        $original->put('uim/profiles/before.png', 'synthetic original');
        $actor->forceFill(['photo_path' => '/storage/uim/profiles/before.png'])->save();
        $disk = $this->createMock(FilesystemAdapter::class);
        $disk->method('url')->willReturnCallback(fn (...$arguments) => $original->url(...$arguments));
        $disk->method('exists')->willReturnCallback(fn (...$arguments) => $original->exists(...$arguments));
        $disk->method('putFileAs')->willReturnCallback(fn (...$arguments) => $original->putFileAs(...$arguments));
        $disk->method('delete')->willReturn(false);
        Storage::set('public', $disk);
        $this->post(route('member.profile.photo.update'), $this->csrf([
            'photo' => UploadedFile::fake()->image('replacement.png'), 'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasNoErrors()->assertSessionHas('status', fn ($status) => str_contains($status, 'do not repeat'));
        $this->assertNotSame('/storage/uim/profiles/before.png', $actor->fresh()->photo_path);
        $original->assertExists('uim/profiles/before.png');
        $this->assertCount(2, $original->allFiles('uim/profiles'));
        $intent = $this->events()->where('action', 'profile_media.changed')->where('outcome', 'success')->sole();
        $failure = $this->events()->where('action', 'effect.failed')->sole();
        $this->assertSame($intent->event_uuid, $failure->causation_event_uuid);
        $this->assertSame('external_effect', $failure->phase);
    }

    public function test_account_deletion_retains_stable_attribution_without_live_user_foreign_key(): void
    {
        $actor = $this->actor();
        $target = $this->target();
        $key = (string) $target->id;
        $this->delete(route('admin.members.destroy', $target), $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertRedirect(route('admin.members'));
        $this->assertNull($target->fresh());
        $event = $this->events()->where('action', 'account.deleted')->where('outcome', 'success')->sole();
        $this->assertSame((string) $actor->id, $event->actor_key);
        $this->assertSame($key, $event->resource_key);
        $this->assertTrue($event->after_state['deleted']);
    }

    public function test_existing_roster_deactivation_requires_proof_but_name_edit_does_not(): void
    {
        $this->actor();
        $entry = CouncilRosterEntry::create(['name' => 'Synthetic roster', 'email' => 'roster-'.Str::uuid().'@example.invalid', 'committee_key' => 'cfim', 'active' => true]);
        $input = ['name' => 'Synthetic roster renamed', 'email' => $entry->email, 'committee_key' => 'cfim', 'active' => '1'];
        $this->post(route('council-roster.store'), $this->csrf($input))->assertSessionHasNoErrors();
        $this->assertSame('Synthetic roster renamed', $entry->fresh()->name);
        $input['active'] = '0';
        $this->post(route('council-roster.store'), $this->csrf($input))->assertSessionHasErrors('actor_password');
        $this->assertTrue($entry->fresh()->active);
        $this->post(route('council-roster.store'), $this->csrf($input + ['actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $this->assertFalse($entry->fresh()->active);
        $event = $this->events()->where('action', 'roster.deactivated')->where('outcome', 'success')->sole();
        $this->assertSame((string) $entry->id, $event->resource_key);
    }

    public function test_revoked_session_does_not_resume_when_a_stale_cached_session_id_exists(): void
    {
        $actor = $this->actor('member');
        $session = $actor->active_session_id;
        AccountSession::revoke($actor);
        $this->app['cache']->forever('auth.active-session:'.$actor->id, $session);
        $this->get(route('member.profile'))->assertRedirect(route('login'));
        $this->assertSame(0, $this->events()->count());
    }

    public function test_personal_folder_deletion_is_policy_checked_password_checked_and_audited(): void
    {
        $actor = $this->actor('member');
        $folder = Folder::create(['scope' => Folder::SCOPE_PERSONAL, 'owner_id' => $actor->id, 'root_owner_key' => $actor->id,
            'name' => 'Synthetic Batch D folder', 'name_normalized' => 'synthetic batch d folder', 'depth' => 0, 'created_by' => $actor->id]);
        $this->delete(route('member.folders.destroy', $folder), $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $this->assertNull($folder->fresh());
        $event = $this->events()->where('action', 'folder.deleted')->sole();
        $this->assertSame((string) $folder->id, $event->resource_key);
        $this->assertSame((string) $actor->id, $event->actor_key);
    }

    #[DataProvider('protectedRoutes')]
    public function test_guest_submission_cannot_enter_any_protected_handler(string $method, string $url): void
    {
        $this->withSession(['_token' => 'synthetic-batch-d-csrf']);
        $before = SecurityAuditEvent::query()->count();
        $this->call($method, $url, $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertRedirect(route('login'));
        $this->assertSame($before, SecurityAuditEvent::query()->count());
    }

    public function test_council_shared_grant_create_modify_no_op_and_revoke_obey_persisted_deltas(): void
    {
        $actor = $this->actor();
        $recipient = $this->target();
        // Fixture root only; creating the shared root is not the unresolved new-share endpoint.
        $root = FolderProvisioner::ensureSharedRoot($actor);
        $input = ['subject_type' => 'user', 'subject' => (string) $recipient->id, 'can_manage' => '1'];
        $this->post(route('admin.folders.grants.store', $root), $this->csrf($input))->assertSessionHasErrors('actor_password');
        $this->assertFalse($root->grants()->where('user_id', $recipient->id)->exists());
        $this->post(route('admin.folders.grants.store', $root), $this->csrf($input + ['actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $grant = $root->grants()->where('user_id', $recipient->id)->sole();
        $this->assertTrue($grant->can_manage);
        $this->post(route('admin.folders.grants.store', $root), $this->csrf($input))->assertSessionHasNoErrors();
        $this->assertSame(1, $this->events()->where('action', 'folder_grant.changed')->where('outcome', 'success')->count());
        $input['can_manage'] = '0';
        $this->post(route('admin.folders.grants.store', $root), $this->csrf($input))->assertSessionHasErrors('actor_password');
        $this->assertTrue($grant->fresh()->can_manage);
        $this->post(route('admin.folders.grants.store', $root), $this->csrf($input + ['actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $this->assertFalse($grant->fresh()->can_manage);
        $this->delete(route('admin.folders.grants.destroy', [$root, $grant]), $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $this->assertNull($grant->fresh());
        $this->assertSame(1, $this->events()->where('action', 'folder_grant.revoked')->where('outcome', 'success')->count());
    }

    private function document(User $uploader, string $committee = 'cfim'): Document
    {
        $path = 'synthetic-batch-d/'.Str::uuid().'.pdf';
        $bytes = '%PDF synthetic Batch D fixture, not an upload-validation sample';
        Storage::disk('documents')->put($path, $bytes);
        $document = Document::create(['committee_key' => $committee, 'uploaded_by' => $uploader->id,
            'title' => 'Synthetic Batch D document', 'original_name' => 'synthetic.pdf',
            'stored_path' => $path, 'mime_type' => 'application/pdf', 'size' => strlen($bytes),
            'hash' => hash('sha256', $bytes), 'status' => 'approved', 'restricted' => false]);
        $document->versions()->create(['version_number' => 1, 'original_name' => $document->original_name,
            'stored_path' => $path, 'mime_type' => $document->mime_type, 'size' => $document->size,
            'hash' => $document->hash, 'uploaded_by' => $uploader->id, 'approved_by' => $uploader->id, 'approved_at' => now()]);

        return $document;
    }

    #[DataProvider('archiveFamilies')]
    public function test_document_archive_retains_private_bytes_versions_and_history(string $family): void
    {
        $actor = $this->actor($family === 'admin' ? 'admin' : 'member');
        $actor->forceFill(['committee_key' => 'cfim', 'position' => 'Member'])->save();
        $actor->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Member', 'active' => true]);
        $this->withSession(['uim.active_committee' => 'cfim']);
        $document = $this->document($actor);
        $this->delete(route($family.'.documents.destroy', $document), $this->csrf())->assertSessionHasErrors('actor_password');
        $this->assertFalse($document->fresh()->trashed());
        $this->delete(route($family.'.documents.destroy', $document), $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $archived = Document::withTrashed()->findOrFail($document->id);
        $this->assertTrue($archived->trashed());
        $this->assertSame(1, $archived->versions()->count());
        Storage::disk('documents')->assertExists($archived->stored_path);
        $this->assertTrue($archived->activities()->where('action', 'archived')->exists());
        $event = $this->events()->where('action', 'document.archived')->where('outcome', 'success')->sole();
        $this->assertSame((string) $document->id, $event->resource_key);
    }

    public static function archiveFamilies(): array
    {
        return ['member archive' => ['member'], 'admin archive' => ['admin']];
    }

    public function test_existing_document_share_expiry_and_revocation_require_proof_without_changing_binary(): void
    {
        $actor = $this->actor();
        $document = $this->document($actor);
        // A direct fixture is not an authorization of the unresolved new-share endpoint.
        $share = $document->shares()->create(['document_version_id' => $document->versions()->sole()->id,
            'committee_key' => 'chear', 'shared_by' => $actor->id, 'source' => 'admin', 'expires_at' => now()->addDays(2)]);
        $this->post(route('admin.documents.shares.extend', [$document, 'chear']), $this->csrf(['no_expiry' => '1']))->assertSessionHasErrors('actor_password');
        $this->assertNotNull($share->fresh()->expires_at);
        $this->post(route('admin.documents.shares.extend', [$document, 'chear']), $this->csrf(['no_expiry' => '1', 'actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $this->assertNull($share->fresh()->expires_at);
        $this->post(route('admin.documents.shares.extend', [$document, 'chear']), $this->csrf(['no_expiry' => '1']))->assertSessionHasNoErrors();
        $this->assertSame(1, $this->events()->where('action', 'document_grant.changed')->where('outcome', 'success')->count());
        $this->delete(route('admin.documents.shares.destroy', [$document, 'chear']), $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $this->assertNull($share->fresh());
        Storage::disk('documents')->assertExists($document->stored_path);
        $this->assertSame(1, $this->events()->where('action', 'document_grant.revoked')->where('outcome', 'success')->count());
    }

    public function test_administrator_scope_enforces_last_adviser_and_position_uniqueness_before_proof(): void
    {
        $this->actor();
        $adviser = $this->administrator(User::ADMIN_ROLE_ADVISER);
        $president = $this->administrator(User::ADMIN_ROLE_EXECUTIVE, User::ADMIN_POSITION_PRESIDENT);
        $target = $this->administrator();

        // The sole Adviser cannot be demoted. Use a vacant executive position so
        // the position-uniqueness guard does not mask the last-Adviser guard.
        $this->put(route('admin.administrators.scope.update', $adviser), $this->csrf([
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_VP_INTERNAL,
            'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasErrors('admin_role');
        $this->assertSame(User::ADMIN_ROLE_ADVISER, $adviser->fresh()->admin_role);

        // A second Adviser is refused before any proof is evaluated.
        $this->put(route('admin.administrators.scope.update', $target), $this->csrf([
            'admin_role' => User::ADMIN_ROLE_ADVISER, 'admin_position' => null, 'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasErrors('admin_role');
        $this->assertNull($target->fresh()->admin_role);

        // Executive positions are unique.
        $this->put(route('admin.administrators.scope.update', $target), $this->csrf([
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_PRESIDENT,
            'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasErrors('admin_position');
        $this->assertNull($target->fresh()->admin_role);

        // A real delta requires current-actor proof and commits exactly once.
        $this->put(route('admin.administrators.scope.update', $target), $this->csrf([
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_VP_INTERNAL,
        ]))->assertSessionHasErrors('actor_password');
        $this->assertNull($target->fresh()->admin_role);

        $this->put(route('admin.administrators.scope.update', $target), $this->csrf([
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_VP_INTERNAL,
            'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(User::ADMIN_ROLE_EXECUTIVE, $target->fresh()->admin_role);
        $this->assertSame(User::ADMIN_POSITION_VP_INTERNAL, $target->fresh()->admin_position);
        $this->assertSame(1, $this->events()->where('action', 'administrator.scope_changed')->where('outcome', 'success')->count());

        // Repeating the persisted value revokes the session without requiring or reusing proof.
        $this->put(route('admin.administrators.scope.update', $target), $this->csrf([
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_VP_INTERNAL,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(1, $this->events()->where('action', 'administrator.scope_changed')->where('outcome', 'success')->count());

        // A later delta still needs a fresh proof.
        $this->put(route('admin.administrators.scope.update', $target), $this->csrf([
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_VP_EXTERNAL,
        ]))->assertSessionHasErrors('actor_password');
        $this->assertSame(User::ADMIN_POSITION_VP_INTERNAL, $target->fresh()->admin_position);
    }

    public function test_workflow_authority_eligibility_and_persisted_delta_require_fresh_proof(): void
    {
        $actor = $this->actor();
        $actor->forceFill(['admin_role' => User::ADMIN_ROLE_ADVISER, 'admin_position' => null])->save();
        $reviewer = $this->member('cads', 'Project Head');
        $replacement = $this->member('cads', 'Project Head');
        $approver = $this->member('cads', 'Facilitating Officer');
        $ordinary = $this->member('cads', 'Member');
        $crossCommittee = $this->member('chear', 'Project Head');
        $before = CommitteeWorkflowAuthority::query()->count();

        // Ineligible and cross-committee identities are rejected before any write.
        $this->put(route('admin.committee-workflow-authorities.update'), $this->csrf([
            'committee_key' => 'cads', 'reviewer_ids' => [$ordinary->id], 'approver_ids' => [$crossCommittee->id],
            'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasErrors(['reviewer_ids.0', 'approver_ids.0']);
        $this->assertSame($before, CommitteeWorkflowAuthority::query()->count());

        $this->put(route('admin.committee-workflow-authorities.update'), $this->csrf([
            'committee_key' => 'cads', 'reviewer_ids' => [$reviewer->id], 'approver_ids' => [$approver->id],
            'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasNoErrors();
        $this->assertSame($before + 2, CommitteeWorkflowAuthority::query()->count());
        $this->assertSame(2, $this->events()->where('action', 'workflow_authority.changed')->where('outcome', 'success')->count());

        // A persisted no-op needs no proof and creates no second event.
        $this->put(route('admin.committee-workflow-authorities.update'), $this->csrf([
            'committee_key' => 'cads', 'reviewer_ids' => [$reviewer->id], 'approver_ids' => [$approver->id],
        ]))->assertSessionHasNoErrors();
        $this->assertSame(2, $this->events()->where('action', 'workflow_authority.changed')->where('outcome', 'success')->count());

        // Replacing the reviewer is a real persisted delta and needs fresh proof.
        $this->put(route('admin.committee-workflow-authorities.update'), $this->csrf([
            'committee_key' => 'cads', 'reviewer_ids' => [$replacement->id], 'approver_ids' => [$approver->id],
        ]))->assertSessionHasErrors('actor_password');
        $this->assertTrue(CommitteeWorkflowAuthority::query()->where('committee_key', 'cads')
            ->where('stage', CommitteeWorkflowAuthority::STAGE_REVIEW)->where('user_id', $reviewer->id)->where('active', true)->exists());

        $this->put(route('admin.committee-workflow-authorities.update'), $this->csrf([
            'committee_key' => 'cads', 'reviewer_ids' => [$replacement->id], 'approver_ids' => [$approver->id],
            'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(3, $this->events()->where('action', 'workflow_authority.changed')->where('outcome', 'success')->count());
        $this->assertTrue(CommitteeWorkflowAuthority::query()->where('committee_key', 'cads')
            ->where('stage', CommitteeWorkflowAuthority::STAGE_REVIEW)->where('user_id', $replacement->id)->where('active', true)->exists());
        $this->assertFalse(CommitteeWorkflowAuthority::query()->where('committee_key', 'cads')
            ->where('stage', CommitteeWorkflowAuthority::STAGE_REVIEW)->where('user_id', $reviewer->id)->where('active', true)->exists());
    }

    public function test_existing_direct_share_revocation_is_bound_to_the_document_and_requires_proof(): void
    {
        $actor = $this->actor();
        $recipient = $this->target();
        $document = $this->document($actor);
        $share = $document->shares()->create([
            'document_version_id' => $document->versions()->sole()->id, 'committee_key' => null,
            'recipient_user_id' => $recipient->id, 'shared_by' => $actor->id, 'source' => DocumentShare::SOURCE_ADMIN,
            'expires_at' => now()->addDay(),
        ]);
        $before = $share->fresh()->getAttributes();

        $this->delete(route('admin.documents.shares.user.destroy', [$document, $recipient]), $this->csrf())->assertSessionHasErrors('actor_password');
        $this->assertSame($before, $share->fresh()->getAttributes());

        $this->delete(route('admin.documents.shares.user.destroy', [$document, $recipient]), $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertSessionHasNoErrors();
        $this->assertNull($share->fresh());
        Storage::disk('documents')->assertExists($document->stored_path);
        $event = $this->events()->where('action', 'document_grant.revoked')->where('outcome', 'success')->sole();
        $this->assertSame((string) $share->id, $event->resource_key);
        $activity = $document->activities()->where('action', 'unshared')->latest('id')->firstOrFail();
        $this->assertSame($recipient->id, $activity->meta['to_user_id']);
    }

    public function test_request_grant_management_is_bound_to_its_request_and_requires_proof(): void
    {
        $this->actor(); // Fixture actor only; the grant manager is a chear member below.
        $requester = $this->member('cfim', 'Member');
        $approver = $this->member('chear', 'Facilitating Officer');
        $competingApprover = $this->member('chear', 'Facilitating Officer');
        $document = $this->document($approver, 'chear');
        $version = $document->versions()->sole();
        $request = $this->requestFor($requester, $approver, 'Synthetic Batch D request');
        $other = $this->requestFor($requester, $approver, 'Synthetic Batch D other request');
        $share = $document->shares()->create([
            'document_version_id' => $version->id, 'committee_key' => 'cfim', 'request_id' => $request->id,
            'shared_by' => $approver->id, 'source' => DocumentShare::SOURCE_REQUEST, 'expires_at' => now()->addDays(2),
        ]);

        $this->signIn($approver);
        $expiry = $share->fresh()->expires_at->toIso8601String();

        $this->post(route('member.requests.grants', [$request, $share]), $this->csrf(['action' => 'extend', 'days' => 7]))->assertSessionHasErrors('actor_password');
        $this->assertSame($expiry, $share->fresh()->expires_at->toIso8601String());

        // A share bound to another request is not observable through this parent.
        $this->post(route('member.requests.grants', [$other, $share]), $this->csrf([
            'action' => 'extend', 'days' => 7, 'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertNotFound();
        $this->assertSame($expiry, $share->fresh()->expires_at->toIso8601String());

        $this->post(route('member.requests.grants', [$request, $share]), $this->csrf([
            'action' => 'extend', 'days' => 7, 'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasNoErrors();
        $this->assertNotSame($expiry, $share->fresh()->expires_at->toIso8601String());
        $this->assertSame(1, SecurityAuditEvent::query()->where('actor_key', (string) $approver->id)
            ->where('action', 'document_grant.changed')->where('outcome', 'success')->count());

        // A competing eligible actor must prove every extend submission, even for the same duration.
        $this->signIn($competingApprover);
        $this->post(route('member.requests.grants', [$request, $share]), $this->csrf(['action' => 'extend', 'days' => 7]))->assertSessionHasErrors('actor_password');
        $this->post(route('member.requests.grants', [$request, $share]), $this->csrf([
            'action' => 'extend', 'days' => 7, 'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasNoErrors();

        // Revocation expires the request-bound grant; it does not delete the binary.
        $this->post(route('member.requests.grants', [$request, $share]), $this->csrf([
            'action' => 'revoke', 'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasNoErrors();
        $this->assertNotNull($share->fresh());
        $this->assertFalse($share->fresh()->isActive());
        Storage::disk('documents')->assertExists($document->stored_path);
        $this->assertSame(1, SecurityAuditEvent::query()->where('actor_key', (string) $competingApprover->id)
            ->where('action', 'document_grant.revoked')->where('outcome', 'success')->count());
        $activity = $document->activities()->where('action', 'unshared')->latest('id')->firstOrFail();
        $this->assertSame($request->id, $activity->meta['request_id']);
    }

    public function test_request_grant_extend_refuses_missing_approved_binary_without_mutation(): void
    {
        $this->actor();
        $requester = $this->member('cfim', 'Member');
        $approver = $this->member('chear', 'Facilitating Officer');
        $document = $this->document($approver, 'chear');
        $version = $document->versions()->sole();
        $request = $this->requestFor($requester, $approver, 'Synthetic Batch D unavailable request');
        $share = $document->shares()->create([
            'document_version_id' => $version->id, 'committee_key' => 'cfim', 'request_id' => $request->id,
            'shared_by' => $approver->id, 'source' => DocumentShare::SOURCE_REQUEST, 'expires_at' => now()->addDays(2),
        ]);
        $this->signIn($approver);
        $expiry = $share->fresh()->expires_at->toIso8601String();
        Storage::disk('documents')->delete($version->stored_path);

        $this->post(route('member.requests.grants', [$request, $share]), $this->csrf([
            'action' => 'extend', 'days' => 7, 'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertStatus(422);
        $this->assertSame($expiry, $share->fresh()->expires_at->toIso8601String());
        $this->assertSame(0, SecurityAuditEvent::query()->where('actor_key', (string) $approver->id)
            ->where('action', 'document_grant.changed')->where('outcome', 'success')->count());
        $event = $this->events()->where('action', 'document_grant.changed')->sole();
        $this->assertSame('failure', $event->outcome->value);
        $this->assertSame('result_unknown', $event->reason_code);
        $this->assertSame('observation', $event->phase);
        $this->assertSame('passed', $event->verification);
        $this->assertSame('local_password', $event->verification_method);
        $event = $this->events()->where('action', 'document_grant.changed')->sole();
        $this->assertSame('failure', $event->outcome->value);
        $this->assertSame('result_unknown', $event->reason_code);
        $this->assertSame('observation', $event->phase);
        $this->assertSame('passed', $event->verification);
    }

    public function test_guest_delivery_grant_revocation_is_bound_to_its_request_and_requires_eligible_authority(): void
    {
        $first = $this->actor('member');
        $first->forceFill(['committee_key' => 'chear', 'position' => 'Facilitating Officer'])->save();
        $first->committeeAssignments()->create(['committee_key' => 'chear', 'position' => 'Facilitating Officer', 'active' => true]);
        CommitteeWorkflowAuthority::create(['committee_key' => 'chear', 'stage' => CommitteeWorkflowAuthority::STAGE_APPROVAL, 'user_id' => $first->id, 'active' => true]);
        $this->actorKey = (string) $first->id;
        $second = $this->member('chear', 'Facilitating Officer');
        CommitteeWorkflowAuthority::create(['committee_key' => 'chear', 'stage' => CommitteeWorkflowAuthority::STAGE_APPROVAL, 'user_id' => $second->id, 'active' => true]);
        $document = $this->document($first, 'chear');
        $guest = $this->guestRequest('chear');
        $otherGuest = $this->guestRequest('chear');
        $grant = $this->guestGrant($guest, $document, $first);
        $secondGrant = $this->guestGrant($guest, $document, $first);

        // A grant bound to another request is not observable through this parent.
        $this->post(route('guest-requests.revoke', [$otherGuest, $grant]), $this->csrf([
            'reason' => 'Synthetic wrong parent', 'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertNotFound();
        $this->assertNull($grant->fresh()->revoked_at);

        $this->post(route('guest-requests.revoke', [$guest, $grant]), $this->csrf(['reason' => 'Synthetic revocation']))->assertSessionHasErrors('actor_password');
        $this->assertNull($grant->fresh()->revoked_at);

        $this->post(route('guest-requests.revoke', [$guest, $grant]), $this->csrf([
            'reason' => 'Synthetic revocation', 'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertSessionHasNoErrors();
        $this->assertNotNull($grant->fresh()->revoked_at);
        $this->assertSame(1, $this->events()->where('action', 'guest_delivery.revoked')->where('outcome', 'success')->count());

        // A second eligible actor sees the persisted revocation as an authorized no-op;
        // it does not need or reuse proof, but a different active grant still does.
        $this->signIn($second);
        $this->post(route('guest-requests.revoke', [$guest, $grant]), $this->csrf(['reason' => 'Synthetic duplicate revocation']))->assertSessionHasNoErrors();
        $this->assertSame(0, SecurityAuditEvent::query()->where('actor_key', (string) $second->id)
            ->where('action', 'guest_delivery.revoked')->where('outcome', 'success')->count());
        $this->post(route('guest-requests.revoke', [$guest, $secondGrant]), $this->csrf(['reason' => 'Synthetic second revocation']))->assertSessionHasErrors('actor_password');
        $this->assertNull($secondGrant->fresh()->revoked_at);
        Storage::disk('documents')->assertExists($document->stored_path);
    }

    public function test_cross_committee_member_cannot_observe_or_mutate_other_committee_resources(): void
    {
        $member = $this->actor('member');
        $member->forceFill(['committee_key' => 'cfim', 'position' => 'Member'])->save();
        $member->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Member', 'active' => true]);
        $this->withSession(['active_committee_key' => 'cfim']);
        $chearUploader = $this->member('chear', 'Member');
        $document = $this->document($chearUploader, 'chear');
        $root = Folder::query()->where('scope', Folder::SCOPE_COMMITTEE)->where('committee_key', 'chear')->whereNull('parent_id')->firstOrFail();
        $before = $document->fresh()->getAttributes();

        $this->get(route('member.documents.download', $document))->assertNotFound();
        $this->put(route('member.documents.update', $document), $this->csrf(['title' => 'Cross-committee overwrite']))->assertNotFound();
        $this->delete(route('member.folders.destroy', $root), $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertNotFound();

        $this->assertSame($before, $document->fresh()->getAttributes());
        $this->assertNotNull($root->fresh());
        $this->assertSame(0, $this->events()->where('outcome', 'success')->count());
        $this->assertSame(0, $this->events()->count());
    }

    public function test_nested_owning_transaction_is_refused_before_any_scope_mutation(): void
    {
        $this->actor();
        $target = $this->administrator();
        DB::beginTransaction();
        try {
            $this->put(route('admin.administrators.scope.update', $target), $this->csrf([
                'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_PRESIDENT,
                'actor_password' => self::ACTOR_PASSWORD,
            ]))->assertStatus(503);
        } finally {
            DB::rollBack();
        }
        $this->assertNull($target->fresh()->admin_role);
        $this->assertSame(0, $this->events()->where('outcome', 'success')->count());
        $this->assertSame(0, $this->events()->count());
    }

    public function test_workflow_authority_change_rolls_back_when_the_audit_sink_is_unavailable(): void
    {
        $actor = $this->actor();
        $actor->forceFill(['admin_role' => User::ADMIN_ROLE_ADVISER, 'admin_position' => null])->save();
        $reviewer = $this->member('cads', 'Project Head');
        $approver = $this->member('cads', 'Facilitating Officer');
        $before = CommitteeWorkflowAuthority::query()->count();
        $this->app['db']->connection()->beforeExecuting(function ($query): void {
            if (str_starts_with(strtolower(ltrim($query)), 'insert into `security_audit_events`')) {
                throw new RuntimeException('Synthetic audit sink outage');
            }
        });

        $this->put(route('admin.committee-workflow-authorities.update'), $this->csrf([
            'committee_key' => 'cads', 'reviewer_ids' => [$reviewer->id], 'approver_ids' => [$approver->id],
            'actor_password' => self::ACTOR_PASSWORD,
        ]))->assertStatus(503);
        $this->assertSame($before, CommitteeWorkflowAuthority::query()->count());
        $this->assertSame(0, $this->events()->where('outcome', 'success')->count());
        $this->assertSame(0, $this->events()->count());
    }

    private function requestFor(User $requester, User $approver, string $subject): DocumentRequest
    {
        return DocumentRequest::create([
            'kind' => DocumentRequest::KIND_REQUEST, 'type' => DocumentRequest::TYPE_DOCUMENT_ACCESS,
            'from_committee_key' => 'cfim', 'to_committee_key' => 'chear', 'created_by' => $requester->id,
            'subject' => $subject, 'purpose' => 'Synthetic Batch D grant-binding fixture.',
            'status' => DocumentRequest::STATUS_APPROVED, 'decided_by' => $approver->id, 'decided_at' => now(),
        ]);
    }

    private function guestGrant(GuestRequest $guest, Document $document, User $creator): GuestDeliveryGrant
    {
        return $guest->deliveryGrants()->create([
            'document_id' => $document->id, 'document_version_id' => $document->versions()->sole()->id,
            'created_by' => $creator->id, 'recipient_email' => $guest->requester_email,
            'token_hash' => hash('sha256', Str::uuid()->toString()), 'expires_at' => now()->addHour(),
            'download_limit' => 3, 'download_count' => 0,
        ]);
    }

    public function test_actor_failure_history_is_shared_across_protected_routes_and_survives_rollbacks(): void
    {
        $actor = $this->actor('member');
        $input = ['name' => $actor->name, 'email' => 'throttle-'.Str::uuid().'@example.invalid', 'actor_password' => 'synthetic wrong proof'];
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->put(route('member.profile.update'), $this->csrf($input))->assertSessionHasErrors('actor_password');
        }
        Storage::disk('public')->put('uim/profiles/throttle.png', 'synthetic existing photo');
        $actor->forceFill(['photo_path' => '/storage/uim/profiles/throttle.png'])->save();
        $this->delete(route('member.profile.photo.destroy'), $this->csrf(['actor_password' => self::ACTOR_PASSWORD]))->assertStatus(429);
        $this->assertSame('/storage/uim/profiles/throttle.png', $actor->fresh()->photo_path);
        Storage::disk('public')->assertExists('uim/profiles/throttle.png');
        $this->assertSame(5, $this->events()->where('action', 'identity.email_changed')->where('outcome', 'denied')
            ->where('reason_code', 'proof_invalid')->where('phase', 'admission')->where('verification', 'failed')
            ->where('verification_method', 'local_password')->count());
        $this->assertSame(1, $this->events()->where('action', 'profile_media.changed')->where('outcome', 'denied')
            ->where('reason_code', 'throttled')->where('phase', 'admission')->where('verification', 'not_attempted')
            ->where('verification_method', 'none')->count());
        $this->assertSame(6, $this->events()->count());
        $this->assertSame(5, $this->events()->where('action', 'identity.email_changed')
            ->where('outcome', 'denied')->where('reason_code', 'proof_invalid')->count());
        $this->assertSame(1, $this->events()->where('action', 'profile_media.changed')
            ->where('outcome', 'denied')->where('reason_code', 'throttled')->count());
        $this->assertSame(6, $this->events()->count());
    }

    /** Routes only; no database work or application boot during dataset discovery. */
    public static function protectedRoutes(): array
    {
        return [
            'member folder delete' => ['DELETE', '/member/folders/999999'],
            'admin folder delete' => ['DELETE', '/admin/folders/999999'],
            'member folder archive' => ['POST', '/member/folders/999999/archive'],
            'admin folder archive' => ['POST', '/admin/folders/999999/archive'],
            'member document archive' => ['DELETE', '/member/documents/999999'],
            'admin document archive' => ['DELETE', '/admin/documents/999999'],
            'committee share revoke' => ['DELETE', '/admin/documents/999999/shares/cfim'],
            'direct share revoke' => ['DELETE', '/admin/documents/999999/shares/user/999999'],
            'share expiry' => ['POST', '/admin/documents/999999/shares/cfim/extend'],
            'request grant' => ['POST', '/member/requests/999999/grants/999999'],
            'folder grant revoke' => ['DELETE', '/admin/folders/999999/grants/999999'],
            'guest grant revoke' => ['POST', '/member/guest-requests/999999/grants/019a52bc-0000-7000-8000-000000000001/revoke'],
            'member edit' => ['PUT', '/admin/members/999999/edit'],
            'account delete' => ['DELETE', '/admin/members/999999'],
            'admin scope' => ['PUT', '/admin/administrators/999999/scope'],
            'authorities' => ['PUT', '/admin/committee-workflow-authorities'],
            'roster' => ['POST', '/admin/council-roster'],
            'folder grant create/change' => ['POST', '/admin/folders/999999/grants'],
            'self identity' => ['PUT', '/member/profile'],
            'self password' => ['PUT', '/member/profile/password'],
            'self photo replace' => ['POST', '/member/profile/photo'],
            'self photo remove' => ['DELETE', '/member/profile/photo'],
        ];
    }
}

/** Exercise the actual Laravel 13 CSRF implementation, not its unit-test bypass. */
final class BatchDRealCsrf extends PreventRequestForgery
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}
