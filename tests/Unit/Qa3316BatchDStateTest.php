<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Offline only: private scratch directories. No database, Docker, application boot or Batch D case. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316BatchDStateTest extends TestCase
{
    private const USAGE = ['GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`%`'];

    private const RUN = '11111111-1111-4111-8111-111111111111';

    private const OTHER_RUN = '22222222-2222-4222-9222-222222222222';

    private string $directory;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-state.php';
        $this->directory = sys_get_temp_dir().'/qa3316-batchd-state-test-'.bin2hex(random_bytes(6));
        mkdir($this->directory, 0700);
        chmod($this->directory, 0700);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/{,.}*', GLOB_BRACE) ?: [] as $path) {
            if (! in_array(basename($path), ['.', '..'], true)) {
                is_dir($path) && ! is_link($path) ? rmdir($path) : unlink($path);
            }
        }
        rmdir($this->directory);
    }

    private function refuses(callable $check): bool
    {
        try {
            $check();
        } catch (RuntimeException) {
            return true;
        }

        return false;
    }

    private function ledger(): string
    {
        return $this->directory.'/'.\Qa3316BatchDState::LEDGER;
    }

    /** Rewrites the ledger with a valid self-digest, as a same-uid tamperer could. @param callable(array<string, mixed>): array<string, mixed> $change */
    private function forge(callable $change): void
    {
        $document = $change(json_decode(file_get_contents($this->ledger()), true));
        $document['digest'] = \Qa3316BatchDState::digest($document);
        file_put_contents($this->ledger(), json_encode($document, JSON_UNESCAPED_SLASHES));
    }

    /** Runs case 1 to `revoked` and returns the head. */
    private function completeCaseOne(\Qa3316BatchDState $state): string
    {
        $schema = $state->begin(1, 0, null, self::USAGE, self::RUN);
        foreach (['granted', 'running', 'ran', 'witnessed'] as $to) {
            $state->advance($schema, $to, self::RUN);
        }
        $state->advance($schema, 'revoked', self::RUN, self::USAGE);

        return $state->head();
    }

    public function test_initialization_creates_a_private_genesis_ledger_and_reopens_only_by_its_head(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $head = $state->head();
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{32}:0:[a-f0-9]{64}\z/', $head);
        $this->assertSame([], $state->entries());
        $this->assertSame(0600, fileperms($this->ledger()) & 0777);
        $this->assertSame(0600, fileperms($this->directory.'/ledger.lock') & 0777);
        $this->assertFileDoesNotExist($this->directory.'/'.\Qa3316BatchDState::NEXT);
        unset($state);
        $this->assertSame($head, \Qa3316BatchDState::open($this->directory, $head)->head());
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, str_replace(':0:', ':1:', $head))));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::initialize($this->directory, 'bad id')));
    }

    public function test_full_case_lifecycle_chains_generations_and_never_reuses_a_schema(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $head = $this->completeCaseOne($state);
        $this->assertMatchesRegularExpression('/:6:[a-f0-9]{64}\z/', $head);
        $this->assertSame([['schema' => 'test_uim_qa3316_batchd_c01', 'state' => 'revoked']], $state->entries());
        $this->assertNull($state->active());
        // c01 can never be selected again; c02 is next.
        $this->assertTrue($this->refuses(fn () => $state->begin(1, 0, null, self::USAGE, self::RUN)));
        $this->assertTrue($this->refuses(fn () => $state->begin(1, 1, 'test_uim_qa3316_batchd_c01r1', self::USAGE, self::RUN)));
        $this->assertTrue($this->refuses(fn () => $state->begin(3, 0, null, self::USAGE, self::RUN)));
        $this->assertSame('test_uim_qa3316_batchd_c02', $state->begin(2, 0, null, self::USAGE, self::RUN));
        // One case in flight at a time, and terminal states need USAGE-only grants.
        $this->assertTrue($this->refuses(fn () => $state->begin(3, 0, null, self::USAGE, self::RUN)));
        $this->assertTrue($this->refuses(fn () => $state->advance('test_uim_qa3316_batchd_c02', 'revoked', self::RUN, self::USAGE)));
        $state->advance('test_uim_qa3316_batchd_c02', 'failed', self::RUN);
        $this->assertTrue($this->refuses(fn () => $state->advance('test_uim_qa3316_batchd_c02', 'failed-revoked', self::RUN)));
        $this->assertTrue($this->refuses(fn () => $state->advance('test_uim_qa3316_batchd_c02', 'failed-revoked', self::RUN, [...self::USAGE, 'GRANT SELECT ON `test\_uim\_qa3316\_batchd\_c02`.* TO `uim_qa3316_batchd`@`%`'])));
        $state->advance('test_uim_qa3316_batchd_c02', 'failed-revoked', self::RUN, self::USAGE);
        // A retry needs its exact, separately approved new schema.
        $this->assertTrue($this->refuses(fn () => $state->begin(2, 1, null, self::USAGE, self::RUN)));
        $this->assertSame('test_uim_qa3316_batchd_c02r1', $state->begin(2, 1, 'test_uim_qa3316_batchd_c02r1', self::USAGE, self::RUN));
    }

    public function test_missing_state_refuses_and_is_never_created_implicitly(): void
    {
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, 'any')));
        $this->assertFileDoesNotExist($this->ledger());
        $head = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01')->head();
        unlink($this->ledger());
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)));
        $this->assertFileDoesNotExist($this->ledger());
    }

    public function test_unsafe_storage_refuses(): void
    {
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::initialize($this->directory.'/absent', 'init-approval-01')));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::initialize(dirname(__DIR__, 2).'/storage', 'init-approval-01')));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::initialize('relative/path', 'init-approval-01')));
        chmod($this->directory, 0750);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::initialize($this->directory, 'init-approval-01')));
        chmod($this->directory, 0700);
        $link = $this->directory.'-link';
        symlink($this->directory, $link);
        try {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::initialize($link, 'init-approval-01')));
        } finally {
            unlink($link);
        }
        $head = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01')->head();
        chmod($this->ledger(), 0644);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)));
        chmod($this->ledger(), 0600);
        link($this->ledger(), $this->directory.'/second-link');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)));
        unlink($this->directory.'/second-link');
        $this->assertSame($head, \Qa3316BatchDState::open($this->directory, $head)->head());
    }

    public function test_durable_location_policy_refuses_volatile_filesystems(): void
    {
        foreach (['/tmp', '/tmp/opencode/batch-d-state', '/var/tmp/x', '/dev/shm/x', '/run/user/1000/x', '/proc/self', '/sys/x', 'relative', "/home/x\0"] as $path) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::assertDurableLocation($path)), $path);
        }
        \Qa3316BatchDState::assertDurableLocation('/home/operator/.local/state/uim-qa3316-batchd');
        \Qa3316BatchDState::assertDurableLocation('/tmpfoo/state');
    }

    public function test_corrupted_state_refuses(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $head = $this->completeCaseOne($state);
        unset($state);
        $original = file_get_contents($this->ledger());
        $corruptions = [
            'truncated' => substr($original, 0, -10),
            'empty' => '',
            'not json' => 'not json',
            'flipped state' => str_replace('"revoked"', '"revokeD"', $original),
            'digest edited' => preg_replace('/"digest":"[a-f0-9]/', '"digest":"x', $original),
            'padded' => $original."\n",
            'pretty printed' => json_encode(json_decode($original, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'state changed without digest' => str_replace('"state":"revoked"', '"state":"witnessed"', $original),
        ];
        foreach ($corruptions as $label => $bytes) {
            file_put_contents($this->ledger(), $bytes);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)), $label);
        }
        file_put_contents($this->ledger(), $original);
        $this->assertSame($head, \Qa3316BatchDState::open($this->directory, $head)->head());
    }

    public function test_forged_but_self_consistent_state_still_refuses_against_the_recorded_head(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $head = $this->completeCaseOne($state);
        unset($state);
        $original = file_get_contents($this->ledger());
        // Removing the used schema (to make c01 selectable again) produces a valid document but a different head.
        $this->forge(fn ($document) => array_replace($document, ['entries' => []]));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)));
        file_put_contents($this->ledger(), $original);
        // Structural refusals hold whatever head a forger supplies.
        foreach ([
            'duplicate schema' => fn ($d) => array_replace($d, ['entries' => [['schema' => 'test_uim_qa3316_batchd_c01', 'state' => 'revoked'], ['schema' => 'test_uim_qa3316_batchd_c01', 'state' => 'revoked']]]),
            'two cases in flight' => fn ($d) => array_replace($d, ['entries' => [['schema' => 'test_uim_qa3316_batchd_c01', 'state' => 'running'], ['schema' => 'test_uim_qa3316_batchd_c02', 'state' => 'created']], 'active' => ['schema' => 'test_uim_qa3316_batchd_c01', 'run_uuid' => self::RUN]]),
            'in flight without owner' => fn ($d) => array_replace($d, ['entries' => [['schema' => 'test_uim_qa3316_batchd_c01', 'state' => 'running']]]),
            'owner without case' => fn ($d) => array_replace($d, ['active' => ['schema' => 'test_uim_qa3316_batchd_c01', 'run_uuid' => self::RUN]]),
            'foreign schema' => fn ($d) => array_replace($d, ['entries' => [['schema' => 'test_uim_qa3316_audit', 'state' => 'revoked']]]),
            'out of range case' => fn ($d) => array_replace($d, ['entries' => [['schema' => 'test_uim_qa3316_batchd_c52', 'state' => 'revoked']]]),
            'unknown state' => fn ($d) => array_replace($d, ['entries' => [['schema' => 'test_uim_qa3316_batchd_c01', 'state' => 'done']]]),
            'other server' => fn ($d) => array_replace($d, ['server_uuid' => '00000000-0000-0000-0000-000000000000']),
            'other format' => fn ($d) => array_replace($d, ['format' => 'uim-qa3316-batchd-ledger-v0']),
            'genesis with entries' => fn ($d) => array_replace($d, ['generation' => 0, 'previous' => \Qa3316BatchDState::GENESIS]),
            'reused recovery approval' => fn ($d) => array_replace($d, ['recoveries' => [['kind' => 'interrupted-case', 'subject' => 'x', 'approval_id' => 'recovery-0001'], ['kind' => 'interrupted-write', 'subject' => 'y', 'approval_id' => 'recovery-0001']]]),
        ] as $label => $change) {
            $document = $change(json_decode($original, true));
            $document['digest'] = \Qa3316BatchDState::digest($document);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::validate($document)), $label);
        }
    }

    public function test_stale_rollback_and_silent_reset_refuse(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $genesis = $state->head();
        $genesisBytes = file_get_contents($this->ledger());
        $head = $this->completeCaseOne($state);
        unset($state);
        // Rolling the file back to an older valid generation refuses against the recorded head …
        $current = file_get_contents($this->ledger());
        file_put_contents($this->ledger(), $genesisBytes);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)));
        file_put_contents($this->ledger(), $current);
        // … and an outdated head (a stale approval) refuses against the current file.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $genesis)));
        // Re-initialization needs an empty directory, and a fresh ledger never matches an old head.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::initialize($this->directory, 'init-approval-02')));
        unlink($this->ledger());
        $reset = \Qa3316BatchDState::initialize($this->directory, 'init-approval-02');
        $this->assertNotSame(explode(':', $genesis)[0], explode(':', $reset->head())[0]);
        unset($reset);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $genesis)));
    }

    public function test_conflicting_writers_refuse(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $head = $state->head();
        // A second holder is refused while the first holds the lock.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)));
        $schema = $state->begin(1, 0, null, self::USAGE, self::RUN);
        // An out-of-band change to the file while the lock is held stops the next write.
        $this->forge(fn ($document) => array_replace($document, ['recoveries' => [['kind' => 'interrupted-case', 'subject' => $schema, 'approval_id' => 'forged-0001']]]));
        $this->assertTrue($this->refuses(fn () => $state->advance($schema, 'granted', self::RUN)));
        // The forged file matches no head the owner recorded.
        unset($state);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)));
    }

    public function test_lock_is_released_with_its_holder_and_the_lock_file_is_never_removed(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $head = $state->head();
        $inode = fileinode($this->directory.'/ledger.lock');
        unset($state);
        $again = \Qa3316BatchDState::open($this->directory, $head);
        $this->assertSame($inode, fileinode($this->directory.'/ledger.lock'));
        $this->assertSame($head, $again->head());
    }

    public function test_interrupted_write_refuses_until_the_owner_approves_the_exact_leftover(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $head = $state->head();
        unset($state);
        $next = $this->directory.'/'.\Qa3316BatchDState::NEXT;
        file_put_contents($next, '{"partial":');
        chmod($next, 0600);
        $digest = hash_file('sha256', $next);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::open($this->directory, $head)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::discardInterruptedWrite($this->directory, $head, str_repeat('0', 64), 'recovery-0001')));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::discardInterruptedWrite($this->directory, $head, $digest, 'x')));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::discardInterruptedWrite($this->directory, 'stale-head', $digest, 'recovery-0001')));
        $this->assertFileExists($next);
        $state = \Qa3316BatchDState::discardInterruptedWrite($this->directory, $head, $digest, 'recovery-0001');
        $this->assertFileDoesNotExist($next);
        $this->assertSame('{"partial":', file_get_contents($this->directory.'/interrupted-1-'.$digest.'.json'));
        $this->assertMatchesRegularExpression('/:1:[a-f0-9]{64}\z/', $state->head());
        $this->assertSame('test_uim_qa3316_batchd_c01', $state->begin(1, 0, null, self::USAGE, self::RUN));
    }

    public function test_interrupted_case_stops_everything_until_an_approved_recovery_and_verified_revoke(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $schema = $state->begin(1, 0, null, self::USAGE, self::RUN);
        $state->advance($schema, 'granted', self::RUN);
        $state->advance($schema, 'running', self::RUN);
        $head = $state->head();
        unset($state);
        // The runner died. A new run reopens the ledger but cannot act on, or past, the case.
        $state = \Qa3316BatchDState::open($this->directory, $head);
        $this->assertTrue($this->refuses(fn () => $state->advance($schema, 'ran', self::OTHER_RUN)));
        $this->assertTrue($this->refuses(fn () => $state->advance($schema, 'failed-revoked', self::OTHER_RUN, self::USAGE)));
        $this->assertTrue($this->refuses(fn () => $state->begin(2, 0, null, self::USAGE, self::OTHER_RUN)));
        $this->assertTrue($this->refuses(fn () => $state->begin(1, 1, 'test_uim_qa3316_batchd_c01r1', self::USAGE, self::OTHER_RUN)));
        $this->assertTrue($this->refuses(fn () => $state->recover($schema, 'bad', self::OTHER_RUN)));
        $this->assertTrue($this->refuses(fn () => $state->recover($schema, 'recovery-0001', self::RUN)));
        $this->assertTrue($this->refuses(fn () => $state->recover('test_uim_qa3316_batchd_c02', 'recovery-0001', self::OTHER_RUN)));
        $state->recover($schema, 'recovery-0001', self::OTHER_RUN);
        $this->assertSame([['schema' => $schema, 'state' => 'failed']], $state->entries());
        // A recovery approval is single-use.
        $this->assertTrue($this->refuses(fn () => $state->recover($schema, 'recovery-0001', '33333333-3333-4333-a333-333333333333')));
        // A recovered case can only end failed-revoked, after a verified USAGE-only revoke.
        $this->assertTrue($this->refuses(fn () => $state->advance($schema, 'ran', self::OTHER_RUN)));
        $this->assertTrue($this->refuses(fn () => $state->advance($schema, 'failed-revoked', self::OTHER_RUN, ['GRANT ALL PRIVILEGES ON *.* TO `uim_qa3316_batchd`@`%`'])));
        $state->advance($schema, 'failed-revoked', self::OTHER_RUN, self::USAGE);
        // The failed schema is retained and never reused; only an approved new retry may start.
        $this->assertTrue($this->refuses(fn () => $state->begin(1, 0, null, self::USAGE, self::OTHER_RUN)));
        $this->assertSame('test_uim_qa3316_batchd_c01r1', $state->begin(1, 1, 'test_uim_qa3316_batchd_c01r1', self::USAGE, self::OTHER_RUN));
    }

    public function test_a_created_case_can_be_recovered_only_to_failed_revoked(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $schema = $state->begin(1, 0, null, self::USAGE, self::RUN);
        $this->assertSame([['schema' => $schema, 'state' => 'created']], $state->entries());
        $state->recover($schema, 'recovery-created-01', self::OTHER_RUN);
        $this->assertSame([['schema' => $schema, 'state' => 'failed']], $state->entries());
        $this->assertSame(['schema' => $schema, 'run_uuid' => self::OTHER_RUN], $state->active());
        $state->advance($schema, 'failed-revoked', self::OTHER_RUN, self::USAGE);
        $this->assertSame([['schema' => $schema, 'state' => 'failed-revoked']], $state->entries());
        $this->assertNull($state->active());
    }

    public function test_an_interrupted_recovery_can_be_taken_over_by_a_new_recovery_approval(): void
    {
        $state = \Qa3316BatchDState::initialize($this->directory, 'init-approval-01');
        $schema = $state->begin(1, 0, null, self::USAGE, self::RUN);
        $state->recover($schema, 'recovery-0001', self::OTHER_RUN);
        // The recovery run died before its terminal transition. A new approval takes over
        // the already-failed case without repeating the state transition.
        $state->recover($schema, 'recovery-0002', '33333333-3333-4333-a333-333333333333');
        $this->assertSame([['schema' => $schema, 'state' => 'failed']], $state->entries());
        $this->assertSame(['schema' => $schema, 'run_uuid' => '33333333-3333-4333-a333-333333333333'], $state->active());
        $this->assertTrue($this->refuses(fn () => $state->recover($schema, 'recovery-0001', '44444444-4444-4444-a444-444444444444')));
        $state->advance($schema, 'failed-revoked', '33333333-3333-4333-a333-333333333333', self::USAGE);
        $this->assertSame([['schema' => $schema, 'state' => 'failed-revoked']], $state->entries());
        $this->assertNull($state->active());
    }

    public function test_file_has_no_entry_point_and_never_opens_a_connection(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-state.php');
        foreach (['PDO', 'mysqli', 'DB::', 'connection(', 'proc_open', 'exec(', 'shell_exec', 'unlink(', 'rmdir(', 'ftruncate'] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        $output = [];
        exec(escapeshellarg(PHP_BINARY).' -n '.escapeshellarg(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-state.php').' 2>&1', $output, $status);
        $this->assertSame(2, $status);
    }
}
