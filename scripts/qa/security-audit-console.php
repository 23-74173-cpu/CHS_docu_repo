<?php

require_once __DIR__.'/security-audit-bootstrap.php';

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/** QA-only definitions are safe to include for pure tests; CLI dispatch is guarded at EOF. */
final class SecurityAuditQa
{
    public const MIGRATION = '2026_11_05_230000_create_security_audit_events_table';

    public const TEST_FILES = ['tests/Feature/SecurityAuditTest.php', 'tests/Feature/SecurityAuditPolicyTest.php'];

    public const TEST_CLASSES = ['Tests\\Feature\\SecurityAuditTest', 'Tests\\Feature\\SecurityAuditPolicyTest'];

    /** @var list<string> */
    private static array $fixtureIds = [];

    private static function refuse(): never
    {
        throw new RuntimeException('Security audit QA guard refused the operation.');
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            self::refuse();
        }
    }

    public static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    private static function env(string $key): string
    {
        $value = getenv($key);
        self::require(is_string($value) && $value !== '' && ! str_contains($value, "\0"));

        return $value;
    }

    private static function runtime(): string
    {
        $path = self::env('UIM_QA_SECURITY_AUDIT_RUNTIME_DIR');
        self::require(preg_match('~\A/tmp/opencode/security-audit-qa-[a-zA-Z0-9_]+\z~D', $path) === 1);
        self::require(realpath($path) === $path);
        self::privatePath($path, true);

        return $path;
    }

    private static function privatePath(string $path, bool $directory = false): void
    {
        $stat = lstat($path);
        self::require($stat !== false && ! is_link($path) && $stat['uid'] === posix_getuid());
        self::require(($stat['mode'] & 0777) === ($directory ? 0700 : 0600));
        self::require($directory ? is_dir($path) : (is_file($path) && $stat['nlink'] === 1));
    }

    /** @return array<string, mixed> */
    private static function readState(string $name): array
    {
        self::require(in_array($name, ['launch', 'baseline', 'testing', 'result'], true));
        $path = self::runtime().'/'.$name.'.json';
        self::privatePath($path);
        self::require(filesize($path) <= 4194304);
        $data = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        self::require(is_array($data));

        return $data;
    }

    /** @param array<string, mixed> $data */
    private static function writeState(string $name, array $data): void
    {
        self::require(in_array($name, ['baseline', 'testing', 'result'], true));
        $path = self::runtime().'/'.$name.'.json';
        $stream = fopen($path, 'x');
        self::require($stream !== false);
        chmod($path, 0600);
        try {
            $bytes = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            self::require(fwrite($stream, $bytes) === strlen($bytes));
        } finally {
            fclose($stream);
        }
    }

    /** This does not open a database or load project environment files. */
    public static function assertLockedContext(): void
    {
        SecurityAuditRuntime::assertStartup();
        SecurityAuditRuntime::verifyIncluded();
        self::require(self::env('UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET') === '1');
        self::require(self::env('UIM_QA_ALLOW_TESTS') === '1' && self::env('UIM_UNIFIED_QA') === '1');
        self::require(self::env('UIM_QA_ROLE') === 'phpunit' && self::env('APP_ENV') === 'testing');
        self::require(self::env('DB_CONNECTION') === 'mysql' && self::env('DB_HOST') === '127.0.0.1');
        $schema = self::env('DB_DATABASE');
        self::require(preg_match('/\Atest_uim_[a-z0-9_]{1,48}\z/D', $schema) === 1);
        // Named refusals: never the reset PHPUnit schema or the persistent browser schemas.
        self::require(! in_array($schema, ['test_uim_qa_browser', 'test_uim_qa_browser_write', 'test_uim_workspace_phase1_20261030', 'test_uim_workspace_phase2_20261031', 'test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write'], true));
        self::require($schema === self::env('UIM_QA_PHPUNIT_DB') && $schema === self::env('UIM_QA_EXPECTED_PHPUNIT_DB'));
        self::require($schema === self::env('UIM_TEST_DISPOSABLE_DB'));
        self::require($schema !== self::env('UIM_QA_BROWSER_DB') && $schema !== self::env('UIM_QA_BROWSER_WRITE_DB'));
        self::require(self::env('DB_USERNAME') === self::env('UIM_QA_PHPUNIT_USERNAME'));
        self::require(self::env('DB_USERNAME') === self::env('UIM_QA_EXPECTED_PHPUNIT_USERNAME') && self::env('DB_USERNAME') !== 'root');
        self::require(preg_match('/\A(?:3306|3311|3312|3313|3314|3315|3316)\z/D', self::env('DB_PORT')) === 1);
        self::require(self::env('DB_PORT') === self::env('UIM_QA_EXPECTED_PORT') && self::env('DB_PORT') === self::env('UIM_QA_PORT'));
        self::require(self::env('UIM_QA_MYSQL_VERSION') === self::env('UIM_QA_EXPECTED_MYSQL_VERSION'));
        self::require(self::env('UIM_QA_SERVER_UUID') === self::env('UIM_QA_EXPECTED_SERVER_UUID'));
        self::require(self::env('UIM_QA_BASELINE_SYNTHETIC_ONLY') === '1' && self::env('UIM_QA_NO_COMPETING_WRITERS') === '1');
        self::assertInstanceTarget([
            'port' => self::env('DB_PORT'), 'schema' => $schema, 'username' => self::env('DB_USERNAME'),
            'current_user' => self::env('UIM_QA_EXPECTED_CURRENT_USER'), 'container' => self::env('UIM_QA_CONTAINER'),
            'server_uuid' => self::env('UIM_QA_SERVER_UUID'), 'version' => self::env('UIM_QA_MYSQL_VERSION'),
            'image' => self::env('UIM_QA_EXPECTED_IMAGE'), 'browser' => self::env('UIM_QA_BROWSER_DB'),
            'browser_write' => self::env('UIM_QA_BROWSER_WRITE_DB'),
        ]);
        self::require(preg_match('/\A[a-zA-Z0-9_-]{8,80}\z/D', self::env('UIM_QA_APPROVAL_ID')) === 1);
        $expiry = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', self::env('UIM_QA_APPROVAL_EXPIRES_AT'), new DateTimeZone('UTC'));
        self::require($expiry !== false && $expiry->format('Y-m-d\TH:i:s\Z') === self::env('UIM_QA_APPROVAL_EXPIRES_AT'));
        self::require($expiry->getTimestamp() > time() && $expiry->getTimestamp() <= time() + 3600);
        foreach (['DATABASE_URL', 'DB_URL', 'DB_SOCKET', 'UIM_TEST_EXISTING_SCHEMA', 'UIM_QA_ALLOW_UAT_FIXTURES', 'UIM_QA_ALLOW_DEMO_FIXTURES'] as $key) {
            self::require(in_array(getenv($key), [false, ''], true));
        }
        foreach (['APP_CONFIG_CACHE' => 'config.php', 'APP_SERVICES_CACHE' => 'services.php', 'APP_PACKAGES_CACHE' => 'packages.php', 'APP_ROUTES_CACHE' => 'routes.php'] as $key => $name) {
            $path = self::env($key);
            self::require($path === self::runtime().'/'.$name && ! is_link($path));
            if (in_array($key, ['APP_CONFIG_CACHE', 'APP_ROUTES_CACHE'], true)) {
                self::require(! file_exists($path));
            } elseif (file_exists($path)) {
                self::privatePath($path);
            }
        }
        self::require(! file_exists(self::runtime().'/.env') && ! file_exists(self::runtime().'/.env.testing'));
        self::require(preg_match('/\A[0-9]+\z/D', self::env('UIM_QA_LOCK_FD')) === 1);
        $fd = (int) self::env('UIM_QA_LOCK_FD');
        self::require($fd >= 3);
        $lock = '/tmp/uim-qa-phpunit-locks-'.posix_getuid().'/'.hash('sha256', implode("\n", ['mysql', '127.0.0.1', self::env('DB_PORT'), $schema])).'.lock';
        self::privatePath(dirname($lock), true);
        self::privatePath($lock);
        self::require(realpath('/proc/self/fd/'.$fd) === $lock);
        $own = fopen('php://fd/'.$fd, 'r+');
        self::require($own !== false && fstat($own)['ino'] === lstat($lock)['ino']);
        self::require(flock($own, LOCK_EX | LOCK_NB));
        $contender = fopen($lock, 'r+');
        self::require($contender !== false);
        $acquired = flock($contender, LOCK_EX | LOCK_NB);
        fclose($contender);
        // Keep the inherited descriptor alive; do not unlock it on helper/test teardown.
        self::require(! $acquired);
        $launch = self::readState('launch');
        self::require(($launch['run_uuid'] ?? null) === self::env('UIM_QA_RUN_UUID'));
        self::require(($launch['approval_id'] ?? null) === self::env('UIM_QA_APPROVAL_ID'));
        self::require(in_array($launch['mode'] ?? null, ['apply-and-test', 'verify-existing'], true));
        self::require(hash_equals(self::env('UIM_QA_APPROVED_SOURCE_SHA256'), self::sourceFingerprint()));
        self::require(hash_equals(self::env('UIM_QA_APPROVED_MIGRATION_SHA256'), hash_file('sha256', self::root().'/database/migrations/'.self::MIGRATION.'.php')));
    }

    /**
     * F2-01: on 3316 only the exact dedicated audit target and its pinned instance identity
     * are eligible, whatever other disposable names the handoff carries. Every other supported
     * port keeps its existing rules, except that no 3316-family schema or account is accepted
     * there. Mirrors the launcher block and Qa3316AuditProfile (cross-checked offline).
     *
     * @param  array<string, string>  $target
     */
    public static function assertInstanceTarget(array $target): void
    {
        $keys = ['port', 'schema', 'username', 'current_user', 'container', 'server_uuid', 'version', 'image', 'browser', 'browser_write'];
        self::require(array_keys($target) === $keys);
        foreach ($target as $value) {
            self::require(is_string($value) && $value !== '');
        }
        if ($target['port'] !== '3316') {
            self::require(! str_starts_with($target['schema'], 'test_uim_qa3316_') && ! str_starts_with($target['username'], 'uim_qa3316_'));

            return;
        }
        self::require($target['schema'] === 'test_uim_qa3316_audit' && $target['username'] === 'uim_qa3316_audit');
        self::require($target['current_user'] === 'uim_qa3316_audit@%');
        self::require($target['container'] === 'uim-mysql-qa-3316-20261111' && $target['server_uuid'] === 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c');
        self::require($target['version'] === '8.0.45' && $target['image'] === 'mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff');
        self::require($target['browser'] === 'test_uim_qa3316_browser' && $target['browser_write'] === 'test_uim_qa3316_browser_write');
    }

    /** @param list<string> $traits */
    public static function validateTestClass(string $class, array $traits): void
    {
        self::require(in_array($class, self::TEST_CLASSES, true));
        foreach ($traits as $trait) {
            self::require(! in_array(substr($trait, strrpos($trait, '\\') + 1), ['RefreshDatabase', 'LazilyRefreshDatabase', 'DatabaseMigrations', 'DatabaseTruncation', 'DatabaseTransactions', 'WithCachedConfig', 'WithCachedRoutes'], true));
        }
    }

    public static function assertTestContext(string $class): void
    {
        self::validateTestClass($class, array_values(class_uses_recursive($class)));
        self::assertLockedContext();
        self::require((self::readState('testing')['run_uuid'] ?? null) === self::env('UIM_QA_RUN_UUID'));
    }

    /**
     * Laravel writes its generated package/service caches with 0777 minus the process umask.
     * The QA runner deliberately uses umask 0077, so those owner-only files arrive as 0700,
     * while the generated-data guard requires 0600. Normalize only these two known caches.
     */
    public static function normalizeGeneratedData(string $runtime): void
    {
        self::require(preg_match('~\A/tmp/opencode/security-audit-qa-[a-zA-Z0-9_]+\z~D', $runtime) === 1);
        self::require(realpath($runtime) === $runtime);
        self::privatePath($runtime, true);
        foreach (['packages.php', 'services.php'] as $name) {
            $path = $runtime.'/'.$name;
            if (! file_exists($path)) {
                continue;
            }
            $stat = lstat($path);
            self::require($stat !== false && ! is_link($path) && is_file($path));
            self::require($stat['uid'] === posix_getuid() && $stat['nlink'] === 1);
            self::require(chmod($path, 0600));
            SecurityAuditRuntime::assertGeneratedData($path);
        }
    }

    /** Standard test boot with only environment/storage isolation, never cached state or fixtures. */
    public static function application(): Application
    {
        self::assertLockedContext();
        $app = require self::root().'/bootstrap/app.php';
        $app->useEnvironmentPath(self::runtime())->loadEnvironmentFrom('.env');
        $app->useStoragePath(self::runtime().'/storage');
        foreach (['packages.php', 'services.php'] as $name) {
            if (file_exists(self::runtime().'/'.$name)) {
                SecurityAuditRuntime::assertGeneratedData(self::runtime().'/'.$name);
            }
        }
        try {
            $app->make(Kernel::class)->bootstrap();
        } catch (Throwable $exception) {
            // Keep the shutdown dependency check truthful without replacing the boot failure.
            try {
                self::normalizeGeneratedData(self::runtime());
            } catch (Throwable) {
                // Preserve the original bootstrap exception; shutdown still fails closed.
            }
            throw $exception;
        }
        self::normalizeGeneratedData(self::runtime());
        SecurityAuditRuntime::verifyIncluded();
        self::require(! $app->configurationIsCached() && $app->environment('testing'));
        $config = $app['config'];
        self::require($config->get('app.timezone') === 'UTC' && $config->get('database.default') === 'mysql');
        $mysql = $config->get('database.connections.mysql');
        foreach (['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => self::env('DB_PORT'), 'database' => self::env('DB_DATABASE'), 'username' => self::env('DB_USERNAME'), 'password' => self::env('DB_PASSWORD')] as $key => $value) {
            self::require((string) ($mysql[$key] ?? '') === $value);
        }
        self::require(($mysql['strict'] ?? null) === true && empty($mysql['url']) && empty($mysql['unix_socket']));
        foreach (['cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array', 'queue.default' => 'sync'] as $key => $value) {
            self::require($config->get($key) === $value);
        }

        return $app;
    }

    /** @param list<string> $grants @return array<string, bool> */
    public static function grantCapabilities(array $grants, string $schema, mixed $partialRevokes = false): array
    {
        self::require(is_bool($partialRevokes));
        self::require(preg_match('/\Atest_uim_[a-z0-9_]{1,48}\z/D', $schema) === 1);
        $caps = array_fill_keys(['select', 'insert', 'update', 'delete', 'alter', 'drop', 'create'], false);
        $found = false;
        foreach ($grants as $grant) {
            self::require(is_string($grant));
            $account = "(?:'[A-Za-z0-9_]+'|`[A-Za-z0-9_]+`|[a-z][a-z0-9_]*)";
            $host = "(?:'[%A-Za-z0-9_.:-]+'|`[%A-Za-z0-9_.:-]+`)";
            $subject = $account.'(?:@'.$host.')?';
            if (preg_match('/\AGRANT USAGE ON \*\.\* TO '.$subject.'\z/D', $grant) === 1) {
                continue;
            }
            self::require(preg_match('/\AGRANT ([A-Z ,]+) ON (`[^`]+`|[a-z][a-z0-9_]*)\.\* TO '.$subject.'\z/D', $grant, $matches) === 1);
            // Never erase grant-pattern escapes. With partial_revokes OFF every
            // underscore must be escaped; with it ON accept only the literal name.
            $scope = $matches[2];
            $literal = $partialRevokes ? $schema : str_replace('_', '\\_', $schema);
            self::require($scope === '`'.$literal.'`' || ($partialRevokes && $scope === $schema));
            $found = true;
            $permissions = explode(', ', $matches[1]);
            self::require(count(array_unique($permissions)) === count($permissions));
            self::require(! in_array('ALL PRIVILEGES', $permissions, true) || $permissions === ['ALL PRIVILEGES']);
            $allowed = ['ALL PRIVILEGES', 'SELECT', 'INSERT', 'UPDATE', 'DELETE', 'ALTER', 'DROP', 'CREATE', 'INDEX', 'REFERENCES', 'CREATE TEMPORARY TABLES', 'LOCK TABLES', 'EXECUTE', 'CREATE VIEW', 'SHOW VIEW', 'CREATE ROUTINE', 'ALTER ROUTINE', 'EVENT', 'TRIGGER'];
            self::require(array_diff($permissions, $allowed) === []);
            foreach ($caps as $operation => $value) {
                $caps[$operation] = $value || in_array('ALL PRIVILEGES', $permissions, true) || in_array(strtoupper($operation), $permissions, true);
            }
        }
        self::require($found);

        return $caps;
    }

    /** @param array<string, mixed> $actual @param array<string, string> $expected */
    public static function validateContainer(array $actual, array $expected): void
    {
        foreach (['id', 'image', 'volume'] as $key) {
            self::require(($actual[$key] ?? null) === ($expected[$key] ?? null));
        }
        self::require(($actual['running'] ?? null) === true);
        self::require(($actual['memory'] ?? null) === 805306368 && ($actual['cpus'] ?? null) === 1000000000 && ($actual['pids'] ?? null) === 256);
        self::require(($actual['ports']['3306/tcp'] ?? null) === [['HostIp' => '127.0.0.1', 'HostPort' => $expected['port']]]);
        foreach ($actual['ports'] as $port => $bindings) {
            self::require($port === '3306/tcp' || $bindings === null);
        }
    }

    /** @param list<mixed> $bindings @param list<string> $fixtureIds */
    public static function assertTestQuery(string $query, array $bindings, array $fixtureIds, string $run): void
    {
        $sql = strtolower(preg_replace('/\s+/', ' ', str_replace('`', '', trim($query))));
        self::require(! str_contains($sql, ';') && ! str_contains($sql, '--') && ! str_contains($sql, '/*'));
        self::require(preg_match('/\b(into outfile|into dumpfile|load_file|sleep|benchmark|get_lock)\b/', $sql) !== 1);
        if (preg_match('/\A(select|show|explain)\s/', $sql) === 1) {
            return;
        }
        if (preg_match('/\Ainsert into (users|security_audit_events) \(([^)]+)\) values \(([^)]+)\)\z/D', $sql, $match) === 1) {
            $columns = explode(', ', $match[2]);
            self::require(count($columns) === count($bindings) && ! in_array('id', $columns, true));
            self::require($match[3] === implode(', ', array_fill(0, count($columns), '?')));
            if ($match[1] === 'users') {
                $values = array_combine($columns, $bindings);
                self::require(is_string($values['email'] ?? null) && str_starts_with($values['email'], 'audit-'.$run.'-') && str_ends_with($values['email'], '@example.invalid'));
            }

            return;
        }
        if (preg_match('/\Aupdate users set ((?:(?:users\.)?[a-z_]+ = \?, )*(?:users\.)?[a-z_]+ = \?) where (?:users\.)?id = \?\z/D', $sql, $match) === 1) {
            $fields = array_map(function (string $part): string {
                $field = substr($part, 0, -4);

                return str_starts_with($field, 'users.') ? substr($field, 6) : $field;
            }, explode(', ', $match[1]));
            self::require(array_diff($fields, ['name', 'email', 'admin_role', 'admin_position', 'updated_at']) === []);
            self::require(count($bindings) === count($fields) + 1);
            self::require(in_array((string) end($bindings), $fixtureIds, true));

            return;
        }
        if ($sql === 'delete from users where id = ?') {
            self::require(count($bindings) === 1 && in_array((string) $bindings[0], $fixtureIds, true));

            return;
        }
        self::refuse();
    }

    public static function installQueryBoundary(Connection $connection): void
    {
        self::require($connection->getDriverName() === 'mysql');
        $connection->beforeExecuting(function (string $query, array $bindings, Connection $owner) use ($connection): void {
            self::require($owner === $connection);
            SecurityAuditRuntime::verifyIncluded();
            self::assertTestQuery($query, $bindings, self::$fixtureIds, self::env('UIM_QA_RUN_UUID'));
        });
    }

    public static function assertConnection(Connection $connection): void
    {
        self::require($connection->getDriverName() === 'mysql' && $connection->getDatabaseName() === self::env('DB_DATABASE'));
        self::identity($connection->getPdo());
    }

    public static function registerFixture(string $id): void
    {
        self::require(preg_match('/\A[1-9][0-9]*\z/D', $id) === 1);
        $minimum = (string) self::readState('testing')['users_max'];
        self::require(strlen($id) > strlen($minimum) || (strlen($id) === strlen($minimum) && strcmp($id, $minimum) > 0));
        self::$fixtureIds[] = $id;
    }

    /** @return array<string, string> */
    public static function expectedChecks(): array
    {
        $source = file_get_contents(self::root().'/database/migrations/'.self::MIGRATION.'.php');
        preg_match_all('/CONSTRAINT `([^`]+)` CHECK (\((?:[^()]++|(?2))*\))/', $source, $matches, PREG_SET_ORDER);
        $checks = [];
        foreach ($matches as $match) {
            self::require(! isset($checks[$match[1]]));
            $checks[$match[1]] = $match[2];
        }
        self::require(count($checks) === 15);
        ksort($checks);

        return $checks;
    }

    private const CHECK_IDENTIFIERS = ['actor_kind', 'actor_key', 'outcome', 'phase', 'verification',
        'verification_method', 'event_ordinal', 'schema_version', 'before_state',
        'after_state', 'resource_key', 'actor_scope', 'context'];

    private const CHECK_WORDS = ['IN', 'AND', 'OR', 'IS', 'NULL', 'NOT', 'CHAR_LENGTH', 'JSON_TYPE',
        'COALESCE', 'JSON_STORAGE_SIZE'];

    private const CHECK_FUNCTIONS = ['CHAR_LENGTH', 'JSON_TYPE', 'COALESCE', 'JSON_STORAGE_SIZE'];

    /** Only the introducers observed in approved MySQL 8.0.45 output. */
    private const CHECK_INTRODUCERS = ['latin1', 'utf8mb4'];

    private static function normalizeCheck(string $value): string
    {
        // Precedence-aware comparison of the approved expressions, not SQL equivalence parsing.
        // Unknown syntax (including escapes/comments) fails closed. MySQL's redundant
        // parentheses and the approved _latin1/_utf8mb4 introducers are harmless; escaped
        // literals require exactly one backslash and grouping still changes the AST.
        self::require($value !== '' && strlen($value) <= 16384);
        $tokens = [];
        $offset = 0;
        $depth = 0;
        while ($offset < strlen($value)) {
            self::require(preg_match("/\\G(?:[ \\t\\r\\n]+|\\\\'[A-Za-z_]+\\\\'|'[A-Za-z_]+'|`[a-z_]+`|_[A-Za-z0-9]+|[A-Za-z_]+|[0-9]+|<>|<=|>=|[=<>+(),])/", $value, $match, 0, $offset) === 1);
            $token = $match[0];
            $offset += strlen($token);
            if (ctype_space($token)) {
                continue;
            }
            if ($token[0] === '\\') {
                self::require(substr($token, 0, 2) === "\\'" && substr($token, -2) === "\\'");
                $literal = substr($token, 2, -2);
                self::require(preg_match('/\A[A-Za-z_]+\z/D', $literal) === 1);
                $tokens[] = ['escaped_literal', "'".$literal."'"];
            } elseif ($token[0] === "'") {
                $tokens[] = ['literal', $token];
            } elseif ($token[0] === '`') {
                $identifier = substr($token, 1, -1);
                self::require(in_array($identifier, self::CHECK_IDENTIFIERS, true));
                $tokens[] = ['identifier', $identifier];
            } elseif (ctype_alpha($token[0]) || $token[0] === '_') {
                $word = strtoupper($token);
                if (in_array($word, self::CHECK_WORDS, true)) {
                    $tokens[] = ['word', $word];
                } elseif (preg_match('/\A_[A-Za-z0-9]+\z/D', $token) === 1) {
                    $introducer = strtolower(substr($token, 1));
                    self::require(in_array($introducer, self::CHECK_INTRODUCERS, true));
                    $tokens[] = ['introducer', $introducer];
                } else {
                    self::require(in_array($token, self::CHECK_IDENTIFIERS, true));
                    $tokens[] = ['identifier', $token];
                }
            } elseif (ctype_digit($token[0])) {
                $tokens[] = ['number', $token];
            } else {
                $tokens[] = ['symbol', $token];
            }
            $depth += ($token === '(' ? 1 : 0) - ($token === ')' ? 1 : 0);
            self::require($depth >= 0 && $depth <= 32 && count($tokens) <= 512);
        }
        self::require($tokens !== [] && $depth === 0);
        $index = 0;
        $ast = self::parseCheckOr($tokens, $index);
        self::require($index === count($tokens));

        return json_encode($ast, JSON_THROW_ON_ERROR);
    }

    /** @param list<array{0:string,1:string}> $tokens */
    private static function parseCheckOr(array $tokens, int &$index): array
    {
        $left = self::parseCheckAnd($tokens, $index);
        while (self::checkToken($tokens, $index, 'word', 'OR')) {
            $index++;
            $left = ['or', $left, self::parseCheckAnd($tokens, $index)];
        }

        return $left;
    }

    /** @param list<array{0:string,1:string}> $tokens */
    private static function parseCheckAnd(array $tokens, int &$index): array
    {
        $left = self::parseCheckNot($tokens, $index);
        while (self::checkToken($tokens, $index, 'word', 'AND')) {
            $index++;
            $left = ['and', $left, self::parseCheckNot($tokens, $index)];
        }

        return $left;
    }

    /** @param list<array{0:string,1:string}> $tokens */
    private static function parseCheckNot(array $tokens, int &$index): array
    {
        if (self::checkToken($tokens, $index, 'word', 'NOT')) {
            $index++;

            return self::negateCheck(self::parseCheckNot($tokens, $index));
        }

        return self::parseCheckComparison($tokens, $index);
    }

    /** @param array<int, mixed> $expression */
    private static function negateCheck(array $expression): array
    {
        return match ($expression[0]) {
            'not' => $expression[1],
            'and' => ['or', self::negateCheck($expression[1]), self::negateCheck($expression[2])],
            'or' => ['and', self::negateCheck($expression[1]), self::negateCheck($expression[2])],
            'cmp' => ['cmp', self::negateOperator($expression[1]), $expression[2], $expression[3]],
            'isnull' => ['isnull', $expression[1], ! $expression[2]],
            default => ['not', $expression],
        };
    }

    private static function negateOperator(string $operator): string
    {
        return match ($operator) {
            '=' => '<>',
            '<>' => '=',
            '<' => '>=',
            '>' => '<=',
            '<=' => '>',
            '>=' => '<',
            default => self::refuse(),
        };
    }

    /** @param list<array{0:string,1:string}> $tokens */
    private static function parseCheckComparison(array $tokens, int &$index): array
    {
        $left = self::parseCheckAdditive($tokens, $index);
        $token = $tokens[$index] ?? null;
        if ($token !== null && $token[0] === 'symbol' && in_array($token[1], ['=', '<>', '<', '>', '<=', '>='], true)) {
            $operator = $token[1];
            $index++;

            return ['cmp', $operator, $left, self::parseCheckAdditive($tokens, $index)];
        }
        if (self::checkToken($tokens, $index, 'word', 'IN')) {
            $index++;
            self::require(self::checkToken($tokens, $index, 'symbol', '('));
            $index++;
            $items = [self::parseCheckOr($tokens, $index)];
            while (self::checkToken($tokens, $index, 'symbol', ',')) {
                $index++;
                $items[] = self::parseCheckOr($tokens, $index);
            }
            self::require(self::checkToken($tokens, $index, 'symbol', ')'));
            $index++;

            return ['in', $left, $items];
        }
        if (self::checkToken($tokens, $index, 'word', 'IS')) {
            $index++;
            $not = false;
            if (self::checkToken($tokens, $index, 'word', 'NOT')) {
                $not = true;
                $index++;
            }
            self::require(self::checkToken($tokens, $index, 'word', 'NULL'));
            $index++;

            return ['isnull', $left, $not];
        }

        return $left;
    }

    /** @param list<array{0:string,1:string}> $tokens */
    private static function parseCheckAdditive(array $tokens, int &$index): array
    {
        $left = self::parseCheckPrimary($tokens, $index);
        while (self::checkToken($tokens, $index, 'symbol', '+')) {
            $index++;
            $left = ['add', $left, self::parseCheckPrimary($tokens, $index)];
        }

        return $left;
    }

    /** @param list<array{0:string,1:string}> $tokens */
    private static function parseCheckPrimary(array $tokens, int &$index): array
    {
        $token = $tokens[$index] ?? null;
        self::require($token !== null);
        if ($token[0] === 'identifier') {
            $index++;

            return ['id', $token[1]];
        }
        if ($token[0] === 'literal') {
            $index++;

            return ['literal', $token[1]];
        }
        if ($token[0] === 'number') {
            $index++;
            $digits = ltrim($token[1], '0');

            return ['number', $digits === '' ? '0' : $digits];
        }
        if ($token[0] === 'introducer') {
            self::require(in_array($token[1], self::CHECK_INTRODUCERS, true));
            $index++;
            $literal = $tokens[$index] ?? null;
            self::require($literal !== null && in_array($literal[0], ['literal', 'escaped_literal'], true));
            $index++;

            return ['literal', $literal[1]];
        }
        if ($token[0] === 'word' && in_array($token[1], self::CHECK_FUNCTIONS, true)) {
            $function = $token[1];
            $index++;
            self::require(self::checkToken($tokens, $index, 'symbol', '('));
            $index++;
            $arguments = [self::parseCheckOr($tokens, $index)];
            while (self::checkToken($tokens, $index, 'symbol', ',')) {
                $index++;
                $arguments[] = self::parseCheckOr($tokens, $index);
            }
            self::require(self::checkToken($tokens, $index, 'symbol', ')'));
            $index++;

            return ['call', $function, $arguments];
        }
        if (self::checkToken($tokens, $index, 'symbol', '(')) {
            $index++;
            $expression = self::parseCheckOr($tokens, $index);
            self::require(self::checkToken($tokens, $index, 'symbol', ')'));
            $index++;

            return $expression;
        }

        self::refuse();
    }

    /** @param list<array{0:string,1:string}> $tokens */
    private static function checkToken(array $tokens, int $index, string $type, ?string $value = null): bool
    {
        return isset($tokens[$index]) && $tokens[$index][0] === $type
            && ($value === null || $tokens[$index][1] === $value);
    }

    /** @param array<string, string> $checks Raw, enforced clauses indexed by exact name. */
    public static function assertChecks(array $checks): void
    {
        $expected = self::expectedChecks();
        ksort($checks);
        self::require(array_keys($checks) === array_keys($expected));
        foreach ($expected as $name => $expression) {
            self::require(is_string($checks[$name]));
            self::require(self::normalizeCheck($checks[$name]) === self::normalizeCheck($expression));
        }
    }

    /**
     * PHPUnit 12 emits a root <testsuites> with either root totals or a combined
     * child <testsuite>. Count the testcase nodes themselves so a nested or split
     * report cannot make the post-run invariant read only the first suite.
     *
     * @return array{tests:int, assertions:int, failures:int, errors:int, skipped:int, classes:list<string>}
     */
    public static function summarizeJunit(string $path): array
    {
        self::privatePath($path);
        $contents = file_get_contents($path);
        self::require($contents !== false && strlen($contents) <= 4194304);
        $xml = simplexml_load_string($contents, SimpleXMLElement::class, LIBXML_NONET);
        self::require($xml !== false && $xml->getName() === 'testsuites');
        $cases = $xml->xpath('//testcase');
        self::require(is_array($cases) && $cases !== []);
        $classes = [];
        $assertions = 0;
        $failures = 0;
        $errors = 0;
        $skipped = 0;
        foreach ($cases as $case) {
            $class = (string) $case['class'];
            self::require($class !== '');
            $classes[] = $class;
            $assertions += (int) $case['assertions'];
            $failures += count($case->xpath('./failure') ?: []);
            $errors += count($case->xpath('./error') ?: []);
            $skipped += count($case->xpath('./skipped') ?: []);
        }
        $summary = ['tests' => count($cases), 'assertions' => $assertions, 'failures' => $failures,
            'errors' => $errors, 'skipped' => $skipped];
        // When PHPUnit publishes totals, they must agree with the actual testcase nodes.
        $totals = isset($xml['tests']) ? $xml : (count($xml->testsuite) === 1 ? $xml->testsuite[0] : null);
        if ($totals !== null) {
            foreach ($summary as $attribute => $expected) {
                if (isset($totals[$attribute])) {
                    self::require((int) $totals[$attribute] === $expected);
                }
            }
        }
        $classes = array_values(array_unique($classes));
        sort($classes);

        return $summary + ['classes' => $classes];
    }

    /** Public, pure source digest: an independent reviewer supplies the expected value. */
    public static function sourceFingerprint(): string
    {
        return SecurityAuditRuntime::fingerprint(self::root());
    }

    public static function preflight(): void
    {
        self::assertLockedContext();
        self::identity(self::pdo());
    }

    /** Enter PHPUnit only after bootstrap/source verification, never via raw PHP. */
    public static function runTests(): void
    {
        self::assertLockedContext();
        self::require((self::readState('testing')['run_uuid'] ?? null) === self::env('UIM_QA_RUN_UUID'));
        $arguments = [self::root().'/vendor/bin/phpunit', '--no-configuration', '--bootstrap', 'vendor/autoload.php',
            '--do-not-cache-result', '--colors=never', '--log-junit', self::runtime().'/junit.xml', ...self::TEST_FILES];
        $_SERVER['argv'] = $GLOBALS['argv'] = $arguments;
        $_SERVER['argc'] = $GLOBALS['argc'] = count($arguments);
        SecurityAuditRuntime::verifySources();
        require self::root().'/vendor/bin/phpunit';
    }

    /** @param list<string> $command */
    private static function command(array $command, string $label, int $timeout = 60): string
    {
        SecurityAuditRuntime::verifySources();
        self::require(preg_match('/\A[a-z-]+\z/D', $label) === 1);
        $out = self::runtime().'/'.$label.'.out';
        $err = self::runtime().'/'.$label.'.err';
        $stdout = fopen($out, 'x');
        $stderr = fopen($err, 'x');
        self::require($stdout !== false && $stderr !== false);
        chmod($out, 0600);
        chmod($err, 0600);
        $fd = (int) self::env('UIM_QA_LOCK_FD');
        $lockStream = fopen('php://fd/'.$fd, 'r+');
        self::require($lockStream !== false);
        $process = proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => $stdout, 2 => $stderr, $fd => $lockStream], $pipes, self::root(), null, ['bypass_shell' => true]);
        self::require(is_resource($process));
        $deadline = microtime(true) + $timeout;
        do {
            $status = proc_get_status($process);
            if (! $status['running']) {
                break;
            }
            if (microtime(true) > $deadline) {
                proc_terminate($process);
                self::refuse();
            }
            usleep(20000);
        } while (true);
        $closed = proc_close($process);
        fclose($stdout);
        fclose($stderr);
        fclose($lockStream);
        self::require(($status['exitcode'] >= 0 ? $status['exitcode'] : $closed) === 0);
        self::require(filesize($out) <= 4194304 && filesize($err) <= 4194304);

        return file_get_contents($out);
    }

    private static function pdo(): PDO
    {
        return new PDO('mysql:host=127.0.0.1;port='.self::env('DB_PORT').';dbname='.self::env('DB_DATABASE'), self::env('DB_USERNAME'), self::env('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
    }

    /** @return array<string, bool> */
    private static function identity(PDO $pdo): array
    {
        $identity = $pdo->query('SELECT DATABASE(), CURRENT_USER(), VERSION(), @@server_uuid, CURRENT_ROLE(), TIMEDIFF(NOW(), UTC_TIMESTAMP())')->fetch(PDO::FETCH_NUM);
        self::require($identity === [self::env('DB_DATABASE'), self::env('UIM_QA_EXPECTED_CURRENT_USER'), self::env('UIM_QA_MYSQL_VERSION'), self::env('UIM_QA_SERVER_UUID'), 'NONE', '00:00:00']);
        $modes = explode(',', $pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn());
        self::require(array_intersect(['STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES'], $modes) !== []);
        $schemas = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys')")->fetchAll(PDO::FETCH_COLUMN);
        self::require($schemas === [self::env('DB_DATABASE')]);
        $grants = array_map(fn (array $row): string => (string) $row[0], $pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_NUM));
        $partialRevokes = (string) $pdo->query('SELECT @@GLOBAL.partial_revokes')->fetchColumn();
        self::require(in_array($partialRevokes, ['0', '1'], true));
        $caps = self::grantCapabilities($grants, self::env('DB_DATABASE'), $partialRevokes === '1');
        self::require($caps['select'] && $caps['insert'] && $caps['update'] && $caps['delete']);

        return $caps;
    }

    /** @return array<string, mixed> */
    private static function snapshot(PDO $pdo): array
    {
        $tables = $pdo->query('SELECT TABLE_NAME, TABLE_TYPE, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME')->fetchAll(PDO::FETCH_NUM);
        self::require(count($tables) > 1 && count($tables) <= 200);
        $schema = [];
        $counts = [];
        foreach ($tables as [$name, $type, $engine]) {
            self::require(preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $name) === 1 && $type === 'BASE TABLE' && $engine === 'InnoDB');
            $create = $pdo->query('SHOW CREATE TABLE `'.$name.'`')->fetch(PDO::FETCH_NUM)[1];
            $schema[$name] = preg_replace('/\sAUTO_INCREMENT=[0-9]+\b/', '', $create);
            $counts[$name] = (int) $pdo->query('SELECT COUNT(*) FROM `'.$name.'`')->fetchColumn();
        }
        self::require(isset($schema['users'], $schema['migrations']) && $counts['migrations'] > 0);
        self::require($pdo->query('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()')->fetchColumn() == 0);
        self::require($pdo->query('SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA = DATABASE()')->fetchColumn() == 0);
        $migrations = $pdo->query('SELECT id, migration, batch FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'")->fetchAll(PDO::FETCH_COLUMN);
        self::require(array_diff(['id', 'name', 'email', 'password', 'role', 'admin_role', 'admin_position', 'position', 'committee_key', 'email_verified_at', 'remember_token', 'created_at', 'updated_at'], $columns) === []);

        return ['schema' => $schema, 'counts' => $counts, 'migrations' => $migrations];
    }

    /** @param array<string, mixed> $snapshot */
    public static function baselineFingerprint(array $snapshot): string
    {
        return hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /** @param array<string, mixed> $snapshot */
    private static function baseline(array $snapshot, string $mode): void
    {
        $expected = array_map(fn (string $path): string => basename($path, '.php'), glob(self::root().'/database/migrations/*.php'));
        if ($mode === 'apply-and-test') {
            $expected = array_values(array_diff($expected, [self::MIGRATION]));
        }
        $actual = array_column($snapshot['migrations'], 'migration');
        sort($expected);
        sort($actual);
        self::require($expected === $actual);
        self::require(isset($snapshot['schema']['security_audit_events']) === ($mode === 'verify-existing'));
        self::require(hash_equals(self::env('UIM_QA_APPROVED_BASELINE_SHA256'), self::baselineFingerprint($snapshot)));
    }

    private static function ledgerSchema(PDO $pdo): void
    {
        $table = $pdo->query("SELECT ENGINE, ROW_FORMAT, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='security_audit_events'")->fetch(PDO::FETCH_NUM);
        self::require($table === ['InnoDB', 'Dynamic', 'utf8mb4_unicode_ci']);
        $rows = $pdo->query("SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLLATION_NAME, COLUMN_DEFAULT, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'security_audit_events' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
        $source = file_get_contents(self::root().'/database/migrations/'.self::MIGRATION.'.php');
        preg_match_all('/^  `([a-z_]+)` (BIGINT UNSIGNED|SMALLINT UNSIGNED|CHAR\(\d+\)|VARCHAR\(\d+\)|JSON|DATETIME\(6\))([^\n]*)/m', $source, $matches, PREG_SET_ORDER);
        self::require(count($rows) === 24 && count($matches) === 24);
        foreach ($matches as $index => $match) {
            $row = $rows[$index];
            self::require($row['COLUMN_NAME'] === $match[1] && strtolower($row['COLUMN_TYPE']) === strtolower($match[2]));
            self::require($row['IS_NULLABLE'] === (str_contains($match[3], 'NOT NULL') ? 'NO' : 'YES'));
            self::require($row['COLLATION_NAME'] === (str_contains($match[3], 'ascii_bin') ? 'ascii_bin' : null));
            self::require($row['COLUMN_DEFAULT'] === null && $row['EXTRA'] === ($match[1] === 'id' ? 'auto_increment' : ''));
        }
        $indexes = [];
        foreach ($pdo->query("SELECT INDEX_NAME, COLUMN_NAME, NON_UNIQUE, INDEX_TYPE, SUB_PART, IS_VISIBLE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'security_audit_events' ORDER BY INDEX_NAME, SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC) as $row) {
            self::require($row['INDEX_TYPE'] === 'BTREE' && $row['SUB_PART'] === null && $row['IS_VISIBLE'] === 'YES');
            $indexes[$row['INDEX_NAME']]['columns'][] = $row['COLUMN_NAME'];
            $indexes[$row['INDEX_NAME']]['non_unique'] = (int) $row['NON_UNIQUE'];
        }
        $expected = ['PRIMARY' => ['id'], 'sae_event_uq' => ['event_uuid'], 'sae_operation_uq' => ['origin_uuid', 'operation_uuid', 'event_ordinal'], 'sae_time_idx' => ['occurred_at', 'id'], 'sae_actor_idx' => ['origin_uuid', 'actor_kind', 'actor_key', 'occurred_at', 'id'], 'sae_resource_idx' => ['origin_uuid', 'resource_type', 'resource_key', 'occurred_at', 'id'], 'sae_action_idx' => ['action', 'outcome', 'occurred_at', 'id'], 'sae_request_idx' => ['request_uuid', 'id'], 'sae_causation_idx' => ['causation_event_uuid', 'id']];
        self::require(count($indexes) === count($expected));
        foreach ($expected as $name => $columns) {
            self::require(($indexes[$name]['columns'] ?? null) === $columns);
            self::require($indexes[$name]['non_unique'] === (in_array($name, ['PRIMARY', 'sae_event_uq', 'sae_operation_uq'], true) ? 0 : 1));
        }
        $checks = [];
        foreach ($pdo->query("SELECT t.CONSTRAINT_NAME, c.CHECK_CLAUSE, t.ENFORCED FROM information_schema.TABLE_CONSTRAINTS t JOIN information_schema.CHECK_CONSTRAINTS c ON c.CONSTRAINT_SCHEMA=t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME=t.CONSTRAINT_NAME WHERE t.CONSTRAINT_SCHEMA=DATABASE() AND t.TABLE_NAME='security_audit_events' AND t.CONSTRAINT_TYPE='CHECK'")->fetchAll(PDO::FETCH_ASSOC) as $row) {
            self::require($row['ENFORCED'] === 'YES');
            self::require(! isset($checks[$row['CONSTRAINT_NAME']]));
            $checks[$row['CONSTRAINT_NAME']] = $row['CHECK_CLAUSE'];
        }
        self::assertChecks($checks);
        self::require($pdo->query("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='security_audit_events'")->fetchColumn() == 0);
    }

    /** @param list<string> $args */
    public static function run(array $args): void
    {
        self::require(count($args) === 2 && $args[0] === 'run' && in_array($args[1], ['apply-and-test', 'verify-existing'], true));
        umask(0077);
        date_default_timezone_set('UTC');
        self::assertLockedContext();
        $mode = $args[1];
        self::require(self::readState('launch')['mode'] === $mode);
        self::require(! file_exists(self::runtime().'/baseline.json') && ! file_exists(self::runtime().'/testing.json') && ! file_exists(self::runtime().'/result.json'));
        self::require($mode !== 'apply-and-test' || self::env('UIM_QA_ALLOW_MIGRATIONS') === '1');

        // Deliberately select fields; never inspect Docker Config.Env or secret mounts.
        $format = '{"id":{{json .Id}},"image":{{json .Config.Image}},"running":{{json .State.Running}},"volume":{{range .Mounts}}{{if eq .Destination "/var/lib/mysql"}}{{json .Name}}{{end}}{{end}},"ports":{{json .NetworkSettings.Ports}},"memory":{{.HostConfig.Memory}},"cpus":{{.HostConfig.NanoCpus}},"pids":{{.HostConfig.PidsLimit}}}';
        $docker = json_decode(self::command(['docker', 'inspect', '--format', $format, self::env('UIM_QA_CONTAINER')], 'container'), true, 16, JSON_THROW_ON_ERROR);
        self::validateContainer($docker, ['id' => self::env('UIM_QA_EXPECTED_CONTAINER_ID'), 'image' => self::env('UIM_QA_EXPECTED_IMAGE'), 'volume' => self::env('UIM_QA_EXPECTED_VOLUME'), 'port' => self::env('DB_PORT')]);
        self::command(['/bin/bash', '-p', self::root().'/scripts/qa/preflight.sh'], 'preflight');
        $app = self::application();
        $pdo = self::pdo();
        $caps = self::identity($pdo);
        $before = self::snapshot($pdo);
        self::baseline($before, $mode);
        self::writeState('baseline', $before);

        if ($mode === 'apply-and-test') {
            self::require($caps['create']);
            SecurityAuditRuntime::verifySources();
            // Baseline checked above: migrate cannot initialize repository or load schema state.
            $input = new ArrayInput([
                'command' => 'migrate', '--database' => 'mysql', '--realpath' => true,
                '--path' => [self::root().'/database/migrations/'.self::MIGRATION.'.php'],
                '--no-interaction' => true,
            ]);
            $output = new BufferedOutput;
            self::require($app->make(Kernel::class)->handle($input, $output) === 0);
        }
        self::identity($pdo);
        self::ledgerSchema($pdo);
        $ready = self::snapshot($pdo);
        $withoutLedger = $ready;
        unset($withoutLedger['schema']['security_audit_events'], $withoutLedger['counts']['security_audit_events']);
        $prior = $before;
        unset($prior['schema']['security_audit_events'], $prior['counts']['security_audit_events']);
        if ($mode === 'apply-and-test') {
            self::require($withoutLedger['counts']['migrations'] === $prior['counts']['migrations'] + 1);
            $withoutLedger['counts']['migrations']--;
        }
        self::require($withoutLedger['schema'] === $prior['schema'] && $withoutLedger['counts'] === $prior['counts']);
        $markers = $ready['migrations'];
        if ($mode === 'apply-and-test') {
            $added = array_pop($markers);
            self::require($added['migration'] === self::MIGRATION && $markers === $before['migrations']);
        } else {
            self::require($markers === $before['migrations']);
        }
        $maximum = (string) $pdo->query('SELECT COALESCE(MAX(id),0) FROM users')->fetchColumn();
        self::writeState('testing', ['run_uuid' => self::env('UIM_QA_RUN_UUID'), 'users_max' => $maximum]);
        unset($app);
        $junit = self::runtime().'/junit.xml';
        self::command(['/bin/bash', '-p', self::root().'/scripts/qa/security-audit-php.sh', 'tests'], 'tests', 300);
        self::identity($pdo);
        $after = self::snapshot($pdo);
        self::require($ready['schema'] === $after['schema'] && $ready['migrations'] === $after['migrations']);
        foreach ($ready['counts'] as $table => $count) {
            self::require(in_array($table, ['users', 'security_audit_events'], true) || $after['counts'][$table] === $count);
        }
        self::require($after['counts']['security_audit_events'] >= $ready['counts']['security_audit_events']);
        $summary = self::summarizeJunit($junit);
        $result = ['tests' => $summary['tests'], 'assertions' => $summary['assertions'], 'failures' => $summary['failures'], 'errors' => $summary['errors'], 'qa_capabilities' => $caps, 'deployment_append_only' => 'NOT VERIFIED'];
        self::require($result['tests'] === 22 && $result['failures'] === 0 && $result['errors'] === 0 && $summary['skipped'] === 0);
        $expectedClasses = self::TEST_CLASSES;
        sort($expectedClasses);
        self::require($summary['classes'] === $expectedClasses);
        self::writeState('result', $result);
        echo json_encode($result, JSON_THROW_ON_ERROR)."\n";
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Direct QA helper entry refused; use the separately approved isolated launcher.\n");
    exit(2);
}
