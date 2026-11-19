<?php

use Illuminate\Foundation\Application;

require_once __DIR__.'/local-qa-database.php';
require_once __DIR__.'/local-qa-batch-d.php';

/**
 * Phase 8.10 Batch D retarget profile for the isolated 3316 instance. PREPARATION ONLY.
 *
 * Additive to superseded Option B: it reuses only LocalQaBatchD's read-only 27-method /
 * 51-case inventory parser and never its 3315 configuration. Pure checks for independent
 * review. There is no entry point, it never connects, and application() refuses
 * unconditionally until a separately reviewed arming patch and owner approval D-1.
 */
final class Qa3316BatchD
{
    public const HOST = '127.0.0.1';

    public const PORT = '3316';

    public const BASE = 'test_uim_qa3316_batchd';

    public const RUNNER = 'uim_qa3316_batchd';

    public const WITNESS = 'uim_qa3316_batchd_ro';

    public const ACCOUNT_HOST = '%';

    public const SERVER_UUID = 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c';

    public const MYSQL_VERSION = '8.0.45';

    public const IMAGE = 'mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff';

    public const SELECTION = 'tests/Feature/BatchDProtectedActionsTest.php';

    public const TEST_CLASS = 'Tests\\Feature\\BatchDProtectedActionsTest';

    public const CASES = 51;

    /** Retries use new schemas cNNr1 … cNNr9; a used schema is never reused. */
    public const MAX_ATTEMPT = 9;

    public const RUNNER_PRIVILEGES = ['SELECT', 'INSERT', 'UPDATE', 'DELETE', 'CREATE', 'ALTER', 'DROP', 'INDEX', 'REFERENCES', 'CREATE TEMPORARY TABLES'];

    public const WITNESS_PRIVILEGES = ['SELECT', 'SHOW VIEW'];

    public const REFUSED_SCHEMAS = [
        'chs_uim', 'chs_uim_test',
        'test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write', 'test_uim_qa3316_audit',
        'test_uim_qa_browser', 'test_uim_qa_browser_write',
        'test_uim_workspace_phase1_20261030', 'test_uim_workspace_phase2_20261031', 'test_uim_b4a_fresh_20261105',
    ];

    /** Per-case lifecycle. Only the two terminal states allow the next case to start. */
    public const TRANSITIONS = [
        'created' => ['granted', 'failed'],
        'granted' => ['running', 'failed'],
        'running' => ['ran', 'failed'],
        'ran' => ['witnessed', 'failed'],
        'witnessed' => ['revoked', 'failed'],
        'failed' => ['failed-revoked'],
        'revoked' => [],
        'failed-revoked' => [],
    ];

    /** @return list<array{case: int, method: string, dataset: ?string, schema: string}> */
    public static function cases(): array
    {
        $prepared = LocalQaBatchD::cases();
        self::require(count($prepared) === self::CASES);
        $cases = [];
        foreach ($prepared as $offset => $case) {
            $number = $offset + 1;
            // Only the inventory is reused; the Option B name is checked, then replaced.
            self::require($case['schema'] === LocalQaDatabase::DATABASE.'_c'.sprintf('%02d', $number));
            $cases[] = ['case' => $number, 'method' => $case['method'], 'dataset' => $case['dataset'], 'schema' => self::schemaFor($number)];
        }

        return $cases;
    }

    /** @return array{case: int, method: string, dataset: ?string, schema: string} */
    public static function casePlan(int $case): array
    {
        self::require($case >= 1 && $case <= self::CASES);

        return self::cases()[$case - 1];
    }

    public static function schemaFor(int $case, int $attempt = 0): string
    {
        self::require($case >= 1 && $case <= self::CASES && $attempt >= 0 && $attempt <= self::MAX_ATTEMPT);
        $schema = self::BASE.'_c'.sprintf('%02d', $case).($attempt === 0 ? '' : 'r'.$attempt);
        self::require(preg_match('/\Atest_uim_[a-z0-9_]{1,48}\z/D', $schema) === 1);

        return $schema;
    }

