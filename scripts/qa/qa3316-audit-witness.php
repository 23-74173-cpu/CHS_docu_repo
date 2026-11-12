<?php

require_once __DIR__.'/qa3316-audit-profile.php';
require_once __DIR__.'/security-audit-console.php';

/**
 * Phase 8.10 F2-04 / F-05: Batch A read-only witness evidence. PREPARATION ONLY.
 *
 * Runs as the separate SELECT/SHOW VIEW witness identity, never the runner, and collects only
 * the snapshot inputs the runner fingerprints (SHOW CREATE TABLE without AUTO_INCREMENT, row
 * counts, `migrations` rows) plus, after a run, per-row SHA-256 digests of the ledger. No row
 * data, credentials or personal data enter the evidence. Every statement passes a read-only
 * allowlist. The evidence is labelled pre-run (for `apply-and-test`, A-5) or post-run (for
 * `verify-existing`, A-7) and is never an approval: the owner approves only a value a reviewer
 * recomputed with scripts/qa/qa3316-witness-recompute.py. connect() refuses unconditionally
 * until the owner authorizes a collection window.
 */
final class Qa3316AuditWitness
{
    public const FORMAT = 'uim-qa3316-audit-witness-v1';

    public const PHASES = ['pre-run' => 'apply-and-test', 'post-run' => 'verify-existing'];

    public const NOT_APPROVED = 'NOT APPROVED: the owner approves only an independently recomputed value';

    public const LEDGER_TABLE = 'security_audit_events';

    public const LEDGER_COLUMNS = 24;

