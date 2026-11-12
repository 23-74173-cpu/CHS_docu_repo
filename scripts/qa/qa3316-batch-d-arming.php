<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Application;

require_once __DIR__.'/security-audit-bootstrap.php';
require_once __DIR__.'/qa3316-batch-d.php';
require_once __DIR__.'/qa3316-batch-d-state.php';
require_once __DIR__.'/qa3316-batch-d-head-custody.php';

/**
 * Phase 8.10 F2-05: the complete Batch D 3316 arming path, for independent review. UNARMED.
 *
 * ARMED is false and application() refuses first, so nothing here can boot the application.
 * BatchDProtectedActionsTest::createApplication(), LocalQaBatchD::application() and
 * Qa3316BatchD::application() all still throw unconditionally; the only route to arming is
 * the reviewed, owner-approved patch docs/patches/phase8-10-batch-d-arming.patch (D-1).
 *
 * Once armed, a case boots only when every condition holds: an exact case index and schema,
 * the approved source digest, an unexpired approval window, exactly one PHPUnit selection, a
 * private runtime, the case's runner session with exactly its grants, a verified recovery
 * ledger whose owner-custodied head journal names exactly this run (R3-02), and inherited
 * instance (exclusive) and case locks.
 */
final class Qa3316BatchDArming
{
    public const ARMED = false;

    public const LAUNCH_KEYS = ['case', 'attempt', 'schema', 'retry_schema', 'approval_id', 'expires_at', 'source_sha256', 'ledger_head', 'run_uuid'];

    public const RESET_TRAITS = ['RefreshDatabase', 'LazilyRefreshDatabase', 'DatabaseMigrations', 'DatabaseTruncation', 'DatabaseTransactions', 'WithCachedConfig', 'WithCachedRoutes'];

    /** @var list<resource> Inherited lock descriptors stay open for the process lifetime. */
    private static array $held = [];

    /**
     * Every pre-boot condition except the inherited locks, which application() checks
     * immediately afterwards. Pure apart from read-only file and state-lock probes.
     *
     * @param  array<string, mixed>  $launch  decoded private launch.json
     * @param  list<string>  $arguments  PHPUnit arguments after the binary
     * @return array{case: int, attempt: int, schema: string, run_uuid: string}
     */
    public static function authorize(array $launch, string $runtime, array $arguments, string $actualSource, int $now, string $stateDirectory, string $headDirectory, Qa3316BatchDHeadCustodyPolicy $custody): array
    {
        self::require(array_keys($launch) === self::LAUNCH_KEYS);
        self::require(is_int($launch['case']) && is_int($launch['attempt']));
        foreach (['schema', 'approval_id', 'expires_at', 'source_sha256', 'ledger_head', 'run_uuid'] as $key) {
            self::require(is_string($launch[$key]));
        }
        $case = $launch['case'];
        $attempt = $launch['attempt'];
        // Bounded 3316 case name: never a refused, Option B or other-instance schema.
        $schema = Qa3316BatchD::schemaFor($case, $attempt);
        self::require($launch['schema'] === $schema);
        self::require($attempt === 0 ? $launch['retry_schema'] === null : $launch['retry_schema'] === $schema);
        Qa3316BatchD::assertApproval($launch['approval_id'], $launch['expires_at'], $now);
        Qa3316BatchD::assertSourceDigest($launch['source_sha256'], $actualSource);
        Qa3316BatchD::assertSelection($arguments, $case);
        self::assertRuntime($runtime);
        Qa3316BatchDState::assertDurableLocation($stateDirectory);
        // The head the runner declares must be the last transition the owner approved for
        // exactly this run; a runner-written launch file cannot approve itself. The journal
        // belongs to the configured owner UID, and the runner can only read it.
        Qa3316BatchDHeadCustody::assertApprovedHead($custody, $headDirectory, $launch['ledger_head'], $launch['run_uuid'], $now);
        $state = Qa3316BatchDState::inspect($stateDirectory, $launch['ledger_head']);
        self::require($state['active'] === ['schema' => $schema, 'run_uuid' => $launch['run_uuid']]);
        self::require((array_column($state['entries'], 'state', 'schema')[$schema] ?? null) === 'running');

        return ['case' => $case, 'attempt' => $attempt, 'schema' => $schema, 'run_uuid' => $launch['run_uuid']];
    }