    /** Exactly one PHPUnit name, anchored at both ends; nothing else can be selected. */
    public static function selector(int $case): string
    {
        $plan = self::casePlan($case);
        $name = self::TEST_CLASS.'::'.$plan['method'].($plan['dataset'] === null ? '' : ' with data set "'.$plan['dataset'].'"');

        return '/\A'.preg_quote($name, '/').'\z/';
    }

    /** @param  list<string>  $arguments  PHPUnit arguments after the binary */
    public static function assertSelection(array $arguments, int $case): void
    {
        self::require($arguments === [self::SELECTION, '--filter', self::selector($case)]);
    }

    public static function assertTarget(string $host, string $port, string $schema, string $username, int $case, int $attempt): void
    {
        self::require($host === self::HOST && $port === self::PORT && $username === self::RUNNER);
        self::require(! in_array($schema, self::REFUSED_SCHEMAS, true) && ! str_starts_with($schema, 'test_uim_local_b4d_'));
        self::require($schema === self::schemaFor($case, $attempt));
    }

    /**
     * The runner may hold exactly USAGE plus one escaped grant on the current case schema:
     * never two case schemas at once, never a pattern, never a global privilege.
     *
     * @param  list<string>  $grants
     */
    public static function assertRunnerGrants(array $grants, string $schema): void
    {
        self::require(str_starts_with($schema, self::BASE.'_c'));
        $account = '`'.self::RUNNER.'`@`'.self::ACCOUNT_HOST.'`';
        $usage = 'GRANT USAGE ON *.* TO '.$account;
        self::require(count($grants) === 2 && count(array_filter($grants, fn ($grant) => $grant === $usage)) === 1);
        $grant = (string) array_values(array_filter($grants, fn ($grant) => $grant !== $usage))[0];
        $suffix = ' ON `'.str_replace('_', '\\_', $schema).'`.* TO '.$account;
        self::require(str_starts_with($grant, 'GRANT ') && str_ends_with($grant, $suffix));
        $actual = explode(', ', substr($grant, 6, -strlen($suffix)));
        $expected = self::RUNNER_PRIVILEGES;
        sort($actual, SORT_STRING);
        sort($expected, SORT_STRING);
        self::require(count(array_unique($actual)) === count($actual) && $actual === $expected);
    }

    /** After revocation the runner must hold USAGE only, before any next case may start. @param list<string> $grants */
    public static function assertRevoked(array $grants): void
    {
        self::require($grants === ['GRANT USAGE ON *.* TO `'.self::RUNNER.'`@`'.self::ACCOUNT_HOST.'`']);
    }

    /** @param  list<string>  $schemas  non-system schemas visible to the runner connection */
    public static function assertVisibleSchemas(array $schemas, string $schema): void
    {
        self::require($schemas === [$schema]);
    }

