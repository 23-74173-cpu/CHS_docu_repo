<?php

require_once __DIR__.'/security-audit-bootstrap.php';
require_once __DIR__.'/qa3316-batch-d-arming.php';
require_once __DIR__.'/qa3316-batch-d-baseline.php';
require_once __DIR__.'/qa3316-batch-d-lifecycle.php';

/**
 * Phase 8.10 R3-03: the Batch D 3316 case runner. PREPARATION ONLY, UNREACHABLE.
 *
 * main() refuses before parsing arguments, reading the environment, touching a lock or file,
 * because Qa3316BatchDArming::ARMED is false. Enabling it requires the reviewed arming patch
 * (D-1) and a single-use owner approval; no flag or environment value can arm it.
 *
 * Once armed and only then, one process runs exactly one case: it reads the owner-written
 * launch and baseline receipt, requires the approved source digest and unexpired window,
 * requires the owner-custodied ledger head, requires the inherited exclusive instance and
 * per-case locks, and executes PHPUnit with the one anchored selection. It never retries,
 * never provisions or reuses a schema, never revokes a grant and never selects a second test.
 */
final class Qa3316BatchDRunner
{
    public static function main(array $arguments): int
    {
        if (! Qa3316BatchDArming::ARMED) {
            fwrite(STDERR, "Batch D runner refused: the harness is unarmed (ARMED = false). No case, database, lock or file was touched.\n");

            return 2;
        }
        umask(0077);
        date_default_timezone_set('UTC');
        $root = dirname(__DIR__, 2);
        try {
            [$case, $attempt] = self::parse($arguments);
            $runtime = self::env('UIM_QA_BATCHD_RUNTIME_DIR');
            $state = self::env('UIM_QA_BATCHD_STATE_DIR');
            $heads = self::env('UIM_QA_BATCHD_HEAD_DIR');
            $custody = Qa3316BatchDHeadCustodyPolicy::live(self::env('UIM_QA_BATCHD_HEAD_OWNER_UID'));
            $source = SecurityAuditRuntime::fingerprint($root);
            $selection = [Qa3316BatchD::SELECTION, '--filter', Qa3316BatchD::selector($case)];
            // Hold the state ledger's exclusive lock for the whole case. authorize() and the
            // booted PHPUnit child inspect the ledger and require exactly this holder; without
            // it the armed path would refuse before boot.
            $launch = Qa3316BatchDArming::readLaunch($runtime);
            $ledger = Qa3316BatchDState::open($state, $launch['ledger_head']);
            $plan = Qa3316BatchDArming::authorize($launch, $runtime, $selection, $source, time(), $state, $heads, $custody);
            self::require($plan['case'] === $case && $plan['attempt'] === $attempt);
            // Inherited, exclusive instance window and this case's schema lock.
            Qa3316BatchDArming::assertHeldLock(self::descriptor('UIM_QA_INSTANCE_LOCK_FD'), Qa3316BatchDArming::lockPath('@instance'));
            Qa3316BatchDArming::assertHeldLock(self::descriptor('UIM_QA_LOCK_FD'), Qa3316BatchDArming::lockPath($plan['schema']));
            $retry = getenv('UIM_QA_BATCHD_RETRY_APPROVAL_ID');
            $retry = is_string($retry) && $retry !== '' ? $retry : null;
            $baseline = Qa3316BatchDBaseline::plan($case, $attempt, self::launchField($runtime, 'approval_id'),
                self::launchField($runtime, 'expires_at'), time(), $retry);
            Qa3316BatchDBaseline::assertReceipt(self::receipt($runtime), $baseline, $source, time());
            self::assertNoAmbientOverrides();
            // A pre-existing or half-written handoff would block the result only after the
            // case had already run; refuse it now, before PHPUnit.
            self::assertNoHandoffs($runtime);
            $status = self::phpunit($root, $selection);
            // `ran` and `failed` both keep the active slot. Only the owner may advance to
            // `witnessed` and then `revoked`/`failed-revoked` after the separate D-4 checks.
            $ledger->advance($plan['schema'], $status === 0 ? 'ran' : 'failed', $plan['run_uuid']);
            $now = time();
            $result = ['format' => Qa3316BatchDLifecycle::RESULT_FORMAT, 'case' => $plan['case'], 'attempt' => $plan['attempt'],
                'schema' => $plan['schema'], 'run_uuid' => $plan['run_uuid'], 'source_sha256' => $source,
                'head_before' => $launch['ledger_head'], 'head_after' => $ledger->head(), 'exit_status' => $status,
                'finished_at' => gmdate('Y-m-d\TH:i:s\Z', $now), 'witness' => Qa3316BatchDLifecycle::WITNESS_PENDING];
            Qa3316BatchDLifecycle::assertResult($result, $plan, $source, $launch['ledger_head'], $now);
            $bytes = Qa3316BatchDLifecycle::encode($result);
            self::writePrivateFile($runtime, 'result.json', $bytes);
            $witness = Qa3316BatchDLifecycle::witnessHandoff($result, hash('sha256', $bytes), gmdate('Y-m-d\TH:i:s\Z', $now));
            Qa3316BatchDLifecycle::assertWitnessHandoff($witness, $result, hash('sha256', $bytes), $now);
            self::writePrivateFile($runtime, 'witness-handoff.json', Qa3316BatchDLifecycle::encode($witness));
            if ($status === 0) {
                fwrite(STDERR, "Batch D case finished. result.json and witness-handoff.json are in the private runtime. The runner session has exited. Do not start another case until the owner records the witness outcome and verifies the D-4 revocation; the witness collector remains disabled.\n");
            } else {
                fwrite(STDERR, "Batch D case did not finish cleanly. Preserve the runtime, ledger and head journal; no retry and no schema reuse.\n");
            }

            return $status;
        } catch (Throwable) {
            fwrite(STDERR, "Batch D runner refused or stopped: preserve the runtime, ledger and head journal; do not retry or reuse the schema.\n");

            return 2;
        }
    }