    /**
     * Read-only collection over an already-open witness session. `$query` returns rows as
     * associative arrays; every statement is checked before it is sent.
     *
     * @param  callable(string): list<array<string, mixed>>  $query
     * @return array<string, mixed>
     */
    public static function collect(callable $query, string $phase, string $collectedAt): array
    {
        // Never inside an approval-bearing runner context: the witness does not approve itself.
        foreach (['UIM_QA_APPROVED_BASELINE_SHA256', 'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET', 'UIM_QA_ALLOW_MIGRATIONS', 'UIM_QA_LOCK_FD'] as $key) {
            self::require(in_array(getenv($key), [false, ''], true));
        }
        self::require(isset(self::PHASES[$phase]));
        self::require(preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z\z/D', $collectedAt) === 1);
        $read = function (string $sql) use ($query): array {
            self::assertReadOnly($sql);
            $rows = $query($sql);
            self::require(is_array($rows) && array_is_list($rows));

            return $rows;
        };
        $identity = self::identity($read);
        $snapshot = self::snapshot($read);
        // assertEvidence() requires the ledger table exactly in the post-run phase.
        $hasLedger = isset($snapshot['schema'][self::LEDGER_TABLE]);
        $evidence = [
            'format' => self::FORMAT,
            'phase' => $phase,
            'for_mode' => self::PHASES[$phase],
            'collected_at' => $collectedAt,
            'identity' => $identity,
            'snapshot' => $snapshot,
            'ledger' => $hasLedger ? self::ledger($read, $snapshot['counts'][self::LEDGER_TABLE]) : null,
            // The runner's own algorithm, recorded for comparison only; recompute independently.
            'baseline_fingerprint' => SecurityAuditQa::baselineFingerprint($snapshot),
            'approval' => self::NOT_APPROVED,
        ];
        self::assertEvidence($evidence);

        return $evidence;
    }

    /** Canonical evidence bytes; the recompute tool reads exactly these. @param array<string, mixed> $evidence */
    public static function encode(array $evidence): string
    {
        self::assertEvidence($evidence);

        return json_encode($evidence, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
    }

    public static function ledgerDigest(array $rowDigests): string
    {
        $context = hash_init('sha256');
        hash_update($context, "uim-qa3316-ledger-v1\n");
        foreach ($rowDigests as [$id, $digest]) {
            self::require(is_int($id) && $id > 0 && is_string($digest) && preg_match('/\A[a-f0-9]{64}\z/D', $digest) === 1);
            hash_update($context, $id.':'.$digest."\n");
        }

        return hash_final($context);
    }

    public static function assertReadOnly(string $sql): void
    {
        self::require(strlen($sql) <= 4096 && preg_match('/\A(?:SELECT|SHOW) /', $sql) === 1);
        self::require(! str_contains($sql, ';') && ! str_contains($sql, '--') && ! str_contains($sql, '/*') && ! str_contains($sql, '#'));
        self::require(preg_match('/\b(?:INTO|FOR\s+UPDATE|FOR\s+SHARE|LOCK|SLEEP|BENCHMARK|GET_LOCK|LOAD_FILE|SET|PASSWORD|AUTHENTICATION_STRING)\b/i', $sql) !== 1);
    }

    /** The only live entry. Refuses until an owner-authorized window (A-1 / A-5 / A-7). */
    public static function connect(): never
    {
        throw new RuntimeException('Batch A witness collection is disabled: it needs an owner-authorized read-only window and the separate witness credential. No environment flag enables it.');
    }

    /**
     * Review-only adapter for that window. One consistent, read-only snapshot over PDO with
     * the runner's options; the witness credential is read by the operator, never here.
     *
     * @return Closure(string): list<array<string, mixed>>
     */
    public static function pdoQuery(PDO $pdo): Closure
    {
        return function (string $sql) use ($pdo): array {
            self::assertReadOnly($sql);

            return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        };
    }

    /** @param callable(string): list<array<string, mixed>> $read @return array<string, mixed> */
    private static function identity(callable $read): array
    {
        $row = $read('SELECT DATABASE() AS schema_name, CURRENT_USER() AS account, CURRENT_ROLE() AS role_name, VERSION() AS version, @@server_uuid AS server_uuid, @@GLOBAL.partial_revokes AS partial_revokes, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset')[0] ?? null;
        self::require(is_array($row));
        $expected = ['schema_name' => Qa3316AuditProfile::SCHEMA, 'account' => Qa3316AuditProfile::WITNESS.'@'.Qa3316AuditProfile::ACCOUNT_HOST,
            'role_name' => 'NONE', 'version' => Qa3316AuditProfile::MYSQL_VERSION, 'server_uuid' => Qa3316AuditProfile::SERVER_UUID, 'utc_offset' => '00:00:00'];
        foreach ($expected as $key => $value) {
            self::require(($row[$key] ?? null) === $value);
        }
        self::require(in_array($row['partial_revokes'] ?? null, [0, '0'], true));
        $schemas = array_map(fn ($r) => (string) ($r['SCHEMA_NAME'] ?? ''), $read("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys') ORDER BY SCHEMA_NAME"));
        Qa3316AuditProfile::assertVisibleSchemas($schemas);
        $grants = array_map(fn ($r) => (string) array_values($r)[0], $read('SHOW GRANTS FOR CURRENT_USER()'));
        // Exactly SELECT, SHOW VIEW on the audit schema: the witness cannot write anything.
        Qa3316AuditProfile::assertGrants($grants, Qa3316AuditProfile::WITNESS, Qa3316AuditProfile::WITNESS_PRIVILEGES);

        return ['schema' => $expected['schema_name'], 'account' => $expected['account'], 'version' => $expected['version'],
            'server_uuid' => $expected['server_uuid'], 'utc_offset' => '00:00:00', 'partial_revokes' => 0, 'grants' => $grants];
    }

    /** Same structure and order as SecurityAuditQa::snapshot(). @param callable(string): list<array<string, mixed>> $read @return array<string, mixed> */
    private static function snapshot(callable $read): array
    {
        $tables = $read('SELECT TABLE_NAME, TABLE_TYPE, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME');
        self::require(count($tables) > 1 && count($tables) <= 200);
        $schema = [];
        $counts = [];
        foreach ($tables as $table) {
            $name = $table['TABLE_NAME'] ?? null;
            self::require(is_string($name) && preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $name) === 1 && ! isset($schema[$name]));
            self::require(($table['TABLE_TYPE'] ?? null) === 'BASE TABLE' && ($table['ENGINE'] ?? null) === 'InnoDB');
            $create = $read('SHOW CREATE TABLE `'.$name.'`')[0]['Create Table'] ?? null;
            self::require(is_string($create));
            $schema[$name] = preg_replace('/\sAUTO_INCREMENT=[0-9]+\b/', '', $create);
            $counts[$name] = self::integer($read('SELECT COUNT(*) AS row_count FROM `'.$name.'`')[0]['row_count'] ?? null);
        }
        self::require(isset($schema['users'], $schema['migrations']) && $counts['migrations'] > 0);
        foreach (['TRIGGERS' => 'TRIGGER_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $view => $column) {
            self::require(self::integer($read('SELECT COUNT(*) AS object_count FROM information_schema.'.$view.' WHERE '.$column.' = DATABASE()')[0]['object_count'] ?? null) === 0);
        }
        $migrations = [];
        foreach ($read('SELECT id, migration, batch FROM migrations ORDER BY id') as $row) {
            self::require(array_keys($row) === ['id', 'migration', 'batch'] && is_string($row['migration']));
            $migrations[] = ['id' => self::integer($row['id']), 'migration' => $row['migration'], 'batch' => self::integer($row['batch'])];
        }
        self::require(count($migrations) === $counts['migrations']);

        return ['schema' => $schema, 'counts' => $counts, 'migrations' => $migrations];
    }

    /** Per-row digests only, never row values. @param callable(string): list<array<string, mixed>> $read @return array<string, mixed> */
    private static function ledger(callable $read, int $count): array
    {
        $columns = array_map(fn ($r) => $r['COLUMN_NAME'] ?? null, $read("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '".self::LEDGER_TABLE."' ORDER BY ORDINAL_POSITION"));
        self::require(count($columns) === self::LEDGER_COLUMNS && $columns[0] === 'id');
        foreach ($columns as $column) {
            self::require(is_string($column) && preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $column) === 1);
        }
        $rows = $read('SELECT id, SHA2(JSON_ARRAY(`'.implode('`, `', $columns).'`), 256) AS row_digest FROM `'.self::LEDGER_TABLE.'` ORDER BY id');
        $digests = [];
        $previous = 0;
        foreach ($rows as $row) {
            $id = self::integer($row['id'] ?? null);
            self::require($id > $previous && is_string($row['row_digest'] ?? null) && preg_match('/\A[a-f0-9]{64}\z/D', $row['row_digest']) === 1);
            $digests[] = [$id, $row['row_digest']];
            $previous = $id;
        }
        self::require(count($digests) === $count);

        return ['count' => $count, 'min_id' => $digests[0][0] ?? 0, 'max_id' => $previous, 'columns' => $columns,
            'row_digests' => $digests, 'digest' => self::ledgerDigest($digests)];
    }

    /** @param array<string, mixed> $evidence */
    private static function assertEvidence(array $evidence): void
    {
        self::require(array_keys($evidence) === ['format', 'phase', 'for_mode', 'collected_at', 'identity', 'snapshot', 'ledger', 'baseline_fingerprint', 'approval']);
        self::require($evidence['format'] === self::FORMAT && (self::PHASES[$evidence['phase']] ?? null) === $evidence['for_mode']);
        self::require($evidence['approval'] === self::NOT_APPROVED);
        self::require(($evidence['ledger'] === null) === ($evidence['phase'] === 'pre-run'));
        self::require(hash_equals(SecurityAuditQa::baselineFingerprint($evidence['snapshot']), $evidence['baseline_fingerprint']));
    }

    private static function integer(mixed $value): int
    {
        self::require(is_int($value) || (is_string($value) && preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D', $value) === 1));

        return (int) $value;
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch A witness guard refused. Preserve evidence and stop.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Batch A witness has no entry point: collection is disabled pending independent review and owner authorization.\n");
    exit(2);
}
