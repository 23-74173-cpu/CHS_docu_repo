<?php

require_once __DIR__.'/qa3316-account-check.php';

/**
 * Phase 8.10 A-1: pure evaluators for the read-only 3316 preflight. PREPARATION ONLY.
 *
 * The A-1 script (docs/phase8-10-a1-preflight-authorization.md §3) passes captured, secret-free
 * output here. Nothing in this class connects, runs a command, reads the environment or writes
 * a file, and it has no entry point. Every refusal is an A1Refusal with a stable code, which the
 * script reports as `A-1 REFUSED [<code>]: <reason>` and exit status 2 (A1-04).
 */
final class Qa3316A1Check
{
    public const SERVER_UUID = 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c';

    public const MYSQL_VERSION = '8.0.45';

    public const SYSTEM_SCHEMAS = ['information_schema', 'mysql', 'performance_schema', 'sys'];

    /** The three QA schemas recorded at provisioning (QA_UNIFIED_ENVIRONMENT.md, 11 Nov 2026). */
    public const RECORDED_SCHEMAS = ['test_uim_qa3316_browser', 'test_uim_qa3316_browser_write', 'test_uim_qa3316_phpunit'];

    /** Recorded account => the only schema it can see (its own grant). */
    public const RECORDED_ACCOUNTS = ['uim_qa_browser' => 'test_uim_qa3316_browser', 'uim_qa_browser_write' => 'test_uim_qa3316_browser_write', 'uim_qa_phpunit' => 'test_uim_qa3316_phpunit'];

    /** Docker variables that can redirect the CLI to another daemon, context or TLS identity. */
    public const DOCKER_OVERRIDES = ['DOCKER_HOST', 'DOCKER_CONTEXT', 'DOCKER_CONFIG', 'DOCKER_CERT_PATH', 'DOCKER_TLS', 'DOCKER_TLS_VERIFY'];

    public const DOCKER_ENDPOINT = 'unix:///var/run/docker.sock';

    public const DOC = 'docs/phase8-10-a1-preflight-authorization.md';

    /**
     * Runs one named check over its captured arguments. Returns a one-line confirmation;
     * throws A1Refusal otherwise. The A-1 script calls nothing else in this class.
     *
     * @param  list<string>  $arguments
     */
    public static function evaluate(string $check, array $arguments): string
    {
        return match ($check) {
            'script-binding' => self::assertScriptBinding(...self::arity($arguments, 2)),
            'docker-context' => self::assertDockerContext(...self::arity($arguments, 4)),
            'docker-daemon' => self::assertDockerDaemon(...self::arity($arguments, 2)),
            'server-identity' => self::assertServerIdentity(...self::arity($arguments, 1)),
            'accounts' => self::assertAccounts(...self::arity($arguments, 1)),
            'grants' => self::assertGrants(...self::arity($arguments, 3)),
            'settings' => self::assertSettings(...self::arity($arguments, 1)),
            'sessions' => self::assertNoSessions(...self::arity($arguments, 1)),
            'schemas' => self::assertRecordedSchemas(...self::arity($arguments, 1)),
            'account-schemas' => self::assertAccountSchemaView(...self::arity($arguments, 2)),
            default => throw new A1Refusal('A1-04-unknown-check', 'unknown A-1 check'),
        };
    }

    /** A1-03: the script being run is byte for byte the one in the A-1 document at the approved commit. */
    public static function assertScriptBinding(string $documentAtCommit, string $script): string
    {
        self::require(preg_match_all('/```bash\n(.*?)```/s', $documentAtCommit, $blocks) === 1, 'A1-03-script-source', 'the approved A-1 document does not hold exactly one script block');
        self::require($blocks[1][0] === $script, 'A1-03-script-mismatch', 'this script differs from the one in the approved A-1 document');

        return 'script sha256 '.hash('sha256', $script).' matches the approved document';
    }

    /**
     * A1-02, before the CLI talks to any daemon: no endpoint, context, config or TLS override
     * in the environment, the current context is `default`, its endpoint is the local socket,
     * and that socket is a root-owned socket. Reading contexts touches only local files.
     *
     * @param  string  $overrides  `NAME=set` lines for every DOCKER_OVERRIDES variable that is set (values never passed)
     * @param  string  $socket  `stat -L -c '%F %U'` of the socket path
     */
    public static function assertDockerContext(string $overrides, string $context, string $endpoint, string $socket): string
    {
        self::require(trim($overrides) === '', 'A1-02-docker-override', 'a Docker endpoint, context, config or TLS variable is set: '.str_replace("\n", ' ', trim($overrides)));
        self::require($context === 'default', 'A1-02-docker-context', 'the current Docker context is not "default"');
        self::require($endpoint === self::DOCKER_ENDPOINT, 'A1-02-docker-endpoint', 'the default context does not point at '.self::DOCKER_ENDPOINT);
        self::require($socket === 'socket root', 'A1-02-docker-socket', 'the Docker socket is not a root-owned socket');

        return 'docker: default context, '.self::DOCKER_ENDPOINT;
    }

    /** A1-02, first daemon contact: the daemon answering on that socket reports this host's name. */
    public static function assertDockerDaemon(string $daemonName, string $hostName): string
    {
        self::require($daemonName !== '' && $daemonName === $hostName, 'A1-02-docker-daemon', 'the answering daemon is not this host');

        return 'docker: daemon on '.$hostName;
    }

