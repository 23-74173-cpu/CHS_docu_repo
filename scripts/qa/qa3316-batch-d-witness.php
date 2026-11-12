<?php

require_once __DIR__.'/qa3316-batch-d.php';
require_once __DIR__.'/qa3316-batch-d-baseline.php';
require_once __DIR__.'/qa3316-batch-d-lifecycle.php';

/**
 * Phase 8.10: Batch D post-run witness evidence and revocation observation. PREPARATION ONLY,
 * DISABLED.
 *
 * Two read-only collections over a separate session of the witness account
 * (Qa3316BatchD::WITNESS), never the runner's:
 *
 *  1. collect(): after the runner has exited, bound to the exact result, witness handoff and
 *     D-3 baseline receipt. It records the witness identity and grants, open runner sessions,
 *     the case schema's tables and migrations, and per-row SHA-256 digests of the audit
 *     ledger, read twice so a change during collection is caught. Only a `complete` document
 *     can support `ran` -> `witnessed`.
 *  2. observe(): after the owner/admin has revoked the runner grant, an independent check
 *     that no runner session is open and no schema, table, column, routine, role or dynamic
 *     privilege row remains for the runner. The owner's D-4 receipt is never accepted alone.
 *
 * Every collection returns a document, whatever happens: `incomplete` (a step failed; the
 * failed step is named) or `mismatch` (findings such as an open runner session, changed
 * tables or a ledger that moved) are preserved as evidence and can never verify. Nothing here
 * kills a session, retries a case, writes a file or changes a grant. connect() refuses
 * unconditionally until independent review and a separate owner approval.
 */
final class Qa3316BatchDWitness
{
    public const EVIDENCE_FORMAT = 'uim-qa3316-batchd-witness-evidence-v1';

    public const OBSERVATION_FORMAT = 'uim-qa3316-batchd-revocation-observation-v1';

    public const EVIDENCE_KEYS = ['format', 'status', 'failed_step', 'findings', 'schema', 'run_uuid', 'source_sha256', 'ledger_head', 'result_sha256', 'handoff_sha256', 'collected_at', 'identity', 'runner_sessions', 'tables', 'migrations', 'ledger', 'ledger_recheck'];

    public const OBSERVATION_KEYS = ['format', 'status', 'failed_step', 'findings', 'schema', 'run_uuid', 'result_sha256', 'handoff_sha256', 'evidence_sha256', 'observed_at', 'identity', 'runner_sessions', 'runner_privilege_rows'];

    public const LEDGER_TABLE = 'security_audit_events';

    /** Same migration as Batch A (Qa3316AuditWitness::LEDGER_COLUMNS). */
    public const LEDGER_COLUMNS = 24;

    /** Privilege tables that could still hold a runner grant after D-4, and their user column. */
    public const PRIVILEGE_TABLES = ['db' => 'User', 'tables_priv' => 'User', 'columns_priv' => 'User', 'procs_priv' => 'User', 'global_grants' => 'USER', 'role_edges' => 'TO_USER', 'default_roles' => 'USER'];

