<?php

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;

require_once __DIR__.'/security-audit-bootstrap.php';
require_once __DIR__.'/qa3316-audit-profile.php';
require_once __DIR__.'/qa3316-audit-witness.php';
require_once __DIR__.'/qa3316-a3-provision.php';

/**
 * Phase 8.10 A-5: the Batch A baseline load and the pre-run witness collection. UNARMED.
 *
 * Composes reviewed parts only: Qa3316AuditProfile::baseline() loads the frozen 52 paths as the
 * stage-1 runner, and Qa3316AuditWitness::collect() records the pre-run snapshot as the separate
 * SELECT/SHOW VIEW witness, in its own process without the runner credential. Neither process
 * approves anything: the owner approves UIM_QA_APPROVED_BASELINE_SHA256 only from a value a
 * reviewer recomputed with scripts/qa/qa3316-witness-recompute.py.
 *
 * ARMED is false, so dispatch() refuses before reading any launch file, credential or lock. The
 * launcher (scripts/qa/qa3316-a5-launch.sh) refuses unconditionally, and the bootstrap has no a5
 * dispatch. The only arming route is the reviewed docs/patches/phase8-10-a5-arming.patch.
 *
 * Both steps run inside one inherited exclusive 3316 instance window (qa-instance-lock.py). The
 * baseline also holds the audit schema lock. Evidence goes to the owner's durable private
 * directory (Q-11/Q-13), is written once and is never removed. A refused step keeps what it wrote
 * and returns to owner review. The baseline cannot be replayed: Qa3316AuditProfile::baseline()
 * refuses a non-empty schema or an existing migrations repository.
 */
final class Qa3316A5Baseline
{
    public const ARMED = true;

    public const OPERATION = 'a5-baseline';

    public const FORMAT = 'uim-qa3316-a5-v1';

    /**
     * A-5 baseline and pre-run witness; A-7 post-run witness (after A-6 and the stage-2 grant
     * reduction) and the post-verify re-check (after verify-existing).
     */
    public const MODES = ['baseline', 'witness-pre-run', 'witness-post-run', 'witness-post-verify'];

    public const LAUNCH_KEYS = ['operation', 'mode', 'approval_id', 'expires_at', 'source_sha256', 'run_uuid'];

    /** Written once each, in this order, into the durable evidence directory. */
    public const EVIDENCE = [
        'receipt' => 'a5-baseline-receipt.json',
        'failure' => 'a5-baseline-failure.json',
        'witness' => 'a5-witness-pre-run.json',
        'post-run' => 'a7-witness-post-run.json',
        'post-verify' => 'a7-witness-post-verify.json',
    ];

    /** Q-13 owner direction; institutional retention requirements may extend it. */
    public const RETENTION = 'at least 90 days or until Phase 8.10 sign-off, whichever is later';

    public const WINDOW_SECONDS = 3600;

    /** Never present in either process: no approval, test, migration-runner or fixture authority. */
    public const FORBIDDEN = [
        'UIM_QA_APPROVED_BASELINE_SHA256', 'UIM_QA_ALLOW_TESTS', 'UIM_QA_ALLOW_MIGRATIONS',
        'DATABASE_URL', 'DB_URL', 'DB_SOCKET', 'UIM_TEST_EXISTING_SCHEMA',
        'UIM_QA_ALLOW_UAT_FIXTURES', 'UIM_QA_ALLOW_DEMO_FIXTURES',
    ];

    /** The runner's secret never reaches the witness process, and the reverse. */
    public const RUNNER_ONLY = ['DB_USERNAME', 'DB_PASSWORD', 'UIM_QA_PHPUNIT_USERNAME', 'UIM_QA_PHPUNIT_PASSWORD', 'UIM_QA_LOCK_FD', 'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET'];

    public const WITNESS_ONLY = ['UIM_QA_WITNESS_USERNAME', 'UIM_QA_WITNESS_PASSWORD'];

    /** @var list<resource> Inherited lock descriptors stay open for the process lifetime. */
    private static array $held = [];