    /** Same window rule as the Batch A helper: 8–80 safe characters, UTC, at most one hour ahead. */
    public static function assertApproval(string $id, string $expiresAt, int $now): void
    {
        self::require(preg_match('/\A[a-zA-Z0-9_-]{8,80}\z/D', $id) === 1);
        $expiry = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $expiresAt, new DateTimeZone('UTC'));
        self::require($expiry !== false && $expiry->format('Y-m-d\TH:i:s\Z') === $expiresAt);
        self::require($expiry->getTimestamp() > $now && $expiry->getTimestamp() <= $now + 3600);
    }

    public static function assertSourceDigest(string $approved, string $actual): void
    {
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $approved) === 1 && hash_equals($approved, $actual));
    }

    /**
     * Fail-closed progression over the runner's private case ledger. A case (or retry) may
     * start only if every earlier case finished as `revoked`, every earlier attempt of this
     * case finished as `failed-revoked`, the schema was never used, a retry schema was
     * separately approved, and the runner currently holds USAGE only.
     *
     * @param  list<array{schema: string, state: string}>  $ledger
     * @param  list<string>  $runnerGrants
     */
    public static function assertCanStart(array $ledger, int $case, int $attempt, ?string $approvedRetrySchema, array $runnerGrants): void
    {
        $schema = self::schemaFor($case, $attempt);
        self::assertRevoked($runnerGrants);
        $states = [];
        foreach ($ledger as $entry) {
            self::require(is_array($entry) && array_keys($entry) === ['schema', 'state'] && isset(self::TRANSITIONS[$entry['state']]));
            self::require(! isset($states[$entry['schema']]));
            // Only this profile's case names, and nothing beyond the case being started.
            self::require(preg_match('/\A'.self::BASE.'_c([0-9]{2})(?:r([1-9]))?\z/D', $entry['schema'], $name) === 1);
            self::require((int) $name[1] >= 1 && (int) $name[1] <= $case && ((int) $name[1] < $case || (int) ($name[2] ?? 0) < $attempt));
            // Interrupted or unrevoked work anywhere stops everything.
            self::require(in_array($entry['state'], ['revoked', 'failed-revoked'], true));
            $states[$entry['schema']] = $entry['state'];
        }
        self::require(! isset($states[$schema]));
        for ($earlier = 1; $earlier < $case; $earlier++) {
            $passed = array_filter($states, fn ($state, $name) => $state === 'revoked' && preg_match('/\A'.preg_quote(self::schemaFor($earlier), '/').'(?:r[1-9])?\z/D', $name) === 1, ARRAY_FILTER_USE_BOTH);
            self::require(count($passed) === 1);
        }
        for ($previous = 0; $previous < $attempt; $previous++) {
            self::require(($states[self::schemaFor($case, $previous)] ?? null) === 'failed-revoked');
        }
        self::require($attempt === 0 ? $approvedRetrySchema === null : $approvedRetrySchema === $schema);
        foreach (array_keys($states) as $name) {
            if (preg_match('/\A'.preg_quote(self::schemaFor($case), '/').'(?:r[1-9])?\z/D', $name) === 1) {
                self::require($states[$name] === 'failed-revoked');
            }
        }
    }

    /** @param  list<array{schema: string, state: string}>  $ledger @return list<array{schema: string, state: string}> */
    public static function transition(array $ledger, string $schema, string $to): array
    {
        if ($to === 'created') {
            foreach ($ledger as $entry) {
                self::require($entry['schema'] !== $schema);
            }
            $ledger[] = ['schema' => $schema, 'state' => 'created'];

            return $ledger;
        }
        $found = false;
        foreach ($ledger as $index => $entry) {
            if ($entry['schema'] === $schema) {
                self::require(in_array($to, self::TRANSITIONS[$entry['state']] ?? [], true));
                $ledger[$index]['state'] = $to;
                $found = true;
            }
        }
        self::require($found);

        return $ledger;
    }

    /** Review text for the bootstrap admin (D-2). Placeholders are deliberately invalid SQL. */
    public static function accountSql(): string
    {
        return implode("\n", [
            "CREATE USER '".self::RUNNER."'@'".self::ACCOUNT_HOST."' IDENTIFIED BY <RUNNER_SECRET_FROM_PRIVATE_HANDOFF> PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;",
            "CREATE USER '".self::WITNESS."'@'".self::ACCOUNT_HOST."' IDENTIFIED BY <WITNESS_SECRET_FROM_PRIVATE_FILE> PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;",
        ]);
    }

    /** Review text for one case window (D-3), before the case. */
    public static function grantSql(int $case, int $attempt = 0): string
    {
        $schema = self::schemaFor($case, $attempt);
        $escaped = '`'.str_replace('_', '\\_', $schema).'`';

        return implode("\n", [
            'CREATE DATABASE `'.$schema.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;',
            'GRANT '.implode(', ', self::RUNNER_PRIVILEGES).' ON '.$escaped.".* TO '".self::RUNNER."'@'".self::ACCOUNT_HOST."';",
            'GRANT '.implode(', ', self::WITNESS_PRIVILEGES).' ON '.$escaped.".* TO '".self::WITNESS."'@'".self::ACCOUNT_HOST."';",
        ]);
    }

    /** Review text for one case window (D-3), after the runner exited and evidence is preserved. */
    public static function revokeSql(int $case, int $attempt = 0): string
    {
        return 'REVOKE ALL PRIVILEGES ON `'.str_replace('_', '\\_', self::schemaFor($case, $attempt))."`.* FROM '".self::RUNNER."'@'".self::ACCOUNT_HOST."';";
    }

    /** The witness's per-case grant is revoked only after the terminal state (D-4 step 8). */
    public static function witnessRevokeSql(int $case, int $attempt = 0): string
    {
        return 'REVOKE ALL PRIVILEGES ON `'.str_replace('_', '\\_', self::schemaFor($case, $attempt))."`.* FROM '".self::WITNESS."'@'".self::ACCOUNT_HOST."';";
    }

    /**
     * Data-only per-case profile. Builds the 3316 connection itself and never derives it from
     * the Option B 3315 profile.
     *
     * @return array<string, mixed>
     */
    public static function configurationForCase(
        int $case,
        int $attempt,
        #[SensitiveParameter] string $password,
        #[SensitiveParameter] string $appKey,
        string $runtime,
    ): array {
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $password) === 1 && count(array_unique(str_split($password))) >= 8);
        self::require(str_starts_with($runtime, '/tmp/opencode/batch-d-qa-') && ! str_contains($runtime, '..') && ! str_contains($runtime, "\0")
            && ! str_starts_with($runtime, dirname(__DIR__, 2).'/'));
        self::require(str_starts_with($appKey, 'base64:') && strlen(base64_decode(substr($appKey, 7), true) ?: '') === 32);
        $committees = require dirname(__DIR__, 2).'/config/committees.php';
        $committees['allow_demo'] = false;

        return [
            'app' => ['env' => 'testing', 'timezone' => 'UTC', 'debug' => false, 'key' => $appKey, 'url' => 'http://127.0.0.1:8002'],
            'database' => ['default' => 'mysql', 'connections' => ['mysql' => [
                'driver' => 'mysql', 'host' => self::HOST, 'port' => self::PORT,
                'database' => self::schemaFor($case, $attempt), 'username' => self::RUNNER, 'password' => $password,
                'strict' => true, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
                'timezone' => '+00:00', 'prefix' => '', 'prefix_indexes' => true,
            ]]],
            'cache' => ['default' => 'file', 'stores' => ['file' => ['driver' => 'file', 'path' => $runtime.'/cache', 'lock_path' => $runtime.'/cache']]],
            'session' => ['driver' => 'array'],
            'mail' => ['default' => 'array', 'mailers' => ['array' => ['transport' => 'array']]],
            'queue' => ['default' => 'sync', 'connections' => ['sync' => ['driver' => 'sync']]],
            'services' => [],
            'filesystems' => ['default' => 'documents', 'disks' => [
                'documents' => ['driver' => 'local', 'root' => $runtime.'/documents', 'visibility' => 'private', 'throw' => true],
                'public' => ['driver' => 'local', 'root' => $runtime.'/public', 'url' => '/storage', 'visibility' => 'public', 'throw' => true],
            ]],
            'committees' => $committees,
        ];
    }

    public static function application(): Application
    {
        throw new RuntimeException('3316 Batch D harness is unarmed: the arming patch is separately reviewable and needs owner approval D-1. No environment flag can arm it.');
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D 3316 profile guard refused. Stop and preserve evidence.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Batch D 3316 profile has no entry point: preparation only, pending independent review and owner approval.\n");
    exit(2);
}
