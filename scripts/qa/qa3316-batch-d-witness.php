<?php

require_once __DIR__.'/qa3316-batch-d.php';
require_once __DIR__.'/qa3316-batch-d-baseline.php';
require_once __DIR__.'/qa3316-batch-d-lifecycle.php';

/**
 * Phase 8.10: Batch D post-run witness evidence and revocation verification. PREPARATION
 * ONLY, DISABLED.
 *
 * Three read-only collections, none of them by the runner harness:
 *
 *  1. collect(): a separate session of the witness account (Qa3316BatchD::WITNESS), after the
 *     runner has exited, bound to the exact case, result, witness handoff, D-3 baseline
 *     receipt and optional owner-approved event contract. It records the witness identity and
 *     grants, open runner sessions, the case schema's tables and migrations, and per-row
 *     SHA-256 digests plus the action/outcome/phase/reason_code of every audit-ledger row, read twice.
 *     Only a `complete` document can support `ran` -> `witnessed`.
 *  2. probeRunner(): after the owner/admin has revoked the runner grant, one NEW connection
 *     authenticated as the runner account asks the server for its own effective privileges
 *     (SHOW GRANTS FOR CURRENT_USER(), CURRENT_ROLE(), proxy and mandatory-role settings,
 *     visible schemas). This is the authoritative source for every privilege kind the matched
 *     runner account can hold (V3-01); see PRIVILEGE_SOURCES.
 *  3. observe(): the witness session again, after the probe: no runner session is open and no
 *     runner row remains in the seven privilege tables it may read. It binds the probe.
 *
 * What the evidence does and does not establish is recorded in each document (`claims`,
 * `not_verified`) and is never upgraded by a label: see claims() and PRIVILEGE_SOURCES.
 *
 * Every collection returns a document, whatever happens: `incomplete` (a step failed; the
 * failed step is named) or `mismatch` (findings) are preserved as evidence and can never
 * verify. Nothing here kills a session, retries a case, writes a file or changes a grant.
 * connect() refuses unconditionally until independent review and a separate owner approval.
 */
final class Qa3316BatchDWitness
{
    public const EVIDENCE_FORMAT = 'uim-qa3316-batchd-witness-evidence-v3';

    public const OBSERVATION_FORMAT = 'uim-qa3316-batchd-revocation-observation-v2';

    public const PROBE_FORMAT = 'uim-qa3316-batchd-runner-probe-v1';

    public const CONTRACT_FORMAT = 'uim-qa3316-batchd-event-contract-v1';

    public const EVIDENCE_KEYS = ['format', 'status', 'failed_step', 'findings', 'case', 'attempt', 'schema', 'run_uuid', 'source_sha256', 'ledger_head', 'result_sha256', 'handoff_sha256', 'baseline_sha256', 'event_contract_sha256', 'collected_at', 'identity', 'runner_sessions', 'tables', 'migrations', 'ledger', 'ledger_recheck', 'claims'];

    public const OBSERVATION_KEYS = ['format', 'status', 'failed_step', 'findings', 'schema', 'run_uuid', 'result_sha256', 'handoff_sha256', 'evidence_sha256', 'probe_sha256', 'observed_at', 'identity', 'runner_sessions', 'runner_privilege_rows', 'not_verified'];

    public const PROBE_KEYS = ['format', 'status', 'failed_step', 'findings', 'schema', 'run_uuid', 'result_sha256', 'handoff_sha256', 'probed_at', 'session', 'grants', 'visible_schemas'];

    public const CONTRACT_KEYS = ['format', 'case', 'attempt', 'schema', 'source_sha256', 'approval_id', 'closed', 'events'];

    public const LEDGER_TABLE = 'security_audit_events';

    /** Same migration as Batch A (Qa3316AuditWitness::LEDGER_COLUMNS). */
    public const LEDGER_COLUMNS = 24;

    /** Privilege tables the witness may read, and their user column. Corroboration only. */
    public const PRIVILEGE_TABLES = ['db' => 'User', 'tables_priv' => 'User', 'columns_priv' => 'User', 'procs_priv' => 'User', 'global_grants' => 'USER', 'role_edges' => 'TO_USER', 'default_roles' => 'USER'];