    /**
     * Post-run witness collection over an already-open witness session.
     *
     * @param  callable(string): list<array<string, mixed>>  $query
     * @param  array<string, mixed>  $result  the runner's result.json
     * @param  array<string, mixed>  $handoff  the runner's witness-handoff.json
     * @param  array<string, mixed>  $baseline  the owner's D-3 baseline receipt
     * @return array<string, mixed>
     */
    public static function collect(callable $query, array $result, string $resultSha256, array $handoff, array $baseline, string $collectedAt): array
    {
        self::assertNotRunnerContext();
        $now = self::utc($collectedAt);
        // Inputs are checked before anything is read; a bad binding is not evidence.
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha256, $now);
        self::require($result['exit_status'] === 0);
        self::assertBaselineBinding($baseline, $result);
        $schema = $result['schema'];
        $evidence = ['format' => self::EVIDENCE_FORMAT, 'status' => 'incomplete', 'failed_step' => null, 'findings' => [],
            'schema' => $schema, 'run_uuid' => $result['run_uuid'], 'source_sha256' => $result['source_sha256'],
            'ledger_head' => $result['head_after'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff)), 'collected_at' => $collectedAt,
            'identity' => null, 'runner_sessions' => null, 'tables' => null, 'migrations' => null, 'ledger' => null, 'ledger_recheck' => null];
        $read = self::reader($query);
        $steps = [
            'identity' => fn () => self::identity($read, $schema),
            'runner_sessions' => fn () => self::runnerSessions($read),
            'tables' => fn () => self::tables($read),
            'migrations' => fn () => self::integer($read('SELECT COUNT(*) AS row_count FROM `migrations`')[0]['row_count'] ?? null),
            'ledger' => fn () => self::ledger($read),
            'ledger_recheck' => fn () => self::ledger($read),
        ];
        foreach ($steps as $step => $collect) {
            try {
                $evidence[$step] = $collect();
            } catch (Throwable) {
                $evidence['failed_step'] = $step;

                return $evidence;
            }
        }
        $evidence['findings'] = self::evidenceFindings($evidence, $baseline);
        $evidence['status'] = $evidence['findings'] === [] ? 'complete' : 'mismatch';

        return $evidence;
    }

    /**
     * The owner's check before `ran` -> `witnessed`: a complete document bound to exactly
     * this result, handoff and baseline, and every finding recomputed from its own data.
     *
     * @param  array<string, mixed>  $evidence
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $handoff
     * @param  array<string, mixed>  $baseline
     */
    public static function assertEvidence(array $evidence, array $result, string $resultSha256, array $handoff, array $baseline, int $now): void
    {
        self::require(array_keys($evidence) === self::EVIDENCE_KEYS && $evidence['format'] === self::EVIDENCE_FORMAT);
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha256, $now);
        self::require($result['exit_status'] === 0);
        self::assertBaselineBinding($baseline, $result);
        foreach (['schema' => $result['schema'], 'run_uuid' => $result['run_uuid'], 'source_sha256' => $result['source_sha256'],
            'ledger_head' => $result['head_after'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff))] as $key => $expected) {
            self::require(is_string($evidence[$key]) && hash_equals($expected, $evidence[$key]));
        }
        self::require($evidence['status'] === 'complete' && $evidence['failed_step'] === null && $evidence['findings'] === []);
        $collected = self::utc($evidence['collected_at']);
        self::require($collected >= self::utc($handoff['created_at']) && $collected <= $now + 60);
        self::assertIdentity($evidence['identity'], $result['schema']);
        foreach (['ledger', 'ledger_recheck'] as $key) {
            self::assertLedger($evidence[$key]);
        }
        self::require(is_int($evidence['runner_sessions']) && is_int($evidence['migrations']) && is_array($evidence['tables']) && array_is_list($evidence['tables']));
        // The claimed status must follow from the data, not from the label.
        self::require(self::evidenceFindings($evidence, $baseline) === []);
    }

    /** `ran` -> `witnessed` is permitted only by verified evidence. */
    public static function witnessedState(array $evidence, array $result, string $resultSha256, array $handoff, array $baseline, int $now): string
    {
        self::assertEvidence($evidence, $result, $resultSha256, $handoff, $baseline, $now);

        return 'witnessed';
    }

    /**
     * Independent post-revoke observation over a witness session. For a clean run it binds to
     * the verified evidence; for a failed run there is no evidence and $evidenceSha256 is null.
     *
     * @param  callable(string): list<array<string, mixed>>  $query
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $handoff
     * @return array<string, mixed>
     */
    public static function observe(callable $query, array $result, string $resultSha256, array $handoff, ?string $evidenceSha256, string $observedAt): array
    {
        self::assertNotRunnerContext();
        $now = self::utc($observedAt);
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha256, $now);
        self::require($evidenceSha256 === null || preg_match('/\A[a-f0-9]{64}\z/D', $evidenceSha256) === 1);
        $observation = ['format' => self::OBSERVATION_FORMAT, 'status' => 'incomplete', 'failed_step' => null, 'findings' => [],
            'schema' => $result['schema'], 'run_uuid' => $result['run_uuid'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff)), 'evidence_sha256' => $evidenceSha256,
            'observed_at' => $observedAt, 'identity' => null, 'runner_sessions' => null, 'runner_privilege_rows' => null];
        $read = self::reader($query);
        $steps = [
            'identity' => fn () => self::identity($read, $result['schema']),
            'runner_sessions' => fn () => self::runnerSessions($read),
            'runner_privilege_rows' => fn () => self::privilegeRows($read),
        ];
        foreach ($steps as $step => $collect) {
            try {
                $observation[$step] = $collect();
            } catch (Throwable) {
                $observation['failed_step'] = $step;

                return $observation;
            }
        }
        $observation['findings'] = self::observationFindings($observation);
        $observation['status'] = $observation['findings'] === [] ? 'complete' : 'mismatch';

        return $observation;
    }

    /**
     * The revocation is accepted only when an independent observation, taken after the
     * owner's D-4 receipt, saw no runner session and no remaining runner privilege row.
     *
     * @param  array<string, mixed>  $observation
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $handoff
     * @param  array<string, mixed>|null  $evidence  verified evidence for a clean run, null for a failed one
     * @param  array<string, mixed>  $receipt  the owner's D-4 revocation receipt
     */
    public static function assertObservation(array $observation, array $result, string $resultSha256, array $handoff, ?array $evidence, array $receipt, int $now): void
    {
        self::require(array_keys($observation) === self::OBSERVATION_KEYS && $observation['format'] === self::OBSERVATION_FORMAT);
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha256, $now);
        self::require(($evidence === null) === ($result['exit_status'] !== 0));
        $evidenceSha = $evidence === null ? null : hash('sha256', self::encode($evidence));
        foreach (['schema' => $result['schema'], 'run_uuid' => $result['run_uuid'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff))] as $key => $expected) {
            self::require(is_string($observation[$key]) && hash_equals($expected, $observation[$key]));
        }
        self::require($observation['evidence_sha256'] === $evidenceSha);
        self::require($observation['status'] === 'complete' && $observation['failed_step'] === null && $observation['findings'] === []);
        self::assertIdentity($observation['identity'], $result['schema']);
        self::require(self::observationFindings($observation) === []);
        $observed = self::utc($observation['observed_at']);
        // After the revoke, after the witness evidence, never in the future.
        self::require(is_string($receipt['revoked_at'] ?? null) && $observed >= self::utc($receipt['revoked_at']) && $observed <= $now + 60);
        if ($evidence !== null) {
            self::require($observed >= self::utc($evidence['collected_at']));
        }
    }

    /** @param array<string, mixed> $document */
    public static function encode(array $document): string
    {
        return json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    public static function ledgerDigest(array $rowDigests): string
    {
        $context = hash_init('sha256');
        hash_update($context, "uim-qa3316-batchd-ledger-v1\n");
        foreach ($rowDigests as [$id, $digest]) {
            self::require(is_int($id) && $id > 0 && is_string($digest) && preg_match('/\A[a-f0-9]{64}\z/D', $digest) === 1);
            hash_update($context, $id.':'.$digest."\n");
        }

        return hash_final($context);
    }

    public static function assertReadOnly(string $sql): void
    {
        self::require(strlen($sql) <= 4096 && preg_match('/\A(?:SELECT|SHOW GRANTS FOR CURRENT_USER\(\)\z) ?/', $sql) === 1);
        self::require(! str_contains($sql, ';') && ! str_contains($sql, '--') && ! str_contains($sql, '/*') && ! str_contains($sql, '#'));
        self::require(preg_match('/\b(?:INTO|FOR\s+UPDATE|FOR\s+SHARE|LOCK|SLEEP|BENCHMARK|GET_LOCK|LOAD_FILE|SET|KILL|PASSWORD|AUTHENTICATION_STRING)\b/i', $sql) !== 1);
    }

    /**
     * Review text for the bootstrap admin: the witness account's per-case read grant (already
     * in Qa3316BatchD::grantSql()) plus the read-only observation grants this workflow needs.
     * Never executed here. Granting it is an owner decision (Q-14).
     */
    public static function observerGrantSql(): string
    {
        $account = "'".Qa3316BatchD::WITNESS."'@'".Qa3316BatchD::ACCOUNT_HOST."'";
        $lines = ['GRANT PROCESS ON *.* TO '.$account.';'];
        foreach (array_keys(self::PRIVILEGE_TABLES) as $table) {
            $lines[] = 'GRANT SELECT ON `mysql`.`'.$table.'` TO '.$account.';';
        }

        return implode("\n", $lines);
    }

    /** The only live entry. Refuses until review and a separate owner-authorized window. */
    public static function connect(): never
    {
        throw new RuntimeException('Batch D witness collection is disabled: it needs independent review, the witness credential and a separate owner-authorized window. No environment flag enables it.');
    }

    /** @return list<string> */
    public static function expectedGrants(string $schema): array
    {
        $account = '`'.Qa3316BatchD::WITNESS.'`@`'.Qa3316BatchD::ACCOUNT_HOST.'`';
        $grants = ['GRANT PROCESS ON *.* TO '.$account,
            'GRANT '.implode(', ', Qa3316BatchD::WITNESS_PRIVILEGES).' ON `'.str_replace('_', '\\_', $schema).'`.* TO '.$account];
        foreach (array_keys(self::PRIVILEGE_TABLES) as $table) {
            $grants[] = 'GRANT SELECT ON `mysql`.`'.$table.'` TO '.$account;
        }
        sort($grants, SORT_STRING);

        return $grants;
    }

    private static function assertNotRunnerContext(): void
    {
        // The witness is never the runner and never runs inside its window or locks.
        foreach (['UIM_QA_LOCK_FD', 'UIM_QA_INSTANCE_LOCK_FD', 'UIM_QA_BATCHD_APPROVAL_ID', 'UIM_QA_BATCHD_APP_KEY'] as $key) {
            self::require(in_array(getenv($key), [false, ''], true));
        }
        self::require(getenv('DB_USERNAME') !== Qa3316BatchD::RUNNER);
    }

    /** @param array<string, mixed> $baseline @param array<string, mixed> $result */
    private static function assertBaselineBinding(array $baseline, array $result): void
    {
        self::require(array_keys($baseline) === Qa3316BatchDBaseline::RECEIPT_KEYS);
        self::require($baseline['schema'] === $result['schema'] && $baseline['attempt'] === $result['attempt']);
        self::require(is_string($baseline['source_sha256']) && hash_equals($baseline['source_sha256'], $result['source_sha256']));
        self::require($baseline['audit_rows'] === 0 && is_int($baseline['migrations']) && is_array($baseline['tables']) && array_is_list($baseline['tables']));
    }

    /** @return Closure(string): list<array<string, mixed>> */
    private static function reader(callable $query): Closure
    {
        return function (string $sql) use ($query): array {
            self::assertReadOnly($sql);
            $rows = $query($sql);
            self::require(is_array($rows) && array_is_list($rows));

            return $rows;
        };
    }

    /** @return array<string, mixed> */
    private static function identity(Closure $read, string $schema): array
    {
        $row = $read('SELECT DATABASE() AS schema_name, CURRENT_USER() AS account, CURRENT_ROLE() AS role_name, VERSION() AS version, @@server_uuid AS server_uuid')[0] ?? null;
        self::require(is_array($row));
        $grants = array_map(fn ($r) => (string) array_values($r)[0], $read('SHOW GRANTS FOR CURRENT_USER()'));
        sort($grants, SORT_STRING);
        $identity = ['schema' => $row['schema_name'] ?? null, 'account' => $row['account'] ?? null, 'role' => $row['role_name'] ?? null,
            'version' => $row['version'] ?? null, 'server_uuid' => $row['server_uuid'] ?? null, 'grants' => $grants];
        self::assertIdentity($identity, $schema);

        return $identity;
    }

    private static function assertIdentity(mixed $identity, string $schema): void
    {
        self::require(is_array($identity) && array_keys($identity) === ['schema', 'account', 'role', 'version', 'server_uuid', 'grants']);
        self::require($identity['schema'] === $schema && $identity['account'] === Qa3316BatchD::WITNESS.'@'.Qa3316BatchD::ACCOUNT_HOST);
        self::require($identity['role'] === 'NONE' && $identity['version'] === Qa3316BatchD::MYSQL_VERSION && $identity['server_uuid'] === Qa3316BatchD::SERVER_UUID);
        // Exactly the read grants: PROCESS makes other sessions visible, so a zero count is real.
        self::require($identity['grants'] === self::expectedGrants($schema));
    }

    private static function runnerSessions(Closure $read): int
    {
        return self::integer($read("SELECT COUNT(*) AS session_count FROM information_schema.PROCESSLIST WHERE USER = '".Qa3316BatchD::RUNNER."'")[0]['session_count'] ?? null);
    }

    /** @return list<string> */
    private static function tables(Closure $read): array
    {
        $tables = [];
        foreach ($read('SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME') as $row) {
            $name = $row['TABLE_NAME'] ?? null;
            self::require(is_string($name) && preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $name) === 1 && ($row['TABLE_TYPE'] ?? null) === 'BASE TABLE');
            $tables[] = $name;
        }
        self::require(count($tables) <= 200 && count(array_unique($tables)) === count($tables));
        sort($tables, SORT_STRING);

        return $tables;
    }

    /** Per-row digests only, never row values. @return array<string, mixed> */
    private static function ledger(Closure $read): array
    {
        $columns = array_map(fn ($r) => $r['COLUMN_NAME'] ?? null, $read("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '".self::LEDGER_TABLE."' ORDER BY ORDINAL_POSITION"));
        self::require(count($columns) === self::LEDGER_COLUMNS && $columns[0] === 'id');
        foreach ($columns as $column) {
            self::require(is_string($column) && preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $column) === 1);
        }
        $digests = [];
        foreach ($read('SELECT id, SHA2(JSON_ARRAY(`'.implode('`, `', $columns).'`), 256) AS row_digest FROM `'.self::LEDGER_TABLE.'` ORDER BY id') as $row) {
            $digests[] = [self::integer($row['id'] ?? null), $row['row_digest'] ?? null];
        }
        $ledger = ['count' => count($digests), 'max_id' => $digests === [] ? 0 : $digests[count($digests) - 1][0],
            'row_digests' => $digests, 'digest' => self::ledgerDigest($digests)];
        self::assertLedger($ledger);

        return $ledger;
    }

    private static function assertLedger(mixed $ledger): void
    {
        self::require(is_array($ledger) && array_keys($ledger) === ['count', 'max_id', 'row_digests', 'digest']);
        self::require(is_array($ledger['row_digests']) && array_is_list($ledger['row_digests']) && $ledger['count'] === count($ledger['row_digests']));
        $previous = 0;
        foreach ($ledger['row_digests'] as $row) {
            self::require(is_array($row) && array_is_list($row) && count($row) === 2 && is_int($row[0]) && $row[0] > $previous);
            $previous = $row[0];
        }
        self::require($ledger['max_id'] === $previous);
        self::require(is_string($ledger['digest']) && hash_equals(self::ledgerDigest($ledger['row_digests']), $ledger['digest']));
    }

    /** @return array<string, int> */
    private static function privilegeRows(Closure $read): array
    {
        $rows = [];
        foreach (self::PRIVILEGE_TABLES as $table => $column) {
            $rows[$table] = self::integer($read('SELECT COUNT(*) AS row_count FROM `mysql`.`'.$table.'` WHERE `'.$column."` = '".Qa3316BatchD::RUNNER."'")[0]['row_count'] ?? null);
        }

        return $rows;
    }

    /** @param array<string, mixed> $evidence @param array<string, mixed> $baseline @return list<string> */
    private static function evidenceFindings(array $evidence, array $baseline): array
    {
        $findings = [];
        if ($evidence['runner_sessions'] !== 0) {
            $findings[] = 'runner-session-open';
        }
        $tables = array_values(array_map('strval', $baseline['tables']));
        sort($tables, SORT_STRING);
        if ($evidence['tables'] !== $tables) {
            $findings[] = 'tables-changed-since-baseline';
        }
        if ($evidence['migrations'] !== $baseline['migrations']) {
            $findings[] = 'migrations-changed-since-baseline';
        }
        if ($evidence['ledger'] !== $evidence['ledger_recheck']) {
            $findings[] = 'ledger-changed-during-collection';
        }

        return $findings;
    }

    /** @param array<string, mixed> $observation @return list<string> */
    private static function observationFindings(array $observation): array
    {
        $findings = [];
        if ($observation['runner_sessions'] !== 0) {
            $findings[] = 'runner-session-open';
        }
        $rows = $observation['runner_privilege_rows'];
        self::require(is_array($rows) && array_keys($rows) === array_keys(self::PRIVILEGE_TABLES));
        foreach ($rows as $table => $count) {
            self::require(is_int($count) && $count >= 0);
            if ($count !== 0) {
                $findings[] = 'runner-privilege-remains:'.$table;
            }
        }

        return $findings;
    }

    private static function integer(mixed $value): int
    {
        self::require(is_int($value) || (is_string($value) && preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D', $value) === 1));

        return (int) $value;
    }

    private static function utc(mixed $value): int
    {
        self::require(is_string($value));
        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new DateTimeZone('UTC'));
        self::require($time !== false && $time->format('Y-m-d\TH:i:s\Z') === $value);

        return $time->getTimestamp();
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D witness guard refused. Preserve the result, handoff and any evidence; do not retry.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Batch D witness has no entry point: collection is disabled pending independent review and owner authorization.\n");
    exit(2);
}