    /** @return array{0: int, 1: int} */
    private static function parse(array $arguments): array
    {
        $case = self::integer($arguments[0] ?? null);
        $attempt = 0;
        if (count($arguments) === 3) {
            self::require($arguments[1] === '--attempt');
            $attempt = self::integer($arguments[2]);
        } else {
            self::require(count($arguments) === 1);
        }
        // The exact prepared inventory decides the upper bound; nothing else can be selected.
        Qa3316BatchD::casePlan($case);
        self::require($attempt <= 9);

        return [$case, $attempt];
    }

    private static function integer(mixed $value): int
    {
        self::require(is_string($value) && preg_match('/\A[0-9]{1,3}\z/D', $value) === 1);

        return (int) $value;
    }

    /** @return array<string, mixed> */
    private static function receipt(string $runtime): array
    {
        Qa3316BatchDArming::assertRuntime($runtime);
        $path = $runtime.'/baseline.json';
        clearstatcache(true, $path);
        self::require(! is_link($path) && is_file($path));
        $stat = lstat($path);
        self::require($stat !== false && $stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0600 && $stat['nlink'] === 1);
        self::require($stat['size'] > 0 && $stat['size'] <= 8192);
        try {
            $receipt = json_decode((string) file_get_contents($path), true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            self::require(false);
        }
        self::require(is_array($receipt));

        return $receipt;
    }

    private static function launchField(string $runtime, string $key): string
    {
        $launch = Qa3316BatchDArming::readLaunch($runtime);
        self::require(is_string($launch[$key] ?? null));

        return $launch[$key];
    }

    private static function descriptor(string $key): int
    {
        $value = getenv($key);
        self::require(is_string($value) && preg_match('/\A(?:[3-9]|[1-9][0-9]{1,5})\z/D', $value) === 1);

        return (int) $value;
    }

    private static function env(string $key): string
    {
        $value = getenv($key);
        self::require(is_string($value) && $value !== '' && ! str_contains($value, "\0"));

        return $value;
    }

    private static function assertNoAmbientOverrides(): void
    {
        foreach (['DATABASE_URL', 'DB_URL', 'DB_SOCKET', 'APP_CONFIG_CACHE', 'APP_ROUTES_CACHE', 'UIM_QA_ALLOW_UAT_FIXTURES', 'UIM_QA_ALLOW_DEMO_FIXTURES'] as $key) {
            self::require(in_array(getenv($key), [false, ''], true));
        }
    }

    private static function phpunit(string $root, array $selection): int
    {
        $command = [PHP_BINARY, '-n',
            '-d', 'auto_prepend_file=', '-d', 'auto_append_file=',
            '-d', 'opcache.enable_cli=0', '-d', 'opcache.jit=0',
            '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0',
            '-d', 'extension=/usr/lib/php/modules/bcmath.so',
            '-d', 'extension=/usr/lib/php/modules/curl.so',
            '-d', 'extension=/usr/lib/php/modules/iconv.so',
            '-d', 'extension=/usr/lib/php/modules/intl.so',
            '-d', 'extension=/usr/lib/php/modules/pdo_mysql.so',
            $root.'/vendor/bin/phpunit', ...$selection];
        $process = proc_open($command, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $root, null);
        self::require(is_resource($process));

        return proc_close($process);
    }

    private static function assertNoHandoffs(string $runtime): void
    {
        $names = scandir($runtime);
        self::require($names !== false);
        foreach ($names as $name) {
            foreach (['result.json', 'witness-handoff.json', 'revocation.json'] as $handoff) {
                self::require($name !== $handoff && ! str_starts_with($name, '.'.$handoff.'.'));
            }
        }
    }

    /** One private, never-overwritten handoff file in the already-verified 0700 runtime. */
    private static function writePrivateFile(string $runtime, string $name, string $bytes): void
    {
        self::require(in_array($name, ['result.json', 'witness-handoff.json'], true));
        $path = $runtime.'/'.$name;
        clearstatcache(true, $path);
        self::require(! file_exists($path) && ! is_link($path));
        $temporary = $runtime.'/.'.$name.'.'.bin2hex(random_bytes(8));
        $previous = umask(0077);
        try {
            $stream = fopen($temporary, 'x');
        } finally {
            umask($previous);
        }
        self::require($stream !== false);
        try {
            self::require(chmod($temporary, 0600) && fwrite($stream, $bytes) === strlen($bytes) && fflush($stream) && fsync($stream));
        } finally {
            fclose($stream);
        }
        self::require(rename($temporary, $path));
        $directory = fopen($runtime, 'r');
        self::require($directory !== false);
        try {
            self::require(fsync($directory));
        } finally {
            fclose($directory);
        }
        $stat = lstat($path);
        self::require($stat !== false && $stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0600 && $stat['nlink'] === 1);
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D runner refused.');
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(Qa3316BatchDRunner::main(array_values(array_slice($argv, 1))));
}
