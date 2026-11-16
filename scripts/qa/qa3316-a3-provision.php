<?php

require_once __DIR__.'/qa3316-audit-profile.php';

/**
 * Phase 8.10 A-3: stage-1 provisioning contracts for the dedicated 3316 audit target.
 * PREPARATION ONLY.
 *
 * Definitions and pure checks over operator-captured, secret-free observations. Nothing here
 * connects to MySQL or Docker, reads a credential, creates a schema or account, changes a
 * grant, starts a runner, acquires or removes a lock, or writes evidence: there is no entry
 * point. The live order and the approval boundary are in docs/phase8-10-a3-execution-readiness.md.
 *
 * The contracts compose existing reviewed designs rather than adding new mechanisms:
 * - target identity and exact grants: Qa3316AuditProfile (F2-01, F2-02, A-2);
 * - account-host expectations: Qa3316AccountCheck (the A-3 host-correction commit);
 * - exclusive instance lock: scripts/qa/qa-instance-lock.py (F2-03, unapplied patch);
 * - durable evidence: QaAuditEvidenceVault (R3-01) and the A-5/A-7 witness (F2-04/F-05).
 */
final class Qa3316A3Provision
{
    public const OPERATION = 'a3-stage1-provision';

    public const RECEIPT_FORMAT = 'uim-qa3316-a3-receipt-v1';

    /** The security window runs inside the exclusive instance lock for this exact port. */
    public const LOCK_PORT = '3316';

    public const LOCK_MODE = 'exclusive';

    /** Same recorded value as Qa3316AccountCheck::GATEWAY and Qa3316AuditProfile (V-1). */
    public const MEASURED_GATEWAY = '172.19.0.1';

    public const SECRET_MIN = 32;

    public const SECRET_MAX = 1024;

    public const HANDOFF_MAX_BYTES = 4096;

    /** A-3 evidence artifacts, in the only accepted order. */
    public const ARTIFACTS = ['preflight' => 'preflight.json', 'stage-one-sql' => 'stage-one.sql', 'post-state' => 'post-state.json'];

    /** Two separate private handoffs; no shared field and no shared secret. The runner uses
     * the reviewed PHPUnit role field names; the witness file is separate (A-4). */
    public const HANDOFFS = [
        'runner' => ['UIM_QA_PHPUNIT_USERNAME', 'UIM_QA_PHPUNIT_PASSWORD'],
        'witness' => ['UIM_QA_WITNESS_USERNAME', 'UIM_QA_WITNESS_PASSWORD'],
    ];

    /** Locations that a reboot or cleanup removes: never a home for A-3 evidence. */
    public const VOLATILE = ['/tmp/', '/var/tmp/', '/dev/shm/', '/run/', '/proc/', '/sys/'];

    /** How long one approval window may stay open. */
    public const WINDOW_SECONDS = 3600;

