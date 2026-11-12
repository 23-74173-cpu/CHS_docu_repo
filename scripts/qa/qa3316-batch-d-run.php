<?php

require_once __DIR__.'/security-audit-bootstrap.php';
require_once __DIR__.'/qa3316-batch-d-arming.php';
require_once __DIR__.'/qa3316-batch-d-baseline.php';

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
            $source = SecurityAuditRuntime::fingerprint($root);
            $selection = [Qa3316BatchD::SELECTION, '--filter', Qa3316BatchD::selector($case)];
            $plan = Qa3316BatchDArming::authorize(Qa3316BatchDArming::readLaunch($runtime), $runtime, $selection, $source, time(), $state, $heads);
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
            $status = self::phpunit($root, $selection);
            if ($status === 0) {
                fwrite(STDERR, "Batch D case finished. The runner session has exited. Do not start another case until the owner closes the session and revokes the grant (D-4); the witness collector remains disabled.\n");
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
        self::require(is_string($value) && preg_match('/\A[3-9][0-9]*\z/D', $value) === 1);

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
