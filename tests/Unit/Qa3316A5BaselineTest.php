<?php

namespace Tests\Unit;

use App\Support\IsolatedQaContactProvider;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Offline only: A-5 contracts over synthetic values. No database, Docker, credential, lock or app boot. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316A5BaselineTest extends TestCase
{
    private const SOURCE = 'b83db69cb41a14ce65d41ae2812cec8ad0cf2febdc41a2d852ffad65f9dc357a';

    private const NOW = 1800000000;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/vendor/autoload.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-baseline.php';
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

    /** @return array<string, string> */
    private static function launch(string $mode = 'baseline'): array
    {
        return ['operation' => 'a5-baseline', 'mode' => $mode, 'approval_id' => 'UIM-QA-A5-SYNTHETIC-01',
            'expires_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW + 1800), 'source_sha256' => self::SOURCE,
            'run_uuid' => '0b7f6f0e-6f39-4c0a-9d43-6a0f3f0a2b11'];
    }

    /** @return array<string, string> */
    private static function runnerEnv(): array
    {
        return ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3316',
            'DB_DATABASE' => 'test_uim_qa3316_audit', 'DB_USERNAME' => 'uim_qa3316_audit', 'DB_PASSWORD' => str_repeat('r', 40),
            'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET' => '1', 'UIM_QA_INSTANCE_LOCK_FD' => '3', 'UIM_QA_LOCK_FD' => '4'];
    }

    /** @return array<string, string> */
    private static function witnessEnv(): array
    {
        return ['UIM_QA_WITNESS_USERNAME' => 'uim_qa3316_audit_ro', 'UIM_QA_WITNESS_PASSWORD' => str_repeat('w', 40),
            'UIM_QA_INSTANCE_LOCK_FD' => '3', 'UIM_QA_APPROVED_SOURCE_SHA256' => self::SOURCE];
    }

    public function test_dispatch_is_armed_and_refuses_an_invalid_runtime_before_reading_anything(): void
    {
        $this->assertTrue(\Qa3316A5Baseline::ARMED);
        foreach (['baseline', 'witness-pre-run', 'witness-post-run', 'witness-post-verify', 'apply-and-test'] as $mode) {
            putenv('UIM_QA_A5_RUNTIME_DIR=/nonexistent/a5-baseline-qa-probe');
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::dispatch($mode)), $mode);
        }
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-baseline.php');
        $dispatch = substr($source, strpos($source, 'public static function dispatch('));
        $this->assertLessThan(strpos($dispatch, 'getenv('), strpos($dispatch, 'self::require(self::ARMED);'));
        exec(escapeshellarg(PHP_BINARY).' -n '.escapeshellarg(dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-baseline.php').' 2>&1', $output, $status);
        $this->assertSame(2, $status);
    }

    public function test_launch_binds_operation_mode_window_source_and_run(): void
    {
        \Qa3316A5Baseline::authorize(self::launch(), 'baseline', self::SOURCE, self::NOW);
        \Qa3316A5Baseline::authorize(self::launch('witness-pre-run'), 'witness-pre-run', self::SOURCE, self::NOW);
        $this->addToAssertionCount(2);
    }

    public function test_launch_refusals(): void
    {
        $launch = self::launch();
        foreach ([
            'reordered keys' => [array_reverse($launch, true), 'baseline'],
            'other operation' => [array_replace($launch, ['operation' => 'a6-apply-and-test']), 'baseline'],
            'mode mismatch' => [$launch, 'witness-pre-run'],
            'unknown mode' => [array_replace($launch, ['mode' => 'apply-and-test']), 'apply-and-test'],
            'bad approval id' => [array_replace($launch, ['approval_id' => 'short']), 'baseline'],
            'expired' => [array_replace($launch, ['expires_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW - 1)]), 'baseline'],
            'window over one hour' => [array_replace($launch, ['expires_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW + 3601)]), 'baseline'],
            'non-UTC expiry' => [array_replace($launch, ['expires_at' => gmdate('Y-m-d\TH:i:s+00:00', self::NOW + 60)]), 'baseline'],
            'other source' => [array_replace($launch, ['source_sha256' => str_repeat('a', 64)]), 'baseline'],
            'uppercase source' => [array_replace($launch, ['source_sha256' => strtoupper(self::SOURCE)]), 'baseline'],
            'bad run uuid' => [array_replace($launch, ['run_uuid' => 'not-a-uuid']), 'baseline'],
            'integer value' => [array_replace($launch, ['run_uuid' => 7]), 'baseline'],
        ] as $label => [$candidate, $mode]) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::authorize($candidate, $mode, self::SOURCE, self::NOW)), $label);
        }
        // The runtime check refuses anything but the private /tmp/opencode A-5 runtime.
        foreach (['/tmp/opencode/security-audit-qa-x1y2z3', '/tmp/a5-baseline-qa-x1y2z3', '/tmp/opencode/a5-baseline-qa-../x'] as $path) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertRuntime($path)), $path);
        }
    }

    public function test_runner_environment_is_exactly_the_stage_one_runner(): void
    {
        \Qa3316A5Baseline::assertRunnerEnvironment(self::runnerEnv());
        foreach ([
            'witness secret' => ['UIM_QA_WITNESS_PASSWORD' => str_repeat('w', 40)],
            'approved baseline' => ['UIM_QA_APPROVED_BASELINE_SHA256' => str_repeat('a', 64)],
            'test authority' => ['UIM_QA_ALLOW_TESTS' => '1'],
            'migration-runner authority' => ['UIM_QA_ALLOW_MIGRATIONS' => '1'],
            'url' => ['DB_URL' => 'mysql://x'],
            'socket' => ['DB_SOCKET' => '/run/mysqld.sock'],
            'fixtures' => ['UIM_QA_ALLOW_UAT_FIXTURES' => '1'],
            'refused schema' => ['DB_DATABASE' => 'test_uim_qa3316_phpunit'],
            'batch d schema' => ['DB_DATABASE' => 'test_uim_qa3316_batchd_c01'],
            'witness as runner' => ['DB_USERNAME' => 'uim_qa3316_audit_ro'],
            'other port' => ['DB_PORT' => '3315'],
            'other host' => ['DB_HOST' => 'localhost'],
            'no wrapper gate' => ['UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET' => ''],
            'no instance lock' => ['UIM_QA_INSTANCE_LOCK_FD' => ''],
            'php injection' => ['PHP_INI_SCAN_DIR' => '/tmp'],
            'production env' => ['APP_ENV' => 'production'],
        ] as $label => $override) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertRunnerEnvironment(array_replace(self::runnerEnv(), $override))), $label);
        }
    }

    public function test_witness_environment_carries_no_runner_credential_lock_or_gate(): void
    {
        \Qa3316A5Baseline::assertWitnessEnvironment(self::witnessEnv());
        foreach ([
            'runner password' => ['DB_PASSWORD' => str_repeat('r', 40)],
            'runner handoff field' => ['UIM_QA_PHPUNIT_PASSWORD' => str_repeat('r', 40)],
            'schema lock' => ['UIM_QA_LOCK_FD' => '4'],
            'runner wrapper gate' => ['UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET' => '1'],
            'approved baseline' => ['UIM_QA_APPROVED_BASELINE_SHA256' => str_repeat('a', 64)],
            'runner identity' => ['UIM_QA_WITNESS_USERNAME' => 'uim_qa3316_audit'],
            'short secret' => ['UIM_QA_WITNESS_PASSWORD' => 'short'],
            'no instance lock' => ['UIM_QA_INSTANCE_LOCK_FD' => '0'],
        ] as $label => $override) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertWitnessEnvironment(array_replace(self::witnessEnv(), $override))), $label);
        }
    }

    public function test_locks_are_the_exact_inherited_3316_files_and_are_never_acquired_here(): void
    {
        $instance = \Qa3316A5Baseline::lockPath('@instance');
        $this->assertSame('/tmp/uim-qa-phpunit-locks-'.posix_getuid().'/'.\Qa3316A3Provision::lockName(), $instance);
        $this->assertStringEndsWith(hash('sha256', "mysql\n127.0.0.1\n3316\ntest_uim_qa3316_audit").'.lock', \Qa3316A5Baseline::lockPath('test_uim_qa3316_audit'));
        foreach (['test_uim_qa3316_phpunit', '@other', 'test_uim_qa3316_batchd_c01'] as $subject) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::lockPath($subject)), $subject);
        }
        $scratch = tmpfile();
        $fd = null;
        foreach (scandir('/proc/self/fd') as $entry) {
            if (ctype_digit($entry) && @realpath('/proc/self/fd/'.$entry) === stream_get_meta_data($scratch)['uri']) {
                $fd = (int) $entry;
            }
        }
        $this->assertIsInt($fd);
        $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertHeldLock($fd, $instance)), 'descriptor of another file');
        $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertHeldLock(2, $instance)), 'standard descriptor');
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-baseline.php');
        $this->assertStringNotContainsString('LOCK_UN', $source);
        $this->assertSame(1, substr_count($source, 'flock($own, LOCK_EX | LOCK_NB)'));
    }

    public function test_evidence_is_durable_private_write_once_and_never_removed(): void
    {
        foreach (['/tmp', '/dev/shm', dirname(__DIR__, 2).'/storage'] as $directory) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertEvidenceLocation($directory)), $directory);
        }
        $directory = sys_get_temp_dir().'/a5-write-once-'.bin2hex(random_bytes(6));
        mkdir($directory, 0700);
        \Qa3316A5Baseline::writeOnce($directory, 'a5-baseline-receipt.json', "{}\n");
        $this->assertSame(0600, fileperms($directory.'/a5-baseline-receipt.json') & 0777);
        $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::writeOnce($directory, 'a5-baseline-receipt.json', "{\"x\":1}\n")), 'overwrite');
        $this->assertSame("{}\n", file_get_contents($directory.'/a5-baseline-receipt.json'));
        $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::writeOnce($directory, 'credentials.env', 'x')), 'unknown artifact');
        $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::writeOnce($directory, 'a5-witness-pre-run.json', '')), 'empty');
        unlink($directory.'/a5-baseline-receipt.json');
        rmdir($directory);
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-baseline.php');
        $this->assertSame(1, substr_count($source, '$handle = fopen($directory, \'r\');'), 'directory fsync after each write');
        $this->assertSame(1, substr_count($source, 'self::require(fsync($handle));'), 'directory fsync is checked');
        foreach (['unlink(', 'rmdir(', 'rename(', 'ftruncate(', "'w'", 'DROP ', 'TRUNCATE', 'REVOKE', 'proc_open', 'shell_exec', 'exec('] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
    }

    public function test_receipt_and_failure_are_secret_free_and_approve_nothing(): void
    {
        $receipt = \Qa3316A5Baseline::receipt(self::launch(), self::NOW);
        $this->assertSame('baseline-loaded', $receipt['outcome']);
        $this->assertSame(\Qa3316AuditWitness::NOT_APPROVED, $receipt['approval']);
        $this->assertFalse($receipt['cleanup']);
        $this->assertSame(52, $receipt['migrations']);
        $this->assertFalse($receipt['ledger_present']);
        $this->assertStringContainsString('90 days', $receipt['retention']);
        $this->assertArrayNotHasKey('baseline_fingerprint', $receipt);
        $this->assertStringNotContainsString('password', strtolower(json_encode($receipt)));
        $failure = \Qa3316A5Baseline::failure(self::launch(), 'baseline-refused');
        $this->assertSame(['failed', false, 'owner-review'], [$failure['outcome'], $failure['cleanup'], $failure['next_step']]);
        foreach (['retry-baseline', 'replay', 'Bad Reason', 'x'] as $reason) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::failure(self::launch(), $reason)), $reason);
        }
    }

    public function test_witness_runs_only_after_this_runs_complete_receipt(): void
    {
        $launch = self::launch('witness-pre-run');
        $receipt = \Qa3316A5Baseline::receipt(self::launch(), self::NOW);
        \Qa3316A5Baseline::assertWitnessReady($receipt, false, false, $launch);
        foreach ([
            'failure recorded' => [$receipt, true, false, $launch],
            'already collected' => [$receipt, false, true, $launch],
            'no receipt' => [null, false, false, $launch],
            'other run' => [$receipt, false, false, array_replace($launch, ['run_uuid' => '1b7f6f0e-6f39-4c0a-9d43-6a0f3f0a2b11'])],
            'other approval' => [$receipt, false, false, array_replace($launch, ['approval_id' => 'UIM-QA-A5-SYNTHETIC-02'])],
            'other source' => [$receipt, false, false, array_replace($launch, ['source_sha256' => str_repeat('b', 64)])],
            'failed outcome' => [array_replace($receipt, ['outcome' => 'failed']), false, false, $launch],
            'cleaned up' => [array_replace($receipt, ['cleanup' => true]), false, false, $launch],
            'extra field' => [$receipt + ['approved' => true], false, false, $launch],
        ] as $label => $arguments) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertWitnessReady(...$arguments)), $label);
        }
    }

    /**
     * Witness evidence from a fake read-only session (pre-run without, post-run with the ledger).
     *
     * @param  array<string, array{0: string, 1: int}>  $extra
     * @return array<string, mixed>
     */
    private static function evidence(bool $ledger, int $users = 0, array $extra = [], ?string $addedMigration = null, string $ledgerSalts = 'abc'): array
    {
        $tables = ['folders' => ["CREATE TABLE `folders` (\n  `id` bigint unsigned NOT NULL\n) ENGINE=InnoDB", 4],
            'migrations' => ["CREATE TABLE `migrations` (\n  `id` int unsigned NOT NULL\n) ENGINE=InnoDB", 2],
            'users' => ["CREATE TABLE `users` (\n  `id` bigint unsigned NOT NULL\n) ENGINE=InnoDB", $users]];
        $tables = array_replace($tables, $extra);
        $migrations = [['id' => 1, 'migration' => '0001_01_01_000000_create_users_table', 'batch' => 1],
            ['id' => 2, 'migration' => '2026_01_01_000000_create_folders_table', 'batch' => 1]];
        $rows = [];
        if ($ledger) {
            $tables['security_audit_events'] = ["CREATE TABLE `security_audit_events` (\n  `id` bigint unsigned NOT NULL\n) ENGINE=InnoDB", strlen($ledgerSalts)];
            $tables['migrations'][1] = 3;
            $migrations[] = ['id' => 3, 'migration' => $addedMigration ?? '2026_11_05_230000_create_security_audit_events_table', 'batch' => 2];
            $rows = array_map(fn (int $i) => [$i + 1, hash('sha256', $ledgerSalts[$i])], array_keys(str_split($ledgerSalts)));
        }
        ksort($tables);
        $query = function (string $sql) use ($tables, $migrations, $rows): array {
            if (str_starts_with($sql, 'SELECT DATABASE() AS schema_name')) {
                return [['schema_name' => 'test_uim_qa3316_audit', 'account' => 'uim_qa3316_audit_ro@%', 'role_name' => 'NONE', 'version' => '8.0.45',
                    'server_uuid' => 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c', 'partial_revokes' => 0, 'utc_offset' => '00:00:00']];
            }
            if (str_contains($sql, 'information_schema.SCHEMATA')) {
                return [['SCHEMA_NAME' => 'test_uim_qa3316_audit']];
            }
            if ($sql === 'SHOW GRANTS FOR CURRENT_USER()') {
                return [['g' => 'GRANT USAGE ON *.* TO `uim_qa3316_audit_ro`@`%`'], ['g' => 'GRANT SELECT, SHOW VIEW ON `test\_uim\_qa3316\_audit`.* TO `uim_qa3316_audit_ro`@`%`']];
            }
            if (str_contains($sql, 'FROM information_schema.TABLES')) {
                return array_map(fn ($n) => ['TABLE_NAME' => $n, 'TABLE_TYPE' => 'BASE TABLE', 'ENGINE' => 'InnoDB'], array_keys($tables));
            }
            if (preg_match('/\ASHOW CREATE TABLE `([a-z_]+)`\z/', $sql, $m) === 1) {
                return [['Create Table' => $tables[$m[1]][0]]];
            }
            if (preg_match('/\ASELECT COUNT\(\*\) AS row_count FROM `([a-z_]+)`\z/', $sql, $m) === 1) {
                return [['row_count' => $tables[$m[1]][1]]];
            }
            if (str_contains($sql, 'information_schema.TRIGGERS') || str_contains($sql, 'information_schema.EVENTS')) {
                return [['object_count' => 0]];
            }
            if ($sql === 'SELECT id, migration, batch FROM migrations ORDER BY id') {
                return $migrations;
            }
            if (str_contains($sql, 'information_schema.COLUMNS')) {
                return array_map(fn ($c) => ['COLUMN_NAME' => $c], ['id', ...array_map(fn ($i) => 'column_'.$i, range(2, 24))]);
            }
            if (str_starts_with($sql, 'SELECT id, SHA2(JSON_ARRAY(')) {
                return array_map(fn ($row) => ['id' => $row[0], 'row_digest' => $row[1]], $rows);
            }
            throw new \LogicException('unexpected statement');
        };

        return \Qa3316AuditWitness::collect($query, $ledger ? 'post-run' : 'pre-run', '2026-11-17T10:00:00Z');
    }

    public function test_a_witness_binds_to_the_baseline_run_not_a_new_launcher_run(): void
    {
        // R-1: each launcher invocation is its own process; the witness launch carries the receipt's run id.
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-launch.sh');
        $this->assertStringContainsString("run_uuid = receipt.get('run_uuid')", $source);
        $this->assertStringContainsString("'run_uuid': run_uuid}", $source);
        $this->assertSame(1, substr_count($source, 'uuid.uuid4()'));
        $receipt = \Qa3316A5Baseline::receipt(self::launch(), self::NOW);
        $fresh = array_replace(self::launch('witness-pre-run'), ['run_uuid' => '9b7f6f0e-6f39-4c0a-9d43-6a0f3f0a2b11']);
        $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertWitnessReady($receipt, false, false, $fresh)));
    }

    public function test_post_run_witness_needs_this_runs_receipt_and_pre_run_evidence_once(): void
    {
        $receipt = \Qa3316A5Baseline::receipt(self::launch(), self::NOW);
        // A-7 is a later window: a different approval id is expected, the run and source are not.
        $launch = array_replace(self::launch('witness-post-run'), ['approval_id' => 'UIM-QA-A7-SYNTHETIC-01']);
        $pre = self::evidence(false);
        \Qa3316A5Baseline::assertPostRunReady($receipt, $pre, false, false, $launch);
        foreach ([
            'no receipt' => [null, $pre, false, false, $launch],
            'no pre-run evidence' => [$receipt, null, false, false, $launch],
            'post-run as pre-run' => [$receipt, self::evidence(true), false, false, $launch],
            'tampered pre-run fingerprint' => [$receipt, array_replace($pre, ['baseline_fingerprint' => str_repeat('0', 64)]), false, false, $launch],
            'failure recorded' => [$receipt, $pre, true, false, $launch],
            'already collected' => [$receipt, $pre, false, true, $launch],
            'other run' => [$receipt, $pre, false, false, array_replace($launch, ['run_uuid' => '1b7f6f0e-6f39-4c0a-9d43-6a0f3f0a2b11'])],
            'other source' => [$receipt, $pre, false, false, array_replace($launch, ['source_sha256' => str_repeat('c', 64)])],
        ] as $label => $arguments) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertPostRunReady(...$arguments)), $label);
        }
    }

    public function test_post_run_shape_is_exactly_the_pre_run_plus_the_ledger(): void
    {
        $pre = self::evidence(false);
        \Qa3316A5Baseline::assertPostRunConsistent($pre, self::evidence(true, 5));
        $this->assertNotSame($pre['baseline_fingerprint'], self::evidence(true)['baseline_fingerprint']);
        $changed = ['folders' => ["CREATE TABLE `folders` (\n  `id` bigint unsigned NOT NULL\n) ENGINE=InnoDB", 5]];
        foreach ([
            'no ledger' => [$pre, $pre],
            'extra table' => [$pre, self::evidence(true, 0, ['sessions' => ["CREATE TABLE `sessions` (\n  `id` int NOT NULL\n) ENGINE=InnoDB", 0]])],
            'row count changed' => [$pre, self::evidence(true, 0, $changed)],
            'other migration added' => [$pre, self::evidence(true, 0, [], '2026_12_01_000000_unreviewed')],
            'ledger already present before' => [self::evidence(true), self::evidence(true)],
        ] as $label => [$before, $after]) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertPostRunConsistent($before, $after)), $label);
        }
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-baseline.php');
        $collect = substr($source, strpos($source, 'private static function collectWitness('));
        $this->assertLessThan(strpos($collect, 'self::writeOnce('), strpos($collect, 'self::assertPostRunConsistent($preRun, $collected);'));
    }

    public function test_post_verify_recheck_proves_earlier_ledger_rows_unchanged_and_growth_only(): void
    {
        $postRun = self::evidence(true);
        \Qa3316A5Baseline::assertPostVerifyConsistent($postRun, self::evidence(true, 4, [], null, 'abcde'));
        \Qa3316A5Baseline::assertPostVerifyConsistent($postRun, $postRun);
        $changed = ['folders' => ["CREATE TABLE `folders` (\n  `id` bigint unsigned NOT NULL\n) ENGINE=InnoDB", 9]];
        foreach ([
            'earlier row changed' => self::evidence(true, 0, [], null, 'abXde'),
            'ledger shrank' => self::evidence(true, 0, [], null, 'ab'),
            'row count changed' => self::evidence(true, 0, $changed),
            'pre-run shape' => self::evidence(false),
            'other migration' => self::evidence(true, 0, [], '2026_12_01_000000_unreviewed'),
        ] as $label => $after) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertPostVerifyConsistent($postRun, $after)), $label);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::assertPostVerifyConsistent(self::evidence(false), $postRun)), 'no post-run');
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-baseline.php');
        $collect = substr($source, strpos($source, 'private static function collectWitness('));
        $this->assertLessThan(strpos($collect, 'self::writeOnce('), strpos($collect, 'self::assertPostVerifyConsistent($postRun, $collected);'));
        $this->assertLessThan(strpos($collect, 'new PDO('), strpos($collect, "\$postRun = self::readEvidence(\$evidence, self::EVIDENCE['post-run']);"));
    }

    public function test_connection_profile_is_the_only_exact_runner_connection(): void
    {
        $profile = \Qa3316A5Baseline::connectionProfile('synthetic-secret');
        $this->assertSame(['mysql'], array_keys($profile['connections']));
        $mysql = $profile['connections']['mysql'];
        foreach (['host' => '127.0.0.1', 'port' => '3316', 'database' => 'test_uim_qa3316_audit', 'username' => 'uim_qa3316_audit',
            'strict' => true, 'timezone' => '+00:00', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'] as $key => $value) {
            $this->assertSame($value, $mysql[$key], $key);
        }
        foreach (['url', 'unix_socket', 'read', 'write', 'options', 'modes'] as $key) {
            $this->assertArrayNotHasKey($key, $mysql, $key);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316A5Baseline::connectionProfile('')));
    }

    public function test_isolated_container_is_bare_wired_and_the_contact_provider_accepts_it(): void
    {
        $container = \Qa3316A5Baseline::isolatedContainer(str_repeat('p', 40));
        $this->assertSame(Container::class, $container::class);
        $this->assertSame($container, Container::getInstance());
        $this->assertSame('testing', $container->get('env'));
        $config = $container->get('config');
        $this->assertInstanceOf(Repository::class, $config);
        $this->assertFalse($config->get('committees.allow_demo'));
        $resolver = $container->get('db');
        $this->assertInstanceOf(DatabaseManager::class, $resolver);
        $this->assertSame($container, Facade::getFacadeApplication());
        $this->assertSame($resolver, DB::getFacadeRoot());
        $this->assertSame($resolver, Model::getConnectionResolver());
        $this->assertNull(Model::getEventDispatcher());

        $records = IsolatedQaContactProvider::scope($container, fn () => IsolatedQaContactProvider::current());
        $this->assertCount(4, $records);
        $this->assertSame('qa-council@example.invalid', $records[0]['email']);
        $this->assertSame(['council', 'qa-cfim', 'qa-chear', 'qa-cads'], array_column($records, 'key'));
    }

    public function test_witness_connection_is_opened_only_after_readiness_and_as_the_witness(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-baseline.php');
        $this->assertSame(1, substr_count($source, 'new PDO('));
        $collect = substr($source, strpos($source, 'private static function collectWitness('));
        $this->assertLessThan(strpos($collect, 'new PDO('), strpos($collect, 'self::assertWitnessReady('));
        $this->assertStringContainsString("Qa3316AuditProfile::WITNESS, self::env('UIM_QA_WITNESS_PASSWORD')", $collect);
        $this->assertStringContainsString('Qa3316AuditWitness::collect(Qa3316AuditWitness::pdoQuery($pdo), $phase,', $collect);
        $this->assertStringContainsString("\$phase = \$mode === 'witness-pre-run' ? 'pre-run' : 'post-run';", $source);
        // The baseline is the reviewed profile loader; no second loader or migration call exists.
        $this->assertSame(1, substr_count($source, 'Qa3316AuditProfile::baseline($container'));
        $this->assertStringNotContainsString("'migrate'", $source);
        $this->assertStringNotContainsString('make(Kernel::class)', $source);
        $this->assertStringNotContainsString('bootstrap/app.php', $source);
    }
}