    /**
     * Every source of privilege for the runner on MySQL 8.0, and what observes it. The
     * runner probe is authoritative for the account the credential actually matches; the
     * witness tables only corroborate. `NOT OBSERVED` sources are outside this contract and
     * are copied into every observation's `not_verified`, so revocation is never claimed
     * beyond the matched runner account.
     */
    public const PRIVILEGE_SOURCES = [
        'global-static' => 'probe: SHOW GRANTS FOR CURRENT_USER()',
        'global-dynamic' => 'probe: SHOW GRANTS FOR CURRENT_USER(); witness: mysql.global_grants',
        'schema' => 'probe: SHOW GRANTS FOR CURRENT_USER(), visible schemas; witness: mysql.db',
        'table-and-column' => 'probe: SHOW GRANTS FOR CURRENT_USER(); witness: mysql.tables_priv, mysql.columns_priv',
        'routine' => 'probe: SHOW GRANTS FOR CURRENT_USER(); witness: mysql.procs_priv',
        'granted-roles' => 'probe: SHOW GRANTS FOR CURRENT_USER(); witness: mysql.role_edges',
        'default-and-active-roles' => 'probe: CURRENT_ROLE(); witness: mysql.default_roles',
        'mandatory-roles' => 'probe: @@GLOBAL.mandatory_roles',
        'proxy-held-by-runner' => 'probe: SHOW GRANTS FOR CURRENT_USER(), @@proxy_user',
        'partial-revokes' => 'probe: @@GLOBAL.partial_revokes',
        'effective-session' => 'probe: USER(), CURRENT_USER(), CURRENT_ROLE(), visible schemas',
        'runner-accounts-on-other-hosts' => 'NOT OBSERVED',
        'accounts-that-may-proxy-as-the-runner' => 'NOT OBSERVED',
    ];

    /** Claims of a collection that did not finish: nothing is established. */
    public const NO_CLAIMS = ['collection_consistency' => 'NOT VERIFIED', 'baseline_integrity' => 'NOT VERIFIED', 'generated_row_integrity' => 'NOT VERIFIED', 'event_completeness' => 'NOT VERIFIED', 'immutable_storage' => 'NOT VERIFIED'];

