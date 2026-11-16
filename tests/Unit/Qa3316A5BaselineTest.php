<?php

namespace Tests\Unit;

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

    public function test_dispatch_refuses_while_unarmed_before_reading_anything(): void
    {
        $this->assertFalse(\Qa3316A5Baseline::ARMED);
        foreach (['baseline', 'witness-pre-run', 'apply-and-test'] as $mode) {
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

    public function test_witness_connection_is_opened_only_after_readiness_and_as_the_witness(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a5-baseline.php');
        $this->assertSame(1, substr_count($source, 'new PDO('));
        $collect = substr($source, strpos($source, 'private static function collectWitness('));
        $this->assertLessThan(strpos($collect, 'new PDO('), strpos($collect, 'self::assertWitnessReady('));
        $this->assertStringContainsString("Qa3316AuditProfile::WITNESS, self::env('UIM_QA_WITNESS_PASSWORD')", $collect);
        $this->assertStringContainsString("Qa3316AuditWitness::collect(Qa3316AuditWitness::pdoQuery(\$pdo), 'pre-run'", $collect);
        // The baseline is the reviewed profile loader; no second loader or migration call exists.
        $this->assertSame(1, substr_count($source, 'Qa3316AuditProfile::baseline($app'));
        $this->assertStringNotContainsString("'migrate'", $source);
    }
}