    /**
     * Canonical digest used to bind captured observations into the receipt. No secret is ever
     * part of the input: callers pass the same secret-free arrays they captured.
     *
     * @param  array<string, mixed>  $document
     */
    public static function digest(array $document): string
    {
        return hash('sha256', self::RECEIPT_FORMAT."\n".json_encode(self::canonical($document), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * The exact lock file name `qa-instance-lock.py` keys on port 3316, so a receipt cannot
     * name another port's lock.
     */
    public static function lockName(): string
    {
        return hash('sha256', implode("\n", ['mysql', '127.0.0.1', self::LOCK_PORT, '@instance'])).'.lock';
    }

    /**
     * An inherited exclusive lock is the only accepted ownership proof. A missing descriptor,
     * a shared holder, contention, another port's lock or a different owner directory refuses.
     * Nothing here acquires, converts, kills or removes anything.
     *
     * @param  array<string, mixed>  $lock  captured {fd, port, mode, path, device, inode, held, contended}
     */
    public static function assertExclusiveLock(array $lock): void
    {
        self::requireKeys($lock, ['fd', 'port', 'mode', 'path', 'device', 'inode', 'held', 'contended']);
        self::require(is_int($lock['fd']) && $lock['fd'] >= 3);
        self::require($lock['port'] === self::LOCK_PORT && $lock['mode'] === self::LOCK_MODE);
        self::require($lock['held'] === true && $lock['contended'] === false);
        self::require(is_int($lock['device']) && $lock['device'] >= 0);
        self::require(is_int($lock['inode']) && $lock['inode'] > 0);
        self::require(is_string($lock['path'])
            && preg_match('/\A\/tmp\/uim-qa-phpunit-locks-([0-9]+)\/([a-f0-9]{64})\.lock\z/D', $lock['path'], $match) === 1
            && $match[1] === (string) posix_getuid()
            && self::lockName() === $match[2].'.lock');
    }

    /**
     * A-3 must start from an empty target: exact identity, no collision with the planned
     * schema or account names, no competing QA session, and a host decision the source has
     * already adopted. A pending Q-1 decision refuses.
     *
     * @param  array<string, mixed>  $observed  captured V-1/V-2/V-4/V-5/V-6 values
     */
    public static function assertFreshPreflight(array $observed): void
    {
        self::requireKeys($observed, ['host', 'port', 'container', 'server_uuid', 'version', 'partial_revokes',
            'skip_name_resolve', 'account_host', 'decision', 'measured_source', 'schemas', 'accounts', 'sessions']);
        self::require($observed['host'] === Qa3316AuditProfile::HOST && $observed['port'] === Qa3316AuditProfile::PORT);
        self::require($observed['container'] === Qa3316AuditProfile::CONTAINER);
        self::require($observed['server_uuid'] === Qa3316AuditProfile::SERVER_UUID);
        self::require($observed['version'] === Qa3316AuditProfile::MYSQL_VERSION);
        self::require(in_array($observed['partial_revokes'], [0, '0'], true));
        self::assertAccountHost($observed['account_host'], $observed['decision'], $observed['skip_name_resolve'], $observed['measured_source']);

        // Schema collision: the exact name or a name our own retry pattern could produce.
        $schemas = $observed['schemas'];
        self::require(is_array($schemas) && array_is_list($schemas));
        foreach ($schemas as $schema) {
            self::require(is_string($schema) && $schema !== '');
            self::require(strcasecmp($schema, Qa3316AuditProfile::SCHEMA) !== 0);
            self::require(! str_starts_with(strtolower($schema), strtolower(Qa3316AuditProfile::SCHEMA).'_'));
        }

        // Account collision: either planned identity at any host, including case variants and
        // any name that shares the runner prefix (the witness is RUNNER.'_ro').
        $accounts = $observed['accounts'];
        self::require(is_array($accounts) && array_is_list($accounts));
        foreach ($accounts as $account) {
            self::require(is_array($account) && is_string($account['user'] ?? null) && is_string($account['host'] ?? null));
            $user = strtolower($account['user']);
            self::require($user !== strtolower(Qa3316AuditProfile::RUNNER)
                && $user !== strtolower(Qa3316AuditProfile::WITNESS));
            self::require(! str_starts_with($user, strtolower(Qa3316AuditProfile::RUNNER).'_'));
        }

        // No competing QA session may be open in the window (V-5); the operator waits instead
        // of terminating a session.
        $sessions = $observed['sessions'];
        self::require(is_array($sessions) && array_is_list($sessions));
        foreach ($sessions as $session) {
            self::require(is_array($session) && is_string($session['user'] ?? null) && is_string($session['host'] ?? null));
            self::require(! str_starts_with(strtolower($session['user']), 'uim_qa'));
        }
    }

    /**
     * The observed host must be the one the reviewed source would create, and a pinned host
     * needs the measured gateway with `skip_name_resolve` ON. Q-1 stays an owner decision.
     */
    public static function assertAccountHost(string $accountHost, string $decision, string|int $skipNameResolve, ?string $measuredSource): void
    {
        self::require($decision === 'percent' || $decision === 'pinned');
        if ($decision === 'percent') {
            self::require($accountHost === '%');
        } else {
            self::require($accountHost === self::MEASURED_GATEWAY && $measuredSource === self::MEASURED_GATEWAY);
            self::require(in_array($skipNameResolve, [1, '1', 'ON'], true));
        }
        // The executed host is exactly the one the reviewed profile pins; a decision the source
        // has not adopted refuses rather than silently creating the wrong account.
        self::require($accountHost === Qa3316AuditProfile::ACCOUNT_HOST);
    }

    /**
     * The review text is five statements in one order, with placeholders instead of secrets,
     * one escaped schema scope and exactly the profile's privilege lists. No DROP, REVOKE,
     * KILL or FLUSH statement exists in the A-3 step, and no quoted password is accepted.
     */
    public static function assertStageOneSql(string $sql): void
    {
        // DROP, ALTER and DELETE are privilege names here, so only statement-forming tokens
        // that A-3 must never contain are refused; exact line equality below is the real guard.
        self::require(preg_match('/\b(?:REVOKE|KILL|FLUSH|GRANT OPTION|WITH GRANT)\b/i', $sql) !== 1);
        self::require(preg_match('/IDENTIFIED BY\s*[\'"]/i', $sql) !== 1);
        $statements = explode("\n", trim($sql));
        self::require(count($statements) === 5);
        $schema = Qa3316AuditProfile::SCHEMA;
        $escaped = '`'.str_replace('_', '\\_', $schema).'`';
        $host = Qa3316AuditProfile::ACCOUNT_HOST;
        self::require($statements[0] === 'CREATE DATABASE `'.$schema.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
        foreach ([[Qa3316AuditProfile::RUNNER, 'RUNNER_SECRET_FROM_PRIVATE_HANDOFF'], [Qa3316AuditProfile::WITNESS, 'WITNESS_SECRET_FROM_PRIVATE_FILE']] as $index => [$user, $placeholder]) {
            $pattern = '/\ACREATE USER \''.preg_quote($user, '/').'\'@\''.preg_quote($host, '/').'\' IDENTIFIED BY <([A-Z_]+)> PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;\z/';
            self::require(preg_match($pattern, $statements[$index + 1], $match) === 1 && ($match[1] ?? null) === $placeholder);
        }
        $expected = [
            'GRANT '.implode(', ', Qa3316AuditProfile::STAGE_ONE_PRIVILEGES).' ON '.$escaped.'.* TO \''.Qa3316AuditProfile::RUNNER.'\'@\''.$host.'\';',
            'GRANT '.implode(', ', Qa3316AuditProfile::WITNESS_PRIVILEGES).' ON '.$escaped.'.* TO \''.Qa3316AuditProfile::WITNESS.'\'@\''.$host.'\';',
        ];
        self::require(array_slice($statements, 3) === $expected);
    }

    /**
     * Two private handoffs, 0600 in separate 0700 directories outside the checkout, with the
     * exact per-role fields and two different untrimmed secrets. Only digests and file
     * metadata are evaluated; the secrets are never returned, printed or hashed into evidence.
     *
     * @param  array<string, mixed>  $runner
     * @param  array<string, mixed>  $witness
     */
    public static function assertHandoffs(array $runner, array $witness): void
    {
        [$runnerUser, $runnerSecret] = self::assertHandoff($runner, 'runner');
        [$witnessUser, $witnessSecret] = self::assertHandoff($witness, 'witness');
        self::require($runnerUser === Qa3316AuditProfile::RUNNER && $witnessUser === Qa3316AuditProfile::WITNESS);
        self::require($runner['directory'] !== $witness['directory'] && $runner['path'] !== $witness['path']);
        self::require($runner['digest'] !== $witness['digest']);
        self::require(! hash_equals($runnerSecret, $witnessSecret));
        self::require($runnerSecret !== $runnerUser && $runnerSecret !== $witnessUser
            && $witnessSecret !== $runnerUser && $witnessSecret !== $witnessUser);
    }

    /**
     * Post-state of a completed A-3: the schema exists and is empty, both accounts exist at the
     * decided host with exact grants, no session of either account lingers, and the witness
     * holds no write privilege. A lingering session stops the step; it is never killed.
     *
     * @param  array<string, mixed>  $observed
     */
    public static function assertPostState(array $observed): void
    {
        self::requireKeys($observed, ['schema', 'account_host', 'objects', 'accounts', 'grants', 'sessions']);
        self::require($observed['schema'] === Qa3316AuditProfile::SCHEMA);
        self::require($observed['account_host'] === Qa3316AuditProfile::ACCOUNT_HOST);
        $objects = $observed['objects'];
        self::requireKeys($objects, ['tables', 'routines', 'triggers', 'events']);
        foreach ($objects as $count) {
            self::require(in_array($count, [0, '0'], true));
        }

        $accounts = $observed['accounts'];
        self::require(is_array($accounts) && array_keys($accounts) === [Qa3316AuditProfile::RUNNER, Qa3316AuditProfile::WITNESS]);
        foreach ($accounts as $account) {
            self::requireKeys($account, ['host', 'locked', 'expired', 'plugin']);
            self::require($account['host'] === $observed['account_host']);
            self::require(in_array($account['locked'], [0, '0'], true) && in_array($account['expired'], [0, '0'], true));
            self::require($account['plugin'] === 'caching_sha2_password');
        }

        $grants = $observed['grants'];
        self::require(is_array($grants) && array_keys($grants) === [Qa3316AuditProfile::RUNNER, Qa3316AuditProfile::WITNESS]);
        foreach ($grants as $account => $list) {
            self::require(is_array($list) && array_is_list($list));
            Qa3316AuditProfile::assertGrants($list, $account, $account === Qa3316AuditProfile::RUNNER
                ? Qa3316AuditProfile::STAGE_ONE_PRIVILEGES
                : Qa3316AuditProfile::WITNESS_PRIVILEGES);
        }

        self::require(is_array($observed['sessions']) && array_is_list($observed['sessions']));
        foreach ($observed['sessions'] as $session) {
            self::require(is_array($session) && is_string($session['user'] ?? null));
            self::require(! in_array($session['user'], [Qa3316AuditProfile::RUNNER, Qa3316AuditProfile::WITNESS], true));
        }
    }

    /**
     * A durable evidence directory is private, owned by this uid, outside the checkout and
     * outside every volatile mount. Removal is never part of A-3.
     *
     * @param  array<string, mixed>  $evidence  captured {directory, mode, uid, symlink}
     */
    public static function assertEvidenceDirectory(array $evidence): void
    {
        self::requireKeys($evidence, ['directory', 'mode', 'uid', 'symlink']);
        $directory = $evidence['directory'];
        self::require(is_string($directory)
            && preg_match('~\A/(?:[A-Za-z0-9._-]+/)*[A-Za-z0-9._-]+\z~D', $directory) === 1
            && ! str_contains($directory, '/./')
            && ! str_contains($directory, '/../'));
        $root = dirname(__DIR__, 2);
        self::require($directory !== $root && ! str_starts_with($directory.'/', $root.'/'));
        foreach (self::VOLATILE as $prefix) {
            self::require(! str_starts_with($directory.'/', $prefix));
        }
        self::require($evidence['mode'] === 0o700 && $evidence['uid'] === posix_getuid() && $evidence['symlink'] === false);
    }

    /**
     * A complete receipt binds the approval window, the exact target and lock, and the three
     * artifact digests recomputed from the captured observations. Evidence is never cleaned up
     * and never reordered; retention is stated in hours and is an owner decision.
     *
     * @param  array<string, mixed>  $receipt
     * @param  array<string, mixed>  $preflight
     * @param  array<string, mixed>  $postState
     */
    public static function assertReceipt(array $receipt, array $preflight, array $postState, string $sql): void
    {
        self::requireKeys($receipt, ['format', 'operation', 'approval_id', 'created_at', 'expires_at', 'target',
            'lock', 'evidence', 'artifacts', 'outcome', 'cleanup', 'retained', 'retention_hours']);
        self::require($receipt['format'] === self::RECEIPT_FORMAT && $receipt['operation'] === self::OPERATION);
        self::require(is_string($receipt['approval_id']) && preg_match('/\A[A-Za-z0-9_-]{8,80}\z/D', $receipt['approval_id']) === 1);
        self::require(is_int($receipt['created_at']) && is_int($receipt['expires_at'])
            && $receipt['expires_at'] > $receipt['created_at']
            && $receipt['expires_at'] - $receipt['created_at'] <= self::WINDOW_SECONDS);
        self::require($receipt['target'] === [
            'host' => Qa3316AuditProfile::HOST, 'port' => Qa3316AuditProfile::PORT,
            'schema' => Qa3316AuditProfile::SCHEMA, 'runner' => Qa3316AuditProfile::RUNNER,
            'witness' => Qa3316AuditProfile::WITNESS, 'account_host' => Qa3316AuditProfile::ACCOUNT_HOST,
        ]);
        self::assertExclusiveLock($receipt['lock']);
        self::assertEvidenceDirectory($receipt['evidence']);
        self::require($receipt['outcome'] === 'complete' && $receipt['cleanup'] === false);
        self::require(is_int($receipt['retention_hours']) && $receipt['retention_hours'] >= 1);
        self::require(is_array($receipt['retained']) && $receipt['retained'] === array_keys(self::ARTIFACTS));

        $artifacts = $receipt['artifacts'];
        self::require(is_array($artifacts) && array_keys($artifacts) === array_keys(self::ARTIFACTS));
        self::require($artifacts['preflight'] === self::digest($preflight));
        self::require($artifacts['post-state'] === self::digest($postState));
        self::require($artifacts['stage-one-sql'] === hash('sha256', $sql));
        foreach ($artifacts as $digest) {
            self::require(is_string($digest) && preg_match('/\A[a-f0-9]{64}\z/D', $digest) === 1);
        }
    }

    /**
     * A refused or failed A-3 attempt keeps whatever it recorded, states its failure and
     * returns to owner review. It never claims completeness, never cleans up and never
     * suggests a replay.
     *
     * @param  array<string, mixed>  $state
     */
    public static function assertFailurePreserved(array $state): void
    {
        self::requireKeys($state, ['outcome', 'cleanup', 'retained', 'reason', 'next_step']);
        self::require($state['outcome'] === 'failed' && $state['cleanup'] === false);
        self::require(is_array($state['retained']) && array_is_list($state['retained']) && $state['retained'] !== []);
        foreach ($state['retained'] as $name) {
            self::require(is_string($name) && array_key_exists($name, self::ARTIFACTS));
        }
        self::require(is_string($state['reason']) && preg_match('/\A[a-z0-9-]{3,64}\z/D', $state['reason']) === 1);
        self::require($state['next_step'] === 'owner-review');
        self::require(preg_match('/\b(?:retry|replay|resume|recover)\b/i', $state['reason']) !== 1);
    }

    /**
     * Review text for A-8 disposal. The placeholders are the exact account host; this is never
     * called from a runner and no environment flag authorizes it.
     */
    public static function disposalSql(): string
    {
        return implode("\n", [
            '-- A-8 disposal: separate owner approval, never automatic and never after an uncertain outcome',
            'DROP USER \''.Qa3316AuditProfile::RUNNER.'\'@\''.Qa3316AuditProfile::ACCOUNT_HOST.'\', \''.Qa3316AuditProfile::WITNESS.'\'@\''.Qa3316AuditProfile::ACCOUNT_HOST.'\';',
            'DROP DATABASE `'.Qa3316AuditProfile::SCHEMA.'`;',
        ]);
    }

    /** Disposal is an owner decision with its own approval; preparation never authorizes it. */
    public static function assertDisposalAuthorized(array $request): never
    {
        throw new RuntimeException('A-8 disposal requires its own owner approval; this preparation never authorizes it.');
    }

    /**
     * @param  array<string, mixed>  $handoff
     * @return array{0: string, 1: string} username and secret, for comparisons only
     */
    private static function assertHandoff(array $handoff, string $role): array
    {
        self::require(isset(self::HANDOFFS[$role]));
        self::requireKeys($handoff, ['path', 'directory', 'mode', 'uid', 'symlink', 'size', 'digest', 'fields']);
        self::require(is_string($handoff['directory'])
            && preg_match('~\A/(?:[A-Za-z0-9._-]+/)*[A-Za-z0-9._-]+\z~D', $handoff['directory']) === 1
            && ! str_contains($handoff['directory'], '/./')
            && ! str_contains($handoff['directory'], '/../'));
        $root = dirname(__DIR__, 2);
        self::require($handoff['directory'] !== $root && ! str_starts_with($handoff['directory'].'/', $root.'/'));
        foreach (self::VOLATILE as $prefix) {
            self::require(! str_starts_with($handoff['directory'].'/', $prefix));
        }
        self::require(is_string($handoff['path'])
            && preg_match('~\A[A-Za-z0-9._-]+\z~D', basename($handoff['path'])) === 1
            && $handoff['path'] === $handoff['directory'].'/'.basename($handoff['path']));
        self::require($handoff['mode'] === 0o600 && $handoff['uid'] === posix_getuid() && $handoff['symlink'] === false);
        self::require(is_int($handoff['size']) && $handoff['size'] > 0 && $handoff['size'] <= self::HANDOFF_MAX_BYTES);
        self::require(is_string($handoff['digest']) && preg_match('/\A[a-f0-9]{64}\z/D', $handoff['digest']) === 1);

        $fields = $handoff['fields'];
        self::require(is_array($fields) && array_keys($fields) === self::HANDOFFS[$role]);
        $user = $fields[self::HANDOFFS[$role][0]];
        $secret = $fields[self::HANDOFFS[$role][1]];
        self::require(is_string($user) && is_string($secret));
        self::require($secret !== '' && strlen($secret) >= self::SECRET_MIN && strlen($secret) <= self::SECRET_MAX);
        self::require(trim($secret) === $secret && preg_match('/[\x00-\x1f\x7f]/', $secret) !== 1);

        return [$user, $secret];
    }

    /** @param  array<string, mixed>  $value  @return array<string, mixed>|list<mixed> */
    private static function canonical(array $value): array
    {
        $canonical = [];
        foreach ($value as $key => $item) {
            $canonical[$key] = is_array($item) ? self::canonical($item) : $item;
        }
        if (! array_is_list($canonical)) {
            ksort($canonical, SORT_STRING);
        }

        return $canonical;
    }

    /** @param  array<string, mixed>  $value  @param  list<string>  $keys */
    private static function requireKeys(array $value, array $keys): void
    {
        self::require(array_keys($value) === $keys);
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('A-3 provisioning guard refused. Preserve the captured state and return the decision to the owner.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "3316 A-3 provisioning has no entry point: preparation-only contracts.\n");
    exit(2);
}