    /**
     * Post-run witness collection over an already-open witness session.
     *
     * @param  callable(string): list<array<string, mixed>>  $query
     * @param  array<string, mixed>  $result  the runner's result.json
     * @param  array<string, mixed>  $handoff  the runner's witness-handoff.json
     * @param  array<string, mixed>  $baseline  the owner's D-3 baseline receipt
     * @param  array<string, mixed>|null  $contract  owner-approved event contract, if the case has one
     * @return array<string, mixed>
     */
    public static function collect(callable $query, array $result, string $resultSha256, array $handoff, array $baseline, string $collectedAt, ?array $contract = null): array
    {
        self::assertNotRunnerContext();
        self::require(getenv('DB_USERNAME') !== Qa3316BatchD::RUNNER);
        $now = self::utc($collectedAt);
        // Inputs are checked before anything is read; a bad binding is not evidence.
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha256, $now);
        self::require($result['exit_status'] === 0);
        self::assertBaselineBinding($baseline, $result);
        self::assertContract($contract, $result);
        $schema = $result['schema'];
        $evidence = ['format' => self::EVIDENCE_FORMAT, 'status' => 'incomplete', 'failed_step' => null, 'findings' => [],
            'case' => $result['case'], 'attempt' => $result['attempt'],
            'schema' => $schema, 'run_uuid' => $result['run_uuid'], 'source_sha256' => $result['source_sha256'],
            'ledger_head' => $result['head_after'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff)),
            'baseline_sha256' => hash('sha256', self::encode($baseline)),
            'event_contract_sha256' => $contract === null ? null : hash('sha256', self::encode($contract)),
            'collected_at' => $collectedAt,
            'identity' => null, 'runner_sessions' => null, 'tables' => null, 'migrations' => null, 'ledger' => null, 'ledger_recheck' => null,
            'claims' => self::NO_CLAIMS];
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
        $evidence['findings'] = self::evidenceFindings($evidence, $baseline, $contract);
        $evidence['claims'] = self::claims($evidence, $baseline, $contract);
        $evidence['status'] = $evidence['findings'] === [] ? 'complete' : 'mismatch';

        return $evidence;
    }

    /**
     * The owner's check before `ran` -> `witnessed`: a complete document bound to exactly
     * this case, result, handoff, baseline receipt and event contract, with every finding
     * and claim recomputed from its own data.
     *
     * @param  array<string, mixed>  $evidence
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $handoff
     * @param  array<string, mixed>  $baseline
     * @param  array<string, mixed>|null  $contract  exactly the contract used at collection, or null
     */
    public static function assertEvidence(array $evidence, array $result, string $resultSha256, array $handoff, array $baseline, int $now, ?array $contract = null): void
    {
        self::require(array_keys($evidence) === self::EVIDENCE_KEYS && $evidence['format'] === self::EVIDENCE_FORMAT);
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha256, $now);
        self::require($result['exit_status'] === 0);
        self::assertBaselineBinding($baseline, $result);
        self::assertContract($contract, $result);
        self::require($evidence['case'] === $result['case'] && $evidence['attempt'] === $result['attempt']);
        foreach (['schema' => $result['schema'], 'run_uuid' => $result['run_uuid'], 'source_sha256' => $result['source_sha256'],
            'ledger_head' => $result['head_after'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff)),
            'baseline_sha256' => hash('sha256', self::encode($baseline))] as $key => $expected) {
            self::require(is_string($evidence[$key]) && hash_equals($expected, $evidence[$key]));
        }
        self::require($evidence['event_contract_sha256'] === ($contract === null ? null : hash('sha256', self::encode($contract))));
        self::require($evidence['status'] === 'complete' && $evidence['failed_step'] === null && $evidence['findings'] === []);
        $collected = self::utc($evidence['collected_at']);
        self::require($collected >= self::utc($handoff['created_at']) && $collected <= $now + 60);
        self::assertIdentity($evidence['identity'], $result['schema']);
        foreach (['ledger', 'ledger_recheck'] as $key) {
            self::assertLedger($evidence[$key]);
        }
        self::require(is_int($evidence['runner_sessions']) && is_int($evidence['migrations']) && is_array($evidence['tables']) && array_is_list($evidence['tables']));
        // The claimed status and claims must follow from the data, not from the labels.
        self::require(self::evidenceFindings($evidence, $baseline, $contract) === []);
        self::require($evidence['claims'] === self::claims($evidence, $baseline, $contract));
    }

    /**
     * `ran` -> `witnessed` is permitted only by verified evidence. The evidence's `claims`
     * say what that covers; without an event contract, event completeness stays NOT VERIFIED.
     */
    public static function witnessedState(array $evidence, array $result, string $resultSha256, array $handoff, array $baseline, int $now, ?array $contract = null): string
    {
        self::assertEvidence($evidence, $result, $resultSha256, $handoff, $baseline, $now, $contract);

        return 'witnessed';
    }

    /**
     * What the evidence establishes, as three separate questions (V3-02), plus two things it
     * never establishes.
     *
     * @param  array<string, mixed>  $evidence
     * @param  array<string, mixed>  $baseline
     * @param  array<string, mixed>|null  $contract
     * @return array<string, string>
     */
    public static function claims(array $evidence, array $baseline, ?array $contract): array
    {
        $extension = self::ledgerExtension(self::baselineLedgerRows($baseline), $evidence['ledger']);
        if ($contract === null) {
            $completeness = 'NOT VERIFIED';
        } else {
            $completeness = self::contractFindings($contract, $extension['generated']) === [] ? 'VERIFIED AGAINST CONTRACT' : 'FAILED';
        }

        return [
            // Two reads of the ledger inside one collection returned identical rows.
            'collection_consistency' => $evidence['ledger'] === $evidence['ledger_recheck'] ? 'VERIFIED' : 'FAILED',
            // Every baseline row is still present, unaltered and in order, and every other
            // row was created after the baseline.
            'baseline_integrity' => $extension['findings'] === [] ? 'VERIFIED' : 'FAILED',
            // No trusted record of the rows the case wrote exists before collection, so a
            // change to them between insertion and collection cannot be excluded.
            'generated_row_integrity' => 'NOT VERIFIED',
            'event_completeness' => $completeness,
            // The table is append-only by application policy and statement boundary only.
            'immutable_storage' => 'NOT VERIFIED',
        ];
    }

    /**
     * Integrity against the trusted baseline: the post-run ledger must be an append-only
     * extension of the baseline rows. Returns the rows generated after the baseline.
     *
     * @param  list<array{0: int, 1: string}>  $baselineRows  [id, row digest] in id order
     * @param  array<string, mixed>  $ledger
     * @return array{pre_existing: int, generated: list<array{0: int, 1: string, 2: string, 3: string, 4: ?string}>, findings: list<string>}
     */
    public static function ledgerExtension(array $baselineRows, array $ledger): array
    {
        self::assertLedger($ledger);
        self::require(array_is_list($baselineRows));
        $findings = [];
        $maximum = 0;
        foreach ($baselineRows as $index => $row) {
            self::require(is_array($row) && array_is_list($row) && count($row) === 2 && is_int($row[0]) && $row[0] > $maximum
                && is_string($row[1]) && preg_match('/\A[a-f0-9]{64}\z/D', $row[1]) === 1);
            $maximum = $row[0];
            // Same position, same id, same digest: missing, altered, reordered or inserted
            // rows all break this.
            if (($ledger['row_digests'][$index] ?? null) !== $row) {
                $findings['baseline-ledger-prefix-changed'] = true;
            }
        }
        $generated = array_slice($ledger['events'], count($baselineRows));
        foreach ($generated as $event) {
            if ($event[0] <= $maximum) {
                $findings['ledger-row-not-after-baseline'] = true;
            }
        }

        return ['pre_existing' => count($baselineRows), 'generated' => array_values($generated), 'findings' => array_keys($findings)];
    }

    /**
     * An event contract is optional and owner-approved: exact counts of action/outcome pairs,
     * optionally narrowed to a reason code. A closed empty list explicitly means no event;
     * `closed` forbids any unlisted event. Contracts bind to case, attempt, schema and source.
     *
     * @param  array<string, mixed>|null  $contract
     * @param  array<string, mixed>  $result
     */
    public static function assertContract(?array $contract, array $result): void
    {
        if ($contract === null) {
            return;
        }
        self::require(array_keys($contract) === self::CONTRACT_KEYS && $contract['format'] === self::CONTRACT_FORMAT);
        self::require($contract['case'] === $result['case'] && self::attemptNumber($contract['attempt'], $contract['case']) === $result['attempt']
            && $contract['schema'] === $result['schema']);
        self::require(is_int($result['attempt']) && $result['attempt'] >= 0 && $result['attempt'] <= 9);
        self::require(is_string($contract['source_sha256']) && hash_equals($contract['source_sha256'], $result['source_sha256']));
        self::require(is_string($contract['approval_id']) && preg_match('/\A[a-zA-Z0-9_-]{8,80}\z/D', $contract['approval_id']) === 1);
        self::require(is_bool($contract['closed']) && is_array($contract['events']) && array_is_list($contract['events'])
            && ($contract['events'] !== [] || $contract['closed'] === true));
        $seen = [];
        foreach ($contract['events'] as $event) {
            self::require(is_array($event) && in_array(array_keys($event), [
                ['action', 'outcome', 'count'], ['action', 'outcome', 'count', 'reason_code'],
            ], true));
            self::assertEventNames($event['action'], $event['outcome']);
            self::require(is_int($event['count']) && $event['count'] >= 0 && $event['count'] <= 1000);
            $reason = $event['reason_code'] ?? null;
            if ($reason !== null) {
                self::assertReasonCode($reason);
            }
            $selector = $event['action'].' '.$event['outcome'].' '.($reason ?? '*');
            self::require(! isset($seen[$selector]));
            $seen[$selector] = true;
        }
    }

    /**
     * The reviewed contract generator labels attempts cNN/cNNrK; the runner and baseline
     * receipt use the integer attempt. Accept both forms, but only when the label's case
     * number and retry suffix agree with the contract's case.
     */
    public static function attemptNumber(mixed $value, int $case): int
    {
        if (is_int($value)) {
            self::require($value >= 0 && $value <= 9);

            return $value;
        }
        self::require(is_string($value) && preg_match('/\Ac(0[1-9]|[1-4][0-9]|5[01])(?:r([1-9]))?\z/D', $value, $match) === 1);
        self::require((int) $match[1] === $case);

        return isset($match[2]) ? (int) $match[2] : 0;
    }

    /**
     * New-connection probe as the runner account, after the revoke. The server reports the
     * account's own effective privileges; nothing is inferred from privilege tables.
     *
     * @param  callable(string): list<array<string, mixed>>  $query  an open session of the RUNNER account
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $handoff
     * @return array<string, mixed>
     */
    public static function probeRunner(callable $query, array $result, string $resultSha256, array $handoff, string $probedAt): array
    {
        // Never inside the runner harness window or its locks.
        self::assertNotRunnerContext();
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha256, self::utc($probedAt));
        $probe = ['format' => self::PROBE_FORMAT, 'status' => 'incomplete', 'failed_step' => null, 'findings' => [],
            'schema' => $result['schema'], 'run_uuid' => $result['run_uuid'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff)), 'probed_at' => $probedAt,
            'session' => null, 'grants' => null, 'visible_schemas' => null];
        $read = self::reader($query);
        $steps = [
            'session' => function () use ($read): array {
                $row = $read('SELECT USER() AS login_user, CURRENT_USER() AS account, CURRENT_ROLE() AS role_name, @@proxy_user AS proxy_user, @@GLOBAL.mandatory_roles AS mandatory_roles, @@GLOBAL.partial_revokes AS partial_revokes, VERSION() AS version, @@server_uuid AS server_uuid')[0] ?? null;
                self::require(is_array($row));
                $session = ['login_user' => $row['login_user'] ?? null, 'account' => $row['account'] ?? null, 'role' => $row['role_name'] ?? null,
                    'proxy_user' => $row['proxy_user'] ?? null, 'mandatory_roles' => $row['mandatory_roles'] ?? null,
                    'partial_revokes' => self::integer($row['partial_revokes'] ?? null), 'version' => $row['version'] ?? null, 'server_uuid' => $row['server_uuid'] ?? null];
                self::assertProbeSession($session);

                return $session;
            },
            'grants' => function () use ($read): array {
                $grants = array_map(fn ($r) => (string) array_values($r)[0], $read('SHOW GRANTS FOR CURRENT_USER()'));
                self::require($grants !== []);
                sort($grants, SORT_STRING);

                return $grants;
            },
            'visible_schemas' => fn () => array_map(fn ($r) => (string) ($r['SCHEMA_NAME'] ?? ''), $read("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys') ORDER BY SCHEMA_NAME")),
        ];
        foreach ($steps as $step => $collect) {
            try {
                $probe[$step] = $collect();
            } catch (Throwable) {
                $probe['failed_step'] = $step;

                return $probe;
            }
        }
        $probe['findings'] = self::probeFindings($probe);
        $probe['status'] = $probe['findings'] === [] ? 'complete' : 'mismatch';

        return $probe;
    }

    /**
     * @param  array<string, mixed>  $probe
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $handoff
     * @param  array<string, mixed>  $receipt  the owner's D-4 revocation receipt
     */
    public static function assertProbe(array $probe, array $result, string $resultSha256, array $handoff, array $receipt, int $now): void
    {
        self::require(array_keys($probe) === self::PROBE_KEYS && $probe['format'] === self::PROBE_FORMAT);
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha256, $now);
        foreach (['schema' => $result['schema'], 'run_uuid' => $result['run_uuid'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff))] as $key => $expected) {
            self::require(is_string($probe[$key]) && hash_equals($expected, $probe[$key]));
        }
        self::require($probe['status'] === 'complete' && $probe['failed_step'] === null && $probe['findings'] === []);
        self::assertProbeSession($probe['session']);
        self::require(is_array($probe['grants']) && array_is_list($probe['grants']) && is_array($probe['visible_schemas']) && array_is_list($probe['visible_schemas']));
        self::require(self::probeFindings($probe) === []);
        $probed = self::utc($probe['probed_at']);
        // Only a connection opened after the revoke shows the revoked state.
        self::require(is_string($receipt['revoked_at'] ?? null) && $probed >= self::utc($receipt['revoked_at']) && $probed <= $now + 60);
    }

    /**
     * Independent post-revoke observation over a witness session, after the runner probe. For
     * a clean run it binds to the verified evidence; for a failed run $evidenceSha256 is null.
     *
     * @param  callable(string): list<array<string, mixed>>  $query
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $handoff
     * @return array<string, mixed>
     */
    public static function observe(callable $query, array $result, string $resultSha256, array $handoff, ?string $evidenceSha256, string $probeSha256, string $observedAt): array
    {
        self::assertNotRunnerContext();
        self::require(getenv('DB_USERNAME') !== Qa3316BatchD::RUNNER);
        $now = self::utc($observedAt);
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha256, $now);
        self::require($evidenceSha256 === null || preg_match('/\A[a-f0-9]{64}\z/D', $evidenceSha256) === 1);
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $probeSha256) === 1);
        $observation = ['format' => self::OBSERVATION_FORMAT, 'status' => 'incomplete', 'failed_step' => null, 'findings' => [],
            'schema' => $result['schema'], 'run_uuid' => $result['run_uuid'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff)), 'evidence_sha256' => $evidenceSha256,
            'probe_sha256' => $probeSha256, 'observed_at' => $observedAt, 'identity' => null, 'runner_sessions' => null,
            'runner_privilege_rows' => null, 'not_verified' => self::notObserved()];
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
     * The revocation is accepted only when, after the owner's D-4 receipt, the runner probe
     * reported USAGE only with no role, proxy or visible schema, and a later witness
     * observation saw no runner session and no remaining runner privilege row. The witness
     * tables alone are never sufficient, and the scope stays the matched runner account
     * (`not_verified` lists what is outside it).
     *
     * @param  array<string, mixed>  $observation
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $handoff
     * @param  array<string, mixed>|null  $evidence  verified evidence for a clean run, null for a failed one
     * @param  array<string, mixed>  $receipt  the owner's D-4 revocation receipt
     * @param  array<string, mixed>  $probe  the runner probe taken after the revoke
     */
    public static function assertObservation(array $observation, array $result, string $resultSha256, array $handoff, ?array $evidence, array $receipt, array $probe, int $now): void
    {
        self::require(array_keys($observation) === self::OBSERVATION_KEYS && $observation['format'] === self::OBSERVATION_FORMAT);
        self::assertProbe($probe, $result, $resultSha256, $handoff, $receipt, $now);
        self::require(($evidence === null) === ($result['exit_status'] !== 0));
        $evidenceSha = $evidence === null ? null : hash('sha256', self::encode($evidence));
        foreach (['schema' => $result['schema'], 'run_uuid' => $result['run_uuid'], 'result_sha256' => $resultSha256,
            'handoff_sha256' => hash('sha256', Qa3316BatchDLifecycle::encode($handoff)),
            'probe_sha256' => hash('sha256', self::encode($probe))] as $key => $expected) {
            self::require(is_string($observation[$key]) && hash_equals($expected, $observation[$key]));
        }
        self::require($observation['evidence_sha256'] === $evidenceSha);
        self::require($observation['status'] === 'complete' && $observation['failed_step'] === null && $observation['findings'] === []);
        self::require($observation['not_verified'] === self::notObserved());
        self::assertIdentity($observation['identity'], $result['schema']);
        self::require(self::observationFindings($observation) === []);
        $observed = self::utc($observation['observed_at']);
        // After the revoke and after the probe session has gone, never in the future.
        self::require($observed >= self::utc($receipt['revoked_at']) && $observed >= self::utc($probe['probed_at']) && $observed <= $now + 60);
        if ($evidence !== null) {
            self::require($observed >= self::utc($evidence['collected_at']));
        }
    }

    /** @return list<string> privilege sources this contract does not observe */
    public static function notObserved(): array
    {
        return array_keys(array_filter(self::PRIVILEGE_SOURCES, fn (string $how): bool => $how === 'NOT OBSERVED'));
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

    /**
     * Review-only adapter for the owner-authorized window, mirroring the Batch A witness.
     * The caller supplies an already-open PDO connection; this class never opens one and
     * every statement still passes assertReadOnly(). A private one-off command may use this
     * adapter only after the owner has approved the exact window and credential handoff.
     *
     * @return Closure(string): list<array<string, mixed>>
     */
    public static function pdoQuery(PDO $pdo): Closure
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        return function (string $sql) use ($pdo): array {
            self::assertReadOnly($sql);
            $statement = $pdo->query($sql);
            self::require($statement !== false);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
            self::require(is_array($rows) && array_is_list($rows));

            return $rows;
        };
    }

    /** @return list<string> */
    public static function observerGrants(): array
    {
        $account = '`'.Qa3316BatchD::WITNESS.'`@`'.Qa3316BatchD::ACCOUNT_HOST.'`';
        $grants = ['GRANT PROCESS ON *.* TO '.$account];
        foreach (array_keys(self::PRIVILEGE_TABLES) as $table) {
            $grants[] = 'GRANT SELECT ON `mysql`.`'.$table.'` TO '.$account;
        }
        sort($grants, SORT_STRING);

        return $grants;
    }

    /** @return list<string> */
    public static function expectedGrants(string $schema): array
    {
        $account = '`'.Qa3316BatchD::WITNESS.'`@`'.Qa3316BatchD::ACCOUNT_HOST.'`';
        $grants = self::observerGrants();
        $grants[] = 'GRANT '.implode(', ', Qa3316BatchD::WITNESS_PRIVILEGES).' ON `'.str_replace('_', '\\_', $schema).'`.* TO '.$account;
        sort($grants, SORT_STRING);

        return $grants;
    }

    /** @param list<string> $grants */
    public static function assertObserverGrants(array $grants): void
    {
        self::require(array_is_list($grants) && $grants !== []);
        $actual = array_map(static fn (mixed $grant): string => (string) $grant, $grants);
        sort($actual, SORT_STRING);
        self::require($actual === self::observerGrants());
    }

    /** Before the Q-14 observer set is applied, the witness must hold USAGE only. @param list<string> $grants */
    public static function assertUsageOnly(array $grants): void
    {
        self::require($grants === ['GRANT USAGE ON *.* TO `'.Qa3316BatchD::WITNESS.'`@`'.Qa3316BatchD::ACCOUNT_HOST.'`']);
    }

    /** @param list<string> $grants */
    public static function assertGrants(array $grants, string $schema): void
    {
        self::require(array_is_list($grants) && $grants !== []);
        $actual = array_map(static fn (mixed $grant): string => (string) $grant, $grants);
        sort($actual, SORT_STRING);
        self::require($actual === self::expectedGrants($schema));
    }

    private static function assertNotRunnerContext(): void
    {
        // Never inside the runner harness's window or locks.
        foreach (['UIM_QA_LOCK_FD', 'UIM_QA_INSTANCE_LOCK_FD', 'UIM_QA_BATCHD_APPROVAL_ID', 'UIM_QA_BATCHD_APP_KEY'] as $key) {
            self::require(in_array(getenv($key), [false, ''], true));
        }
    }

    /** @param array<string, mixed> $baseline @param array<string, mixed> $result */
    private static function assertBaselineBinding(array $baseline, array $result): void
    {
        self::require(array_keys($baseline) === Qa3316BatchDBaseline::RECEIPT_KEYS);
        self::require($baseline['schema'] === $result['schema'] && $baseline['attempt'] === $result['attempt']);
        self::require(is_string($baseline['source_sha256']) && hash_equals($baseline['source_sha256'], $result['source_sha256']));
        self::require($baseline['audit_rows'] === 0 && is_int($baseline['migrations']) && is_array($baseline['tables']) && array_is_list($baseline['tables']));
    }

    /**
     * The trusted pre-run ledger. A Batch D baseline is audit-empty by contract
     * (Qa3316BatchDBaseline::assertMigrated()), so every post-run row is generated by the case.
     *
     * @param  array<string, mixed>  $baseline
     * @return list<array{0: int, 1: string}>
     */
    private static function baselineLedgerRows(array $baseline): array
    {
        self::require($baseline['audit_rows'] === 0);

        return [];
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

    /** The probe must be the runner account on the pinned server; anything else is not a probe. */
    private static function assertProbeSession(mixed $session): void
    {
        self::require(is_array($session) && array_keys($session) === ['login_user', 'account', 'role', 'proxy_user', 'mandatory_roles', 'partial_revokes', 'version', 'server_uuid']);
        self::require($session['account'] === Qa3316BatchD::RUNNER.'@'.Qa3316BatchD::ACCOUNT_HOST);
        self::require(is_string($session['login_user']) && str_starts_with($session['login_user'], Qa3316BatchD::RUNNER.'@'));
        self::require($session['version'] === Qa3316BatchD::MYSQL_VERSION && $session['server_uuid'] === Qa3316BatchD::SERVER_UUID);
        self::require(is_string($session['role']) && is_string($session['mandatory_roles']) && is_int($session['partial_revokes']));
        self::require($session['proxy_user'] === null || is_string($session['proxy_user']));
    }

    /** @param array<string, mixed> $probe @return list<string> */
    private static function probeFindings(array $probe): array
    {
        $findings = [];
        $session = $probe['session'];
        // Any global, dynamic, schema, table, column, routine, role or proxy grant is a line here.
        if ($probe['grants'] !== ['GRANT USAGE ON *.* TO `'.Qa3316BatchD::RUNNER.'`@`'.Qa3316BatchD::ACCOUNT_HOST.'`']) {
            $findings[] = 'runner-grants-remain';
        }
        if ($session['role'] !== 'NONE') {
            $findings[] = 'runner-role-active';
        }
        if ($session['mandatory_roles'] !== '') {
            $findings[] = 'mandatory-roles-configured';
        }
        if ($session['proxy_user'] !== null) {
            $findings[] = 'runner-session-proxied';
        }
        if ($session['partial_revokes'] !== 0) {
            $findings[] = 'partial-revokes-enabled';
        }
        if ($probe['visible_schemas'] !== []) {
            $findings[] = 'runner-sees-schemas';
        }

        return $findings;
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

    /**
     * Per-row digests plus categorical action/outcome/phase/reason of each event; never actor,
     * resource or state values.
     *
     * @return array<string, mixed>
     */
    private static function ledger(Closure $read): array
    {
        $columns = array_map(fn ($r) => $r['COLUMN_NAME'] ?? null, $read("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '".self::LEDGER_TABLE."' ORDER BY ORDINAL_POSITION"));
        self::require(count($columns) === self::LEDGER_COLUMNS && $columns[0] === 'id');
        foreach ($columns as $column) {
            self::require(is_string($column) && preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $column) === 1);
        }
        self::require(count(array_intersect(['action', 'outcome', 'phase', 'reason_code'], $columns)) === 4);
        $digests = [];
        $events = [];
        foreach ($read('SELECT id, `action`, `outcome`, `phase`, `reason_code`, SHA2(JSON_ARRAY(`'.implode('`, `', $columns).'`), 256) AS row_digest FROM `'.self::LEDGER_TABLE.'` ORDER BY id') as $row) {
            $id = self::integer($row['id'] ?? null);
            $digests[] = [$id, $row['row_digest'] ?? null];
            $events[] = [$id, $row['action'] ?? null, $row['outcome'] ?? null, $row['phase'] ?? null, $row['reason_code'] ?? null];
        }
        $ledger = ['count' => count($digests), 'max_id' => $digests === [] ? 0 : $digests[count($digests) - 1][0],
            'row_digests' => $digests, 'events' => $events, 'digest' => self::ledgerDigest($digests)];
        self::assertLedger($ledger);

        return $ledger;
    }

    private static function assertLedger(mixed $ledger): void
    {
        self::require(is_array($ledger) && array_keys($ledger) === ['count', 'max_id', 'row_digests', 'events', 'digest']);
        self::require(is_array($ledger['row_digests']) && array_is_list($ledger['row_digests']) && $ledger['count'] === count($ledger['row_digests']));
        self::require(is_array($ledger['events']) && array_is_list($ledger['events']) && count($ledger['events']) === $ledger['count']);
        $previous = 0;
        foreach ($ledger['row_digests'] as $index => $row) {
            self::require(is_array($row) && array_is_list($row) && count($row) === 2 && is_int($row[0]) && $row[0] > $previous);
            $previous = $row[0];
            $event = $ledger['events'][$index];
            self::require(is_array($event) && array_is_list($event) && count($event) === 5 && $event[0] === $row[0]);
            self::assertEventNames($event[1], $event[2]);
            self::require(is_string($event[3]) && preg_match('/\A[a-z_]{1,24}\z/D', $event[3]) === 1);
            if ($event[4] !== null) {
                self::assertReasonCode($event[4]);
            }
        }
        self::require($ledger['max_id'] === $previous);
        self::require(is_string($ledger['digest']) && hash_equals(self::ledgerDigest($ledger['row_digests']), $ledger['digest']));
    }

    private static function assertEventNames(mixed $action, mixed $outcome): void
    {
        self::require(is_string($action) && preg_match('/\A[a-z][a-z0-9_.]{0,63}\z/D', $action) === 1);
        self::require(in_array($outcome, ['success', 'denied', 'failure'], true));
    }

    private static function assertReasonCode(mixed $reason): void
    {
        self::require(is_string($reason) && in_array($reason, [
            'proof_invalid', 'proof_missing', 'local_proof_unavailable', 'policy_denied', 'throttled',
            'validation_failed', 'unauthenticated', 'session_invalid', 'conflict', 'mutation_failed',
            'result_unknown', 'no_change', 'audit_unavailable', 'payload_invalid', 'effect_failed', 'reconciled',
        ], true));
    }

    /**
     * @param  array<string, mixed>  $contract
     * @param  list<array{0: int, 1: string, 2: string, 3: string, 4: ?string}>  $generated
     * @return list<string>
     */
    private static function contractFindings(array $contract, array $generated): array
    {
        $findings = [];
        $matched = [];
        foreach ($contract['events'] as $expected) {
            $count = 0;
            foreach ($generated as $index => $event) {
                if ($event[1] !== $expected['action'] || $event[2] !== $expected['outcome']
                    || (isset($expected['reason_code']) && $event[4] !== $expected['reason_code'])) {
                    continue;
                }
                $matched[$index] = true;
                $count++;
            }
            $reason = isset($expected['reason_code']) ? ':'.$expected['reason_code'] : '';
            if ($count < $expected['count']) {
                $findings[] = 'expected-event-missing:'.$expected['action'].':'.$expected['outcome'].$reason;
            } elseif ($count > $expected['count']) {
                $findings[] = 'expected-event-count-exceeded:'.$expected['action'].':'.$expected['outcome'].$reason;
            }
        }
        if ($contract['closed']) {
            foreach ($generated as $index => $event) {
                if (! isset($matched[$index])) {
                    $reason = $event[4] === null ? '' : ':'.$event[4];
                    $findings[] = 'unexpected-event:'.$event[1].':'.$event[2].$reason;
                }
            }
        }

        return $findings;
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

    /**
     * @param  array<string, mixed>  $evidence
     * @param  array<string, mixed>  $baseline
     * @param  array<string, mixed>|null  $contract
     * @return list<string>
     */
    private static function evidenceFindings(array $evidence, array $baseline, ?array $contract): array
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
        $extension = self::ledgerExtension(self::baselineLedgerRows($baseline), $evidence['ledger']);
        $findings = [...$findings, ...$extension['findings']];
        if ($contract !== null) {
            $findings = [...$findings, ...self::contractFindings($contract, $extension['generated'])];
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