    /** @return array<string, mixed> */
    public static function readLaunch(string $runtime): array
    {
        self::assertRuntime($runtime);
        $path = $runtime.'/launch.json';
        self::privateFile($path);
        self::require(filesize($path) > 0 && filesize($path) <= 4096);
        try {
            $launch = json_decode((string) file_get_contents($path), true, 4, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            self::require(false);
        }
        self::require(is_array($launch));

        return $launch;
    }

    public static function assertRuntime(string $runtime): void
    {
        self::require(preg_match('~\A/tmp/opencode/batch-d-qa-[A-Za-z0-9_]{6,64}\z~D', $runtime) === 1 && realpath($runtime) === $runtime);
        $stat = lstat($runtime);
        self::require($stat !== false && ! is_link($runtime) && is_dir($runtime) && $stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0700);
        self::require(! file_exists($runtime.'/.env') && ! file_exists($runtime.'/.env.testing'));
    }

    /** Same per-uid namespace as every other QA lock: an inherited, held descriptor on exactly this file. */
    public static function assertHeldLock(int $fd, string $path): void
    {
        self::require($fd >= 3 && realpath('/proc/self/fd/'.$fd) === $path);
        $directory = lstat(dirname($path));
        self::require($directory !== false && $directory['uid'] === posix_getuid() && ($directory['mode'] & 0777) === 0700);
        self::privateFile($path);
        $own = fopen('php://fd/'.$fd, 'r+');
        self::require($own !== false && fstat($own)['ino'] === lstat($path)['ino']);
        // An exclusive holder must exist, and it must be this descriptor.
        $probe = fopen($path, 'r');
        self::require($probe !== false);
        $shared = flock($probe, LOCK_SH | LOCK_NB);
        fclose($probe);
        self::require(! $shared && flock($own, LOCK_EX | LOCK_NB));
        self::$held[] = $own;
    }

    public static function lockPath(string $subject): string
    {
        self::require($subject === '@instance' || preg_match('/\Atest_uim_qa3316_batchd_c[0-9]{2}(?:r[1-9])?\z/D', $subject) === 1);

        return '/tmp/uim-qa-phpunit-locks-'.posix_getuid().'/'.hash('sha256', implode("\n", ['mysql', Qa3316BatchD::HOST, Qa3316BatchD::PORT, $subject])).'.lock';
    }

    /** The case runner's own session: identity, one visible schema, exactly the case grant. */
    public static function assertSession(ConnectionInterface $connection, string $schema): void
    {
        $row = $connection->selectOne('SELECT DATABASE() AS schema_name, CURRENT_USER() AS account, CURRENT_ROLE() AS role_name, VERSION() AS version, @@server_uuid AS uuid, @@GLOBAL.partial_revokes AS partial_revokes, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset', [], false);
        self::require(is_object($row));
        foreach (['schema_name' => $schema, 'account' => Qa3316BatchD::RUNNER.'@'.Qa3316BatchD::ACCOUNT_HOST, 'role_name' => 'NONE',
            'version' => Qa3316BatchD::MYSQL_VERSION, 'uuid' => Qa3316BatchD::SERVER_UUID, 'utc_offset' => '00:00:00'] as $key => $expected) {
            self::require(($row->{$key} ?? null) === $expected);
        }
        self::require(in_array($row->partial_revokes ?? null, [0, '0'], true));
        $schemas = array_map(fn ($s) => (string) ($s->SCHEMA_NAME ?? ''), $connection->select("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys') ORDER BY SCHEMA_NAME", [], false));
        Qa3316BatchD::assertVisibleSchemas($schemas, $schema);
        Qa3316BatchD::assertRunnerGrants(array_map(fn ($g) => (string) array_values((array) $g)[0], $connection->select('SHOW GRANTS FOR CURRENT_USER()', [], false)), $schema);
    }

    /**
     * Statement boundary for the case connection: nothing outside the case schema, no account,
     * grant, database or server change, no file access, and the ledger stays append-only.
     */
    public static function assertCaseQuery(string $query, string $schema): void
    {
        $sql = strtolower(preg_replace('/\s+/', ' ', str_replace('`', '', trim($query))));
        self::require($sql !== '' && ! str_contains($sql, ';') && ! str_contains($sql, '/*') && ! str_contains($sql, '-- '));
        self::require(preg_match('/\b(?:create|drop|alter)\s+(?:database|schema|user|role|event|server|tablespace)\b|\b(?:grant|revoke|use|flush|kill|shutdown|install|uninstall|handler|prepare|execute|deallocate|call)\s|\bset\s+(?:global|persist|password|role|default\s+role)\b|\binto\s+(?:outfile|dumpfile)\b|\bload\s+(?:data|xml)\b|\bload_file\b|\b(?:sleep|benchmark|get_lock)\s*\(|\b(?:mysql|performance_schema|sys)\.|\btruncate\b|\bdrop\s+(?:table|view|trigger|procedure|function)\b|\bcreate\s+(?:trigger|procedure|function|definer)\b/', $sql) !== 1);
        // The audit ledger is append-only: a plain INSERT may name it, and reads are needed
        // by the cases. Any statement that names it together with a mutation verb is refused,
        // even when schema-qualified, inside a CTE, joined to another table, or an upsert.
        // This is deliberately conservative: a false refusal stops a case, never a write.
        if (preg_match('/\bsecurity_audit_events\b/', $sql) === 1) {
            self::require(preg_match('/\b(?:update|delete|replace|alter|truncate|rename|drop|create|lock|grant|revoke)\b/', $sql) !== 1);
        }
        preg_match_all('/\btest_uim_[a-z0-9_]+/', $sql, $names);
        foreach ($names[0] as $name) {
            self::require($name === $schema);
        }
    }

    /** @param list<string> $traits */
    public static function validateTestClass(string $class, array $traits): void
    {
        self::require($class === Qa3316BatchD::TEST_CLASS);
        foreach ($traits as $trait) {
            self::require(! in_array(substr($trait, (int) strrpos($trait, '\\') + 1), self::RESET_TRAITS, true));
        }
    }

    /**
     * The armed boot. Refuses while ARMED is false, before reading anything; no environment
     * value can change that.
     */
    public static function application(): Application
    {
        self::require(self::ARMED);
        umask(0077);
        date_default_timezone_set('UTC');
        $root = dirname(__DIR__, 2);
        $runtime = self::env('UIM_QA_BATCHD_RUNTIME_DIR');
        $plan = self::authorize(self::readLaunch($runtime), $runtime, array_values(array_slice($_SERVER['argv'] ?? [], 1)),
            SecurityAuditRuntime::fingerprint($root), time(), self::env('UIM_QA_BATCHD_STATE_DIR'), self::env('UIM_QA_BATCHD_HEAD_DIR'),
            Qa3316BatchDHeadCustodyPolicy::live(self::env('UIM_QA_BATCHD_HEAD_OWNER_UID')));
        // Lock ownership: the exclusive instance window and this case's schema lock, inherited.
        self::assertHeldLock(self::descriptor('UIM_QA_INSTANCE_LOCK_FD'), self::lockPath('@instance'));
        self::assertHeldLock(self::descriptor('UIM_QA_LOCK_FD'), self::lockPath($plan['schema']));
        self::validateTestClass(Qa3316BatchD::TEST_CLASS, array_values(class_uses_recursive(Qa3316BatchD::TEST_CLASS)));
        foreach (['DATABASE_URL', 'DB_URL', 'DB_SOCKET', 'UIM_QA_ALLOW_UAT_FIXTURES', 'UIM_QA_ALLOW_DEMO_FIXTURES', 'APP_CONFIG_CACHE', 'APP_ROUTES_CACHE'] as $key) {
            self::require(in_array(getenv($key), [false, ''], true));
        }
        $config = Qa3316BatchD::configurationForCase($plan['case'], $plan['attempt'], self::env('DB_PASSWORD'), self::env('UIM_QA_BATCHD_APP_KEY'), $runtime);
        $app = require $root.'/bootstrap/app.php';
        $app->useEnvironmentPath($runtime)->loadEnvironmentFrom('.env');
        $app->useStoragePath($runtime.'/storage');
        $app->make(Kernel::class)->bootstrap();
        self::require(! $app->configurationIsCached() && $app->environment('testing'));
        $repository = $app['config'];
        foreach ($config as $key => $value) {
            // Whole replacement where the profile defines the full set; otherwise its keys win.
            $repository->set($key, in_array($key, ['services', 'committees'], true) ? $value : array_replace((array) $repository->get($key, []), $value));
        }
        $app['db']->purge('mysql');
        $mysql = $repository->get('database.connections');
        self::require(array_keys($mysql) === ['mysql'] && $repository->get('database.default') === 'mysql');
        foreach (['driver' => 'mysql', 'host' => Qa3316BatchD::HOST, 'port' => Qa3316BatchD::PORT, 'database' => $plan['schema'], 'username' => Qa3316BatchD::RUNNER] as $key => $value) {
            self::require(($mysql['mysql'][$key] ?? null) === $value);
        }
        foreach (['app.timezone' => 'UTC', 'app.debug' => false, 'cache.default' => 'file', 'session.driver' => 'array', 'mail.default' => 'array', 'queue.default' => 'sync', 'filesystems.default' => 'documents', 'committees.allow_demo' => false] as $key => $value) {
            self::require($repository->get($key) === $value);
        }
        $connection = $app['db']->connection('mysql');
        self::require($connection instanceof Connection && $connection->getDatabaseName() === $plan['schema']);
        self::assertSession($connection, $plan['schema']);
        $connection->beforeExecuting(function (string $query, array $bindings, Connection $owner) use ($connection, $plan): void {
            self::require($owner === $connection);
            self::assertCaseQuery($query, $plan['schema']);
        });

        return $app;
    }

    private static function descriptor(string $key): int
    {
        $value = self::env($key);
        self::require(preg_match('/\A[1-9][0-9]{0,3}\z/D', $value) === 1);

        return (int) $value;
    }

    private static function env(string $key): string
    {
        $value = getenv($key);
        self::require(is_string($value) && $value !== '' && ! str_contains($value, "\0"));

        return $value;
    }

    private static function privateFile(string $path): void
    {
        clearstatcache(true, $path);
        self::require(! is_link($path) && is_file($path));
        $stat = lstat($path);
        self::require($stat !== false && $stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0600 && $stat['nlink'] === 1);
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D 3316 arming guard refused. Stop and preserve evidence.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Batch D 3316 arming has no entry point: unarmed, pending independent review and owner approval D-1.\n");
    exit(2);
}
