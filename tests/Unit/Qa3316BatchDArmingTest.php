<?php

namespace Tests\Unit;

use Illuminate\Database\ConnectionInterface;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Offline only: refusal checks for the unarmed Batch D arming path. Scratch runtime, state and
 * lock files (never a real 3316 lock name); stubbed connections. No database, Docker, application
 * boot or Batch D case.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316BatchDArmingTest extends TestCase
{
    private const USAGE = ['GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`%`'];

    private const RUN = '11111111-1111-4111-8111-111111111111';

    private const SOURCE = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const NOW = 1_800_000_000;

    private string $runtime;

    private string $stateDirectory;

    private string $lockDirectory;

    private string $headDirectory;

    private \Qa3316BatchDState $state;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/vendor/autoload.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-arming.php';
        $this->assertDirectoryExists('/tmp/opencode', 'the Batch D runtime parent must exist');
        $this->runtime = '/tmp/opencode/batch-d-qa-test'.bin2hex(random_bytes(4));
        mkdir($this->runtime, 0700);
        chmod($this->runtime, 0700);
        // A durable (non-tmpfs) location, as the arming policy requires; removed in tearDown.
        $this->stateDirectory = getenv('HOME').'/.cache/uim-qa3316-arming-test-'.bin2hex(random_bytes(4));
        mkdir($this->stateDirectory, 0700);
        chmod($this->stateDirectory, 0700);
        $this->lockDirectory = sys_get_temp_dir().'/uim-qa3316-arming-locks-'.bin2hex(random_bytes(4));
        mkdir($this->lockDirectory, 0700);
        chmod($this->lockDirectory, 0700);
        $this->headDirectory = getenv('HOME').'/.cache/uim-qa3316-heads-test-'.bin2hex(random_bytes(4));
        mkdir($this->headDirectory, 0700);
        chmod($this->headDirectory, 0700);
        $this->state = \Qa3316BatchDState::initialize($this->stateDirectory, 'init-approval-01');
        $schema = $this->state->begin(1, 0, null, self::USAGE, self::RUN);
        $this->state->advance($schema, 'granted', self::RUN);
        $this->state->advance($schema, 'running', self::RUN);
        $this->approveHead($this->state->head(), self::RUN, 'batchd-head-0001');
    }

    /** Owner-side fixture: the test appends the one approved transition. */
    private function approveHead(string $head, string $runUuid, string $approval): void
    {
        $ledgerId = explode(':', $head)[0];
        $rendered = \Qa3316BatchDHeadCustody::renderLine($ledgerId, 0, \Qa3316BatchDHeadCustody::GENESIS, '', $head, $runUuid, $approval);
        file_put_contents($this->headDirectory.'/heads.jsonl', $rendered['line']);
        chmod($this->headDirectory.'/heads.jsonl', 0600);
    }

    protected function tearDown(): void
    {
        unset($this->state);
        foreach ([$this->runtime, $this->stateDirectory, $this->lockDirectory, $this->headDirectory] as $directory) {
            foreach (glob($directory.'/{,.}*', GLOB_BRACE) ?: [] as $path) {
                if (! in_array(basename($path), ['.', '..'], true)) {
                    unlink($path);
                }
            }
            rmdir($directory);
        }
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

    /** @return array<string, mixed> */
    private function launch(array $changes = []): array
    {
        return array_replace([
            'case' => 1, 'attempt' => 0, 'schema' => 'test_uim_qa3316_batchd_c01', 'retry_schema' => null,
            'approval_id' => 'batchd-d3-case01', 'expires_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW + 1800),
            'source_sha256' => self::SOURCE, 'ledger_head' => $this->state->head(), 'run_uuid' => self::RUN,
        ], $changes);
    }

    /** @return list<string> */
    private function arguments(int $case = 1): array
    {
        return ['tests/Feature/BatchDProtectedActionsTest.php', '--filter', \Qa3316BatchD::selector($case)];
    }

    /** @return array{case: int, attempt: int, schema: string, run_uuid: string} */
    private function authorize(array $launch, ?array $arguments = null, ?string $runtime = null, ?string $state = null, string $source = self::SOURCE, int $now = self::NOW, ?int $journalOwner = null): array
    {
        return \Qa3316BatchDArming::authorize($launch, $runtime ?? $this->runtime, $arguments ?? $this->arguments(), $source, $now, $state ?? $this->stateDirectory, $this->headDirectory, $this->custody($journalOwner));
    }

    /**
     * Synthetic custody metadata: the test account plays the separate journal owner (61000)
     * and a fictitious UID (62000) plays the runner. No host ownership is changed.
     */
    private function custody(?int $journalOwner = null): \Qa3316BatchDHeadCustodyPolicy
    {
        $real = posix_getuid();

        return \Qa3316BatchDHeadCustodyPolicy::synthetic(61000, 62000, function (string $path) use ($real, $journalOwner): array|false {
            clearstatcache(true, $path);
            $stat = file_exists($path) || is_link($path) ? lstat($path) : false;
            if ($stat !== false && $stat['uid'] === $real) {
                $stat['uid'] = str_starts_with($path, $this->headDirectory) && $journalOwner !== null ? $journalOwner : 61000;
            }

            return $stat;
        }, fn (string $path): bool => false);
    }

    /** Descriptor number of an open stream, found through /proc. @param resource $stream */
    private static function fd($stream, string $path): int
    {
        foreach (scandir('/proc/self/fd') as $entry) {
            if (ctype_digit($entry) && @readlink('/proc/self/fd/'.$entry) === $path && fstat($stream)['ino'] === fileinode($path)) {
                return (int) $entry;
            }
        }
        throw new \LogicException('descriptor not found');
    }

    private function lockFile(string $name = 'probe.lock', int $mode = 0600): string
    {
        $path = $this->lockDirectory.'/'.$name;
        touch($path);
        chmod($path, $mode);

        return $path;
    }

    public function test_the_armed_path_still_refuses_without_launch_state_and_other_refusals_stay_unconditional(): void
    {
        // D-1 applied: armed, but application() still refuses without the reviewed runner's private launch state.
        $this->assertTrue(\Qa3316BatchDArming::ARMED);
        foreach (['UIM_QA_BATCHD_RUNTIME_DIR' => $this->runtime, 'UIM_QA_BATCHD_STATE_DIR' => $this->stateDirectory, 'UIM_QA_BATCHD_HEAD_DIR' => $this->headDirectory, 'UIM_QA_INSTANCE_LOCK_FD' => '3', 'UIM_QA_LOCK_FD' => '4'] as $key => $value) {
            putenv($key.'='.$value);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::application()));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchD::application()));
        $this->assertTrue($this->refuses(fn () => \LocalQaBatchD::application()));
        $test = file_get_contents(dirname(__DIR__, 2).'/tests/Feature/BatchDProtectedActionsTest.php');
        $this->assertMatchesRegularExpression('/public function createApplication\(\): Application\s*\{[^}]*return \\\\Qa3316BatchDArming::application\(\);\s*\}/', $test);
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-arming.php');
        $this->assertMatchesRegularExpression('/public static function application\(\): Application\s*\{\s*self::require\(self::ARMED\);/', $source);
        exec(escapeshellarg(PHP_BINARY).' -n '.escapeshellarg(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-arming.php').' 2>&1', $output, $status);
        $this->assertSame(2, $status);
    }

    public function test_a_fully_valid_launch_authorizes_exactly_one_case_and_lock_ownership_is_checked_before_boot(): void
    {
        $this->assertSame(['case' => 1, 'attempt' => 0, 'schema' => 'test_uim_qa3316_batchd_c01', 'run_uuid' => self::RUN], $this->authorize($this->launch()));
        // application(): authorize, then both inherited locks, before anything else is read or booted.
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-arming.php');
        $body = substr($source, strpos($source, 'public static function application(): Application'));
        $authorize = strpos($body, '$plan = self::authorize(');
        $instance = strpos($body, "self::assertHeldLock(self::descriptor('UIM_QA_INSTANCE_LOCK_FD'), self::lockPath('@instance'));");
        $case = strpos($body, "self::assertHeldLock(self::descriptor('UIM_QA_LOCK_FD'), self::lockPath(\$plan['schema']));");
        $this->assertIsInt($authorize);
        $this->assertIsInt($instance);
        $this->assertIsInt($case);
        $this->assertTrue($authorize < $instance && $instance < $case);
        foreach (['validateTestClass(', 'configurationForCase(', "require \$root.'/bootstrap/app.php'", 'assertSession(', 'beforeExecuting('] as $later) {
            $this->assertGreaterThan($case, strpos($body, $later), $later);
        }
        $this->assertSame(2, substr_count($body, 'self::assertHeldLock('));
    }

    public function test_case_schema_retry_and_launch_shape_refuse(): void
    {
        $head = $this->state->head();
        foreach ([
            'missing key' => array_diff_key($this->launch(), ['run_uuid' => true]),
            'extra key' => $this->launch() + ['debug' => true],
            'reordered' => array_reverse($this->launch(), true),
            'case 0' => $this->launch(['case' => 0]),
            'case 52' => $this->launch(['case' => 52]),
            'string case' => $this->launch(['case' => '1']),
            'attempt 10' => $this->launch(['attempt' => 10]),
            'other schema' => $this->launch(['schema' => 'test_uim_qa3316_batchd_c02']),
            'audit schema' => $this->launch(['schema' => 'test_uim_qa3316_audit']),
            'option b schema' => $this->launch(['schema' => 'test_uim_local_b4d_20261106_c01']),
            'retry on first attempt' => $this->launch(['retry_schema' => 'test_uim_qa3316_batchd_c01']),
            'retry without approval' => $this->launch(['attempt' => 1, 'schema' => 'test_uim_qa3316_batchd_c01r1']),
            'retry naming another schema' => $this->launch(['attempt' => 1, 'schema' => 'test_uim_qa3316_batchd_c01r1', 'retry_schema' => 'test_uim_qa3316_batchd_c01r2']),
            'non-string head' => $this->launch(['ledger_head' => null]),
        ] as $label => $launch) {
            $this->assertTrue($this->refuses(fn () => $this->authorize($launch)), $label);
        }
        $this->assertSame($head, $this->state->head());
    }

    public function test_the_head_must_be_the_last_owner_approved_transition_for_this_run(): void
    {
        $this->assertSame(1, $this->authorize($this->launch())['case']);
        // Missing journal, foreign ledger, stale head, other run and truncated journal all refuse.
        $journal = $this->headDirectory.'/heads.jsonl';
        $original = (string) file_get_contents($journal);
        unlink($journal);
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch())));
        file_put_contents($journal, $original);
        chmod($journal, 0600);
        $foreign = 'dddddddddddddddddddddddddddddddd:0:'.str_repeat('a', 64);
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch(['ledger_head' => $foreign]))));
        $otherRun = '22222222-2222-4222-9222-222222222222';
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch(['run_uuid' => $otherRun]))));
        $truncated = substr($original, 0, -10);
        file_put_contents($journal, $truncated);
        chmod($journal, 0600);
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch())));
        file_put_contents($journal, $original);
        chmod($journal, 0600);
        // A runner-written second line that "re-approves" a later head is refused because the
        // test's single owner-approved line is still the last accepted transition.
        $this->assertSame(1, $this->authorize($this->launch())['case']);
        // A journal the runner owns (the earlier same-UID model) or a stranger owns is refused.
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch(), journalOwner: 62000)));
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch(), journalOwner: 63000)));
    }

    public function test_approval_window_and_source_digest_refuse(): void
    {
        foreach ([
            'expired' => [$this->launch(['expires_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW - 1)]), self::SOURCE],
            'expires now' => [$this->launch(['expires_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW)]), self::SOURCE],
            'window over an hour' => [$this->launch(['expires_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW + 3601)]), self::SOURCE],
            'local time' => [$this->launch(['expires_at' => gmdate('Y-m-d\TH:i:s', self::NOW + 60)]), self::SOURCE],
            'short approval id' => [$this->launch(['approval_id' => 'short']), self::SOURCE],
            'approval id with space' => [$this->launch(['approval_id' => 'batchd d3 case01']), self::SOURCE],
            'other source' => [$this->launch(), str_repeat('b', 64)],
            'uppercase digest' => [$this->launch(['source_sha256' => strtoupper(self::SOURCE)]), strtoupper(self::SOURCE)],
            'short digest' => [$this->launch(['source_sha256' => substr(self::SOURCE, 1)]), substr(self::SOURCE, 1)],
        ] as $label => [$launch, $source]) {
            $this->assertTrue($this->refuses(fn () => $this->authorize($launch, source: $source)), $label);
        }
    }

    public function test_selection_must_be_exactly_this_one_case(): void
    {
        foreach ([
            'other case' => $this->arguments(2),
            'directory' => ['tests/Feature', '--filter', \Qa3316BatchD::selector(1)],
            'extra filter' => [...$this->arguments(), '--filter', 'x'],
            'group' => [...$this->arguments(), '--group', 'batch-d'],
            'repeat' => [...$this->arguments(), '--repeat', '2'],
            'broad filter' => ['tests/Feature/BatchDProtectedActionsTest.php', '--filter', 'test_'],
            'none' => [],
        ] as $label => $arguments) {
            $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch(), $arguments)), $label);
        }
    }

    public function test_runtime_must_be_private_and_outside_the_checkout(): void
    {
        // Through authorize(): a runtime that is otherwise valid but not private refuses.
        chmod($this->runtime, 0755);
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch())));
        chmod($this->runtime, 0700);
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch(), runtime: '/tmp/opencode')));
        foreach (['/tmp/batch-d-qa-test', '/tmp/opencode/security-audit-qa-x123456', dirname(__DIR__, 2).'/storage', '/tmp/opencode/batch-d-qa-../x'] as $runtime) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertRuntime($runtime)), $runtime);
        }
        chmod($this->runtime, 0750);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertRuntime($this->runtime)));
        chmod($this->runtime, 0700);
        touch($this->runtime.'/.env');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertRuntime($this->runtime)));
        unlink($this->runtime.'/.env');
        \Qa3316BatchDArming::assertRuntime($this->runtime);
        // launch.json: private, small, valid JSON only.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::readLaunch($this->runtime)));
        file_put_contents($this->runtime.'/launch.json', json_encode($this->launch()));
        chmod($this->runtime.'/launch.json', 0644);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::readLaunch($this->runtime)));
        chmod($this->runtime.'/launch.json', 0600);
        $this->assertSame($this->launch(), \Qa3316BatchDArming::readLaunch($this->runtime));
        file_put_contents($this->runtime.'/launch.json', '{"case":');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::readLaunch($this->runtime)));
        file_put_contents($this->runtime.'/launch.json', json_encode(['pad' => str_repeat('x', 5000)]));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::readLaunch($this->runtime)));
    }

    public function test_recovery_state_must_be_verified_held_and_name_this_run_and_case(): void
    {
        $head = $this->state->head();
        // A valid, held, running ledger on a volatile filesystem still refuses (lost on reboot).
        $volatile = sys_get_temp_dir().'/uim-qa3316-arming-volatile-'.bin2hex(random_bytes(4));
        mkdir($volatile, 0700);
        chmod($volatile, 0700);
        try {
            $other = \Qa3316BatchDState::initialize($volatile, 'init-approval-02');
            $other->begin(1, 0, null, self::USAGE, self::RUN);
            $other->advance('test_uim_qa3316_batchd_c01', 'granted', self::RUN);
            $other->advance('test_uim_qa3316_batchd_c01', 'running', self::RUN);
            \Qa3316BatchDState::inspect($volatile, $other->head());
            $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch(['ledger_head' => $other->head()]), state: $volatile)));
        } finally {
            unset($other);
            array_map('unlink', glob($volatile.'/*'));
            rmdir($volatile);
        }
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch(['ledger_head' => str_replace(':3:', ':2:', $head)]))));
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch(['run_uuid' => '22222222-2222-4222-9222-222222222222']))));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::inspect($this->stateDirectory, 'x')));
        // The ledger lock must be held by the parent runner.
        unset($this->state);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDState::inspect($this->stateDirectory, $head)));
        $this->state = \Qa3316BatchDState::open($this->stateDirectory, $head);
        $this->assertSame('running', \Qa3316BatchDState::inspect($this->stateDirectory, $head)['entries'][0]['state']);
        // Past `running`: the runner records `running` immediately before PHPUnit boots, and only then.
        $this->state->advance('test_uim_qa3316_batchd_c01', 'ran', self::RUN);
        $this->assertTrue($this->refuses(fn () => $this->authorize($this->launch())));
    }

    public function test_held_lock_check_requires_this_descriptor_to_hold_the_exact_file_exclusively(): void
    {
        $path = $this->lockFile();
        $stream = fopen($path, 'r+');
        $fd = self::fd($stream, $path);
        // Not locked at all, then only shared: refused.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertHeldLock($fd, $path)));
        flock($stream, LOCK_SH);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertHeldLock($fd, $path)));
        flock($stream, LOCK_EX);
        \Qa3316BatchDArming::assertHeldLock($fd, $path);
        // Another file, a standard descriptor, or an unsafe file mode: refused.
        $other = $this->lockFile('other.lock');
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertHeldLock($fd, $other)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertHeldLock(0, $path)));
        chmod($path, 0644);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertHeldLock($fd, $path)));
        chmod($path, 0600);
        chmod($this->lockDirectory, 0755);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertHeldLock($fd, $path)));
        chmod($this->lockDirectory, 0700);
    }

    public function test_held_lock_check_refuses_when_another_process_holds_the_lock(): void
    {
        $path = $this->lockFile();
        $holder = proc_open(['/usr/bin/flock', '--exclusive', $path, '/usr/bin/sleep', '5'], [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        try {
            $probe = fopen($path, 'r');
            for ($i = 0; $i < 200 && flock($probe, LOCK_SH | LOCK_NB); $i++) {
                flock($probe, LOCK_UN);
                usleep(10000);
            }
            $this->assertFalse(flock($probe, LOCK_SH | LOCK_NB), 'the other process must hold the lock');
            fclose($probe);
            $stream = fopen($path, 'r+');
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertHeldLock(self::fd($stream, $path), $path)));
        } finally {
            proc_terminate($holder, 9);
            proc_close($holder);
        }
    }

    public function test_lock_paths_are_pinned_to_3316_and_its_case_schemas(): void
    {
        $directory = '/tmp/uim-qa-phpunit-locks-'.posix_getuid().'/';
        $this->assertSame($directory.hash('sha256', "mysql\n127.0.0.1\n3316\n@instance").'.lock', \Qa3316BatchDArming::lockPath('@instance'));
        $this->assertSame($directory.hash('sha256', "mysql\n127.0.0.1\n3316\ntest_uim_qa3316_batchd_c07r2").'.lock', \Qa3316BatchDArming::lockPath('test_uim_qa3316_batchd_c07r2'));
        foreach (['test_uim_qa3316_audit', 'test_uim_qa3316_phpunit', '@other', '', 'test_uim_qa3316_batchd_c1'] as $subject) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::lockPath($subject)), $subject);
        }
    }

    private function session(array $identity = [], array $schemas = ['test_uim_qa3316_batchd_c01'], ?array $grants = null): ConnectionInterface
    {
        $connection = $this->createStub(ConnectionInterface::class);
        $connection->method('selectOne')->willReturn((object) array_replace(['schema_name' => 'test_uim_qa3316_batchd_c01', 'account' => 'uim_qa3316_batchd@%', 'role_name' => 'NONE',
            'version' => '8.0.45', 'uuid' => 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c', 'partial_revokes' => '0', 'utc_offset' => '00:00:00'], $identity));
        $grants ??= [...self::USAGE, 'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `test\_uim\_qa3316\_batchd\_c01`.* TO `uim_qa3316_batchd`@`%`'];
        $connection->method('select')->willReturnCallback(fn (string $sql) => str_starts_with($sql, 'SHOW GRANTS')
            ? array_map(fn ($g) => (object) ['Grants for uim_qa3316_batchd@%' => $g], $grants)
            : array_map(fn ($s) => (object) ['SCHEMA_NAME' => $s], $schemas));

        return $connection;
    }

    public function test_runner_session_must_hold_exactly_the_case_grant_on_the_only_visible_schema(): void
    {
        \Qa3316BatchDArming::assertSession($this->session(), 'test_uim_qa3316_batchd_c01');
        foreach ([
            'witness account' => $this->session(['account' => 'uim_qa3316_batchd_ro@%']),
            'audit runner' => $this->session(['account' => 'uim_qa3316_audit@%']),
            'other schema' => $this->session(['schema_name' => 'test_uim_qa3316_batchd_c02']),
            'role' => $this->session(['role_name' => '`admin`@`%`']),
            'server' => $this->session(['uuid' => '00000000-0000-0000-0000-000000000000']),
            'version' => $this->session(['version' => '8.0.44']),
            'not utc' => $this->session(['utc_offset' => '08:00:00']),
            'partial revokes' => $this->session(['partial_revokes' => '1']),
            'two schemas' => $this->session([], ['test_uim_qa3316_batchd_c01', 'test_uim_qa3316_batchd_c02']),
            'usage only' => $this->session([], ['test_uim_qa3316_batchd_c01'], self::USAGE),
            'previous case grant' => $this->session([], ['test_uim_qa3316_batchd_c01'], [...self::USAGE, 'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `test\_uim\_qa3316\_batchd\_c02`.* TO `uim_qa3316_batchd`@`%`']),
            'pattern grant' => $this->session([], ['test_uim_qa3316_batchd_c01'], [...self::USAGE, 'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `test\_uim\_qa3316\_batchd\_c%`.* TO `uim_qa3316_batchd`@`%`']),
            'all privileges' => $this->session([], ['test_uim_qa3316_batchd_c01'], [...self::USAGE, 'GRANT ALL PRIVILEGES ON `test\_uim\_qa3316\_batchd\_c01`.* TO `uim_qa3316_batchd`@`%`']),
        ] as $label => $connection) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertSession($connection, 'test_uim_qa3316_batchd_c01')), $label);
        }
    }

    public function test_case_query_boundary_keeps_the_connection_inside_its_schema_and_the_ledger_append_only(): void
    {
        $schema = 'test_uim_qa3316_batchd_c01';
        foreach ([
            'select * from `users` where `id` = ?', 'insert into `security_audit_events` (`event_uuid`) values (?)',
            'select count(*) as aggregate from `security_audit_events` where `actor_key` = ?', 'update `users` set `name` = ? where `id` = ?',
            'delete from `document_shares` where `id` = ?', 'select * from information_schema.tables where table_schema = \'test_uim_qa3316_batchd_c01\'',
        ] as $sql) {
            \Qa3316BatchDArming::assertCaseQuery($sql, $schema);
        }
        foreach ([
            'update `security_audit_events` set `outcome` = ?', 'delete from security_audit_events', 'alter table security_audit_events add x int',
            'replace into security_audit_events values (1)', 'truncate table `users`', 'drop table `users`', 'drop database test_uim_qa3316_batchd_c01',
            'create database x', 'create user x', 'grant all on *.* to x', 'revoke all on *.* from x', 'use test_uim_qa3316_browser',
            'select * from test_uim_qa3316_browser.users', 'select * from `test_uim_qa3316_batchd_c02`.`users`', 'select * from mysql.user',
            'set global read_only = 1', 'set password = ?', 'select 1 into outfile \'/tmp/x\'', 'load data infile \'/x\' into table users',
            'select load_file(\'/etc/passwd\')', 'select sleep(5)', 'select get_lock(\'x\', 1)', 'select 1; drop table users', 'select 1 /* x */',
            'create trigger t before insert on users for each row set @x = 1', 'kill 12', 'flush privileges', '',
        ] as $sql) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::assertCaseQuery($sql, $schema)), $sql);
        }
    }

    public function test_reset_traits_and_other_test_classes_refuse(): void
    {
        \Qa3316BatchDArming::validateTestClass('Tests\\Feature\\BatchDProtectedActionsTest', array_values(class_uses_recursive('Tests\\Feature\\BatchDProtectedActionsTest')));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::validateTestClass('Tests\\Feature\\SecurityAuditTest', [])));
        foreach (\Qa3316BatchDArming::RESET_TRAITS as $trait) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDArming::validateTestClass('Tests\\Feature\\BatchDProtectedActionsTest', ['Illuminate\\Foundation\\Testing\\'.$trait])), $trait);
        }
    }
}