    /** @param string $row tab-separated: uuid, version, time zone, engine, UTC offset */
    public static function assertServerIdentity(string $row): string
    {
        $fields = explode("\t", trim($row, "\n"));
        self::require(count($fields) === 5, 'A1-04-identity-shape', 'unexpected server identity output');
        [$uuid, $version, $timeZone, $engine, $offset] = $fields;
        self::require($uuid === self::SERVER_UUID && $version === self::MYSQL_VERSION, 'SERVER-identity', 'server UUID or version differs');
        self::require($engine === 'InnoDB' && $offset === '00:00:00', 'SERVER-settings', 'default engine or UTC offset differs');

        return 'server '.$uuid.' '.$version.' time_zone='.$timeZone;
    }

    /** V-2. @param string $rows tab-separated: user, host, account_locked, password_expired, plugin */
    public static function assertAccounts(string $rows): string
    {
        $seen = [];
        foreach (self::lines($rows) as $line) {
            $fields = explode("\t", $line);
            self::require(count($fields) === 5, 'A1-04-accounts-shape', 'unexpected account output');
            [$user, $host, $locked, $expired] = $fields;
            self::require(isset(self::RECORDED_ACCOUNTS[$user]), 'V-2-account-unexpected', 'unexpected account '.$user);
            self::require($host === '%' && $locked === 'N' && $expired === 'N', 'V-2-account-state', 'account '.$user.' host, lock or expiry differs');
            self::require(! isset($seen[$user]), 'V-2-account-unexpected', 'account '.$user.' appears twice');
            $seen[$user] = true;
        }
        foreach (array_keys(self::RECORDED_ACCOUNTS) as $user) {
            self::require(isset($seen[$user]), 'V-2-account-missing', 'recorded account '.$user.' is missing');
        }

        return 'V-2: exactly the three recorded accounts';
    }

    /** V-3, reusing the reviewed R-3 evaluator. */
    public static function assertGrants(string $phpunit, string $browser, string $browserWrite): string
    {
        try {
            Qa3316AccountCheck::assertNoExistingExposure(['uim_qa_phpunit' => self::lines($phpunit), 'uim_qa_browser' => self::lines($browser), 'uim_qa_browser_write' => self::lines($browserWrite)]);
        } catch (RuntimeException) {
            throw new A1Refusal('V-3-grants', 'existing grants differ or reach a planned schema (R-3)');
        }

        return 'V-3: no existing grant reaches a planned schema';
    }

    /** V-4. @param string $row tab-separated: partial_revokes, skip_name_resolve, local_infile, event_scheduler */
    public static function assertSettings(string $row): string
    {
        $fields = explode("\t", trim($row, "\n"));
        self::require(count($fields) === 4, 'A1-04-settings-shape', 'unexpected settings output');
        self::require($fields[0] === '0', 'V-4-partial-revokes', 'partial_revokes is not 0');

        return 'V-4: partial_revokes=0 skip_name_resolve='.$fields[1].' local_infile='.$fields[2].' event_scheduler='.$fields[3];
    }

    /** V-5. */
    public static function assertNoSessions(string $rows): string
    {
        self::require(self::lines($rows) === [], 'V-5-session-open', 'a uim_qa% session is open');

        return 'V-5: no uim_qa% session';
    }

    /**
     * A1-01, V-6, root's view: exactly the system schemas plus the three recorded QA schemas.
     * Order does not matter; a missing, unexpected or duplicated schema refuses.
     */
    public static function assertRecordedSchemas(string $rows): string
    {
        $schemas = self::lines($rows);
        self::require(count(array_unique($schemas)) === count($schemas), 'V-6-schema-unexpected', 'a schema is listed twice');
        $expected = [...self::SYSTEM_SCHEMAS, ...self::RECORDED_SCHEMAS];
        foreach ($expected as $schema) {
            self::require(in_array($schema, $schemas, true), 'V-6-schema-missing', 'recorded schema '.$schema.' is missing');
        }
        foreach ($schemas as $schema) {
            self::require(in_array($schema, $expected, true), 'V-6-schema-unexpected', 'unexpected schema '.$schema);
        }

        return 'V-6: exactly the three recorded QA schemas';
    }

    /**
     * A1-01, the V-1 account's view: an existing account sees exactly its own schema. This is
     * the same single-schema rule scripts/qa/preflight.sh enforces for ordinary runners; it is
     * evaluated here, not relaxed there.
     */
    public static function assertAccountSchemaView(string $account, string $rows): string
    {
        self::require(isset(self::RECORDED_ACCOUNTS[$account]), 'V-1-account', 'not a recorded account');
        self::require(self::lines($rows) === [self::RECORDED_ACCOUNTS[$account]], 'V-1-schema-view', $account.' does not see exactly its own schema');

        return 'V-1: '.$account.' sees exactly '.self::RECORDED_ACCOUNTS[$account];
    }

    /** @return list<string> */
    private static function lines(string $text): array
    {
        $text = trim($text, "\n");

        return $text === '' ? [] : explode("\n", $text);
    }

    /** @param list<string> $arguments @return list<string> */
    private static function arity(array $arguments, int $count): array
    {
        self::require(array_is_list($arguments) && count($arguments) === $count, 'A1-04-arguments', 'wrong number of arguments for this check');
        foreach ($arguments as $argument) {
            self::require(is_string($argument), 'A1-04-arguments', 'arguments must be strings');
        }

        return $arguments;
    }

    private static function require(bool $condition, string $code, string $reason): void
    {
        if (! $condition) {
            throw new A1Refusal($code, $reason);
        }
    }
}

/** A refusal with a stable code; the reason never contains captured secret values. */
final class A1Refusal extends RuntimeException
{
    public function __construct(public readonly string $refusalCode, string $reason)
    {
        parent::__construct($reason);
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "A-1 checks have no entry point: pure evaluators only.\n");
    exit(2);
}