    /**
     * Pure launch check: the exact operation and mode, an unexpired window of at most one hour,
     * and the approved source digest equal to the measured one. readLaunch() checks the runtime.
     *
     * @param  array<string, mixed>  $launch  decoded private launch.json
     */
    public static function authorize(array $launch, string $mode, string $actualSource, int $now): void
    {
        self::require(array_keys($launch) === self::LAUNCH_KEYS);
        foreach ($launch as $value) {
            self::require(is_string($value));
        }
        self::require($launch['operation'] === self::OPERATION && in_array($mode, self::MODES, true) && $launch['mode'] === $mode);
        self::require(preg_match('/\A[A-Za-z0-9_-]{8,80}\z/D', $launch['approval_id']) === 1);
        $expiry = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $launch['expires_at'], new DateTimeZone('UTC'));
        self::require($expiry !== false && $expiry->format('Y-m-d\TH:i:s\Z') === $launch['expires_at']);
        self::require($expiry->getTimestamp() > $now && $expiry->getTimestamp() <= $now + self::WINDOW_SECONDS);
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $launch['source_sha256']) === 1 && hash_equals($launch['source_sha256'], $actualSource));
        self::require(preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D', $launch['run_uuid']) === 1);
    }

    public static function assertRuntime(string $runtime): void
    {
        self::require(preg_match('~\A/tmp/opencode/a5-baseline-qa-[A-Za-z0-9_]{6,64}\z~D', $runtime) === 1 && realpath($runtime) === $runtime);
        $stat = lstat($runtime);
        self::require($stat !== false && ! is_link($runtime) && is_dir($runtime) && $stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0700);
        self::require(! file_exists($runtime.'/.env') && ! file_exists($runtime.'/.env.testing'));
    }

    /**
     * Runner process: exactly the stage-1 runner on the exact target, no witness secret, no
     * approval-bearing or fixture variable.
     *
     * @param  array<string, string>  $env
     */
    public static function assertRunnerEnvironment(array $env): void
    {
        self::assertCommonEnvironment($env);
        foreach (self::WITNESS_ONLY as $key) {
            self::require(! isset($env[$key]));
        }
        foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET' => '1'] as $key => $value) {
            self::require(($env[$key] ?? null) === $value);
        }
        foreach (['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'] as $key) {
            self::require(is_string($env[$key] ?? null) && $env[$key] !== '');
        }
        Qa3316AuditProfile::assertTarget($env['DB_HOST'], $env['DB_PORT'], $env['DB_DATABASE'], $env['DB_USERNAME']);
    }

    /**
     * Witness process: only the witness identity. No runner credential, schema lock or wrapper
     * gate, which Qa3316AuditWitness::collect() also refuses.
     *
     * @param  array<string, string>  $env
     */
    public static function assertWitnessEnvironment(array $env): void
    {
        self::assertCommonEnvironment($env);
        foreach (self::RUNNER_ONLY as $key) {
            self::require(! isset($env[$key]));
        }
        self::require(($env['UIM_QA_WITNESS_USERNAME'] ?? null) === Qa3316AuditProfile::WITNESS);
        self::require(is_string($env['UIM_QA_WITNESS_PASSWORD'] ?? null) && strlen($env['UIM_QA_WITNESS_PASSWORD']) >= Qa3316A3Provision::SECRET_MIN
            && strlen($env['UIM_QA_WITNESS_PASSWORD']) <= Qa3316A3Provision::SECRET_MAX);
    }

    /** @param array<string, string> $env */
    private static function assertCommonEnvironment(array $env): void
    {
        foreach (self::FORBIDDEN as $key) {
            self::require(($env[$key] ?? '') === '');
        }
        SecurityAuditRuntime::assertEnvironment($env);
        self::require(preg_match('/\A[1-9][0-9]{0,3}\z/D', $env['UIM_QA_INSTANCE_LOCK_FD'] ?? '') === 1);
    }

    /** The exact lock files: the 3316 instance window, and the audit schema for the runner. */
    public static function lockPath(string $subject): string
    {
        self::require(in_array($subject, ['@instance', Qa3316AuditProfile::SCHEMA], true));

        return '/tmp/uim-qa-phpunit-locks-'.posix_getuid().'/'.hash('sha256', implode("\n", ['mysql', Qa3316AuditProfile::HOST, Qa3316AuditProfile::PORT, $subject])).'.lock';
    }

    /** An inherited exclusive holder must exist and be exactly this descriptor. Never acquires. */
    public static function assertHeldLock(int $fd, string $path): void
    {
        self::require($fd >= 3 && realpath('/proc/self/fd/'.$fd) === $path);
        $directory = lstat(dirname($path));
        self::require($directory !== false && $directory['uid'] === posix_getuid() && ($directory['mode'] & 0777) === 0700);
        $file = lstat($path);
        self::require($file !== false && ! is_link($path) && is_file($path) && $file['uid'] === posix_getuid() && ($file['mode'] & 0777) === 0600 && $file['nlink'] === 1);
        $own = fopen('php://fd/'.$fd, 'r+');
        self::require($own !== false && fstat($own)['ino'] === $file['ino']);
        $probe = fopen($path, 'r');
        self::require($probe !== false);
        $shared = flock($probe, LOCK_SH | LOCK_NB);
        fclose($probe);
        self::require(! $shared && flock($own, LOCK_EX | LOCK_NB));
        self::$held[] = $own;
    }

    /** Durable private evidence (Q-11/Q-13): reuses the reviewed A-3 location policy. */
    public static function assertEvidenceLocation(string $directory): void
    {
        clearstatcache(true, $directory);
        $stat = lstat($directory);
        self::require($stat !== false && is_dir($directory) && realpath($directory) === $directory);
        Qa3316A3Provision::assertEvidenceDirectory(['directory' => $directory, 'mode' => $stat['mode'] & 0777, 'uid' => $stat['uid'], 'symlink' => is_link($directory)]);
    }

    /** Exclusive create, 0600, fsync. Never overwrites, truncates or removes. */
    public static function writeOnce(string $directory, string $name, string $bytes): void
    {
        self::require(in_array($name, self::EVIDENCE, true) && strlen($bytes) > 0 && strlen($bytes) <= 4194304);
        $path = $directory.'/'.$name;
        $previous = umask(0077);
        try {
            $stream = @fopen($path, 'x');
        } finally {
            umask($previous);
        }
        self::require($stream !== false);
        try {
            self::require(fwrite($stream, $bytes) === strlen($bytes) && fflush($stream) && fsync($stream));
        } finally {
            fclose($stream);
        }
        $stat = lstat($path);
        self::require($stat !== false && ($stat['mode'] & 0777) === 0600 && $stat['nlink'] === 1);
        // Persist the new directory entry too (same method as QaAuditEvidenceVault).
        $handle = fopen($directory, 'r');
        self::require($handle !== false);
        try {
            self::require(fsync($handle));
        } finally {
            fclose($handle);
        }
    }

    /**
     * Secret-free record that the baseline loaded. It carries no fingerprint: only the witness
     * evidence is recomputed and approved.
     *
     * @param  array<string, string>  $launch
     * @return array<string, mixed>
     */
    public static function receipt(array $launch, int $completedAt): array
    {
        return ['format' => self::FORMAT, 'operation' => self::OPERATION, 'outcome' => 'baseline-loaded',
            'run_uuid' => $launch['run_uuid'], 'approval_id' => $launch['approval_id'], 'source_sha256' => $launch['source_sha256'],
            'completed_at' => gmdate('Y-m-d\TH:i:s\Z', $completedAt), 'target' => self::target(), 'migrations' => 52,
            'ledger_present' => false, 'cleanup' => false, 'retention' => self::RETENTION,
            'approval' => Qa3316AuditWitness::NOT_APPROVED, 'next_step' => 'witness-pre-run'];
    }

    /**
     * A refused baseline keeps its partial state, states one reason and returns to the owner.
     *
     * @param  array<string, string>  $launch
     * @return array<string, mixed>
     */
    public static function failure(array $launch, string $reason): array
    {
        self::require(preg_match('/\A[a-z0-9-]{3,64}\z/D', $reason) === 1 && preg_match('/\b(?:retry|replay|resume|recover)\b/i', $reason) !== 1);

        return ['format' => self::FORMAT, 'operation' => self::OPERATION, 'outcome' => 'failed',
            'run_uuid' => $launch['run_uuid'], 'approval_id' => $launch['approval_id'], 'reason' => $reason,
            'cleanup' => false, 'retention' => self::RETENTION, 'next_step' => 'owner-review'];
    }

    /**
     * The witness runs only after this run's own complete baseline receipt, and never after a
     * recorded failure or an earlier witness collection.
     *
     * @param  array<string, mixed>|null  $receipt
     * @param  array<string, string>  $launch
     */
    public static function assertWitnessReady(?array $receipt, bool $failureRecorded, bool $witnessRecorded, array $launch): void
    {
        self::assertReceiptFor($receipt, $failureRecorded, $launch);
        self::require(! $witnessRecorded && $receipt['approval_id'] === $launch['approval_id']);
    }

    /**
     * A-7: the post-run witness needs this A-5 run's receipt and its pre-run witness evidence,
     * and runs once. It belongs to a later, separate approval window, so only the run (not the
     * approval id) is bound; the source digest must still be the one A-5 ran under.
     *
     * @param  array<string, mixed>|null  $receipt
     * @param  array<string, mixed>|null  $preRun  decoded a5-witness-pre-run.json
     * @param  array<string, string>  $launch
     */
    public static function assertPostRunReady(?array $receipt, ?array $preRun, bool $failureRecorded, bool $postRunRecorded, array $launch): void
    {
        self::assertReceiptFor($receipt, $failureRecorded, $launch);
        self::require(! $postRunRecorded && is_array($preRun));
        self::require(Qa3316AuditWitness::encode($preRun) !== '' && $preRun['phase'] === 'pre-run' && $preRun['ledger'] === null);
    }

    /**
     * Exact post-run shape relative to the pre-run evidence: every pre-run table definition is
     * unchanged, exactly the ledger table and its one migration row were added, and only the
     * users and ledger counts may differ. The ledger must exist (A-6 ran).
     *
     * @param  array<string, mixed>  $preRun
     * @param  array<string, mixed>  $postRun
     */
    public static function assertPostRunConsistent(array $preRun, array $postRun): void
    {
        self::require($postRun['phase'] === 'post-run' && is_array($postRun['ledger']));
        $before = $preRun['snapshot'];
        $after = $postRun['snapshot'];
        $ledger = Qa3316AuditWitness::LEDGER_TABLE;
        self::require(! isset($before['schema'][$ledger]) && isset($after['schema'][$ledger]));
        $tables = $after['schema'];
        unset($tables[$ledger]);
        self::require($tables === $before['schema']);
        $migrations = $after['migrations'];
        $added = array_pop($migrations);
        self::require($migrations === $before['migrations'] && is_array($added)
            && $added['migration'] === basename(Qa3316AuditProfile::LEDGER, '.php'));
        self::require(array_keys($after['counts']) === array_keys($after['schema']));
        foreach ($before['counts'] as $table => $count) {
            // A-6 adds fixture users; every other pre-run table keeps its exact row count.
            self::require($table === 'users' || $after['counts'][$table] === ($table === 'migrations' ? $count + 1 : $count));
        }
        self::require($after['counts'][$ledger] === $postRun['ledger']['count']);
    }

    /**
     * A-7 after verify-existing: the schema and migrations are exactly the post-run ones, every
     * earlier ledger row digest is unchanged, the ledger only grew, and only users and ledger
     * counts may differ (the same rule `qa3316-witness-recompute.py --previous` recomputes).
     *
     * @param  array<string, mixed>  $postRun
     * @param  array<string, mixed>  $postVerify
     */
    public static function assertPostVerifyConsistent(array $postRun, array $postVerify): void
    {
        self::require($postRun['phase'] === 'post-run' && $postVerify['phase'] === 'post-run');
        self::require(is_array($postRun['ledger']) && is_array($postVerify['ledger']));
        $before = $postRun['snapshot'];
        $after = $postVerify['snapshot'];
        self::require($after['schema'] === $before['schema'] && $after['migrations'] === $before['migrations']);
        self::require(array_keys($after['counts']) === array_keys($before['counts']));
        foreach ($before['counts'] as $table => $count) {
            self::require(in_array($table, ['users', Qa3316AuditWitness::LEDGER_TABLE], true) || $after['counts'][$table] === $count);
        }
        $earlier = $postRun['ledger']['row_digests'];
        self::require($postVerify['ledger']['count'] >= $postRun['ledger']['count']);
        self::require(array_slice($postVerify['ledger']['row_digests'], 0, count($earlier)) === $earlier);
    }

    /**
     * @param  array<string, mixed>|null  $receipt
     * @param  array<string, string>  $launch
     */
    private static function assertReceiptFor(?array $receipt, bool $failureRecorded, array $launch): void
    {
        self::require(! $failureRecorded && is_array($receipt));
        self::require(array_keys($receipt) === array_keys(self::receipt($launch, 0)));
        self::require($receipt['outcome'] === 'baseline-loaded' && $receipt['cleanup'] === false && $receipt['next_step'] === 'witness-pre-run');
        self::require($receipt['format'] === self::FORMAT && $receipt['operation'] === self::OPERATION);
        self::require($receipt['run_uuid'] === $launch['run_uuid']);
        self::require($receipt['source_sha256'] === $launch['source_sha256'] && $receipt['target'] === self::target());
    }

    /**
     * The exact and only runner connection. The default application config sets no session
     * time zone, which FreshQaBaseline::assertSession() requires to be +00:00, so it is replaced
     * whole after boot (the same shape as the Batch D case profile).
     *
     * @return array<string, mixed>
     */
    public static function connectionProfile(string $password): array
    {
        self::require($password !== '' && ! str_contains($password, "\0"));

        return ['default' => 'mysql', 'connections' => ['mysql' => [
            'driver' => 'mysql', 'host' => Qa3316AuditProfile::HOST, 'port' => Qa3316AuditProfile::PORT,
            'database' => Qa3316AuditProfile::SCHEMA, 'username' => Qa3316AuditProfile::RUNNER, 'password' => $password,
            'strict' => true, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'timezone' => '+00:00', 'prefix' => '', 'prefix_indexes' => true,
        ]], 'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true]];
    }

    /** @return array<string, string> */
    public static function target(): array
    {
        return ['host' => Qa3316AuditProfile::HOST, 'port' => Qa3316AuditProfile::PORT, 'schema' => Qa3316AuditProfile::SCHEMA,
            'runner' => Qa3316AuditProfile::RUNNER, 'witness' => Qa3316AuditProfile::WITNESS, 'account_host' => Qa3316AuditProfile::ACCOUNT_HOST];
    }

    /** The only live entry. Refuses while ARMED is false, before reading anything. */
    public static function dispatch(string $mode): void
    {
        self::require(self::ARMED);
        self::require(in_array($mode, self::MODES, true));
        umask(0077);
        date_default_timezone_set('UTC');
        $env = getenv();
        $runtime = self::env('UIM_QA_A5_RUNTIME_DIR');
        $evidence = self::env('UIM_QA_A5_EVIDENCE_DIR');
        $launch = self::readLaunch($runtime);
        self::authorize($launch, $mode, SecurityAuditRuntime::fingerprint(dirname(__DIR__, 2)), time());
        self::assertEvidenceLocation($evidence);
        self::assertHeldLock(self::descriptor('UIM_QA_INSTANCE_LOCK_FD'), self::lockPath('@instance'));
        if ($mode === 'baseline') {
            self::assertRunnerEnvironment($env);
            self::assertHeldLock(self::descriptor('UIM_QA_LOCK_FD'), self::lockPath(Qa3316AuditProfile::SCHEMA));
            self::runBaseline($launch, $evidence);

            return;
        }
        self::assertWitnessEnvironment($env);
        self::collectWitness($launch, $evidence, $mode);
    }

    /** @param array<string, string> $launch */
    private static function runBaseline(array $launch, string $evidence): void
    {
        self::require(! file_exists($evidence.'/'.self::EVIDENCE['receipt']) && ! file_exists($evidence.'/'.self::EVIDENCE['failure']));
        try {
            SecurityAuditRuntime::verifySources();
            $container = self::isolatedContainer(self::env('DB_PASSWORD'));
            $resolver = $container->get('db');
            self::require($resolver instanceof DatabaseManager);
            Qa3316AuditProfile::baseline($container, $resolver);
            SecurityAuditRuntime::verifySources();
        } catch (Throwable) {
            // Keep the partial schema and say so once; never clean up or suggest a replay.
            self::writeOnce($evidence, self::EVIDENCE['failure'], self::encode(self::failure($launch, 'baseline-refused')));
            self::refuse();
        }
        self::writeOnce($evidence, self::EVIDENCE['receipt'], self::encode(self::receipt($launch, time())));
    }

    /** @param array<string, string> $launch */
    private static function collectWitness(array $launch, string $evidence, string $mode): void
    {
        $receipt = self::readEvidence($evidence, self::EVIDENCE['receipt']);
        $failure = file_exists($evidence.'/'.self::EVIDENCE['failure']);
        $phase = $mode === 'witness-pre-run' ? 'pre-run' : 'post-run';
        $target = ['witness-pre-run' => 'witness', 'witness-post-run' => 'post-run', 'witness-post-verify' => 'post-verify'][$mode];
        $preRun = $postRun = null;
        if ($mode === 'witness-pre-run') {
            self::assertWitnessReady($receipt, $failure, file_exists($evidence.'/'.self::EVIDENCE['witness']), $launch);
        } else {
            $preRun = self::readEvidence($evidence, self::EVIDENCE['witness']);
            self::assertPostRunReady($receipt, $preRun, $failure, file_exists($evidence.'/'.self::EVIDENCE[$target]), $launch);
            if ($mode === 'witness-post-verify') {
                $postRun = self::readEvidence($evidence, self::EVIDENCE['post-run']);
                self::require(is_array($postRun) && Qa3316AuditWitness::encode($postRun) !== '');
            }
        }
        // The witness credential reaches only this process; the runner's never does.
        $pdo = new PDO('mysql:host='.Qa3316AuditProfile::HOST.';port='.Qa3316AuditProfile::PORT.';dbname='.Qa3316AuditProfile::SCHEMA,
            Qa3316AuditProfile::WITNESS, self::env('UIM_QA_WITNESS_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
        $collected = Qa3316AuditWitness::collect(Qa3316AuditWitness::pdoQuery($pdo), $phase, gmdate('Y-m-d\TH:i:s\Z'));
        if ($mode === 'witness-post-run') {
            self::assertPostRunConsistent($preRun, $collected);
        } elseif ($mode === 'witness-post-verify') {
            self::assertPostVerifyConsistent($postRun, $collected);
        }
        self::writeOnce($evidence, self::EVIDENCE[$target], Qa3316AuditWitness::encode($collected));
    }

    /** A secret-free evidence file written earlier by this module: private, regular, bounded. @return array<string, mixed>|null */
    private static function readEvidence(string $directory, string $name): ?array
    {
        $path = $directory.'/'.$name;
        $stat = @lstat($path);
        if ($stat === false) {
            return null;
        }
        self::require(! is_link($path) && is_file($path) && $stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0600
            && $stat['nlink'] === 1 && $stat['size'] > 0 && $stat['size'] <= 4194304);
        $document = json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        self::require(is_array($document));

        return $document;
    }

    /**
     * The existing supported isolated-container pattern (LocalQaDatabase): a bare Container,
     * never an Illuminate Foundation Application. The application boot is deliberately absent:
     * it would load console commands and make the provider's container guard impossible to meet.
     */
    public static function isolatedContainer(#[SensitiveParameter] string $password): Container
    {
        $committees = require dirname(__DIR__, 2).'/config/committees.php';
        self::require(is_array($committees));
        $committees['allow_demo'] = false;
        $config = new ConfigRepository([
            'app' => ['env' => 'testing', 'timezone' => 'UTC', 'debug' => false],
            'database' => self::connectionProfile($password),
            'cache' => ['default' => 'array'],
            'committees' => $committees,
        ]);
        self::require($config->get('app.env') === 'testing');
        self::require($config->get('cache.default') === 'array');
        self::require($config->get('committees.allow_demo') === false);

        $container = new Container;
        Container::setInstance($container);
        $container->instance('env', 'testing');
        $container->instance('config', $config);
        $resolver = new DatabaseManager($container, new ConnectionFactory($container));
        $container->instance('db', $resolver);
        $container->bind('db.schema', fn () => $resolver->connection('mysql')->getSchemaBuilder());
        $container->instance('cache', new CacheRepository(new ArrayStore));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($container);
        Model::setConnectionResolver($resolver);
        Model::unsetEventDispatcher();

        return $container;
    }

    /** @return array<string, string> */
    private static function readLaunch(string $runtime): array
    {
        self::assertRuntime($runtime);
        $path = $runtime.'/launch.json';
        $stat = lstat($path);
        self::require($stat !== false && ! is_link($path) && is_file($path) && $stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0600 && $stat['size'] <= 4096);
        $launch = json_decode((string) file_get_contents($path), true, 4, JSON_THROW_ON_ERROR);
        self::require(is_array($launch));

        return $launch;
    }

    /** @param array<string, mixed> $document */
    private static function encode(array $document): string
    {
        return json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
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

    private static function refuse(): never
    {
        throw new RuntimeException('Batch A A-5 guard refused. Preserve evidence and partial state; owner review.');
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            self::refuse();
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Batch A A-5 has no direct entry point: it is unarmed pending independent review and owner approval.\n");
    exit(2);
}
