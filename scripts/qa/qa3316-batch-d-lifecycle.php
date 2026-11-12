<?php

require_once __DIR__.'/qa3316-batch-d.php';
require_once __DIR__.'/qa3316-batch-d-baseline.php';
require_once __DIR__.'/qa3316-batch-d-witness.php';

/**
 * Phase 8.10 SR-02: the reviewable Batch D handoff contracts. PREPARATION ONLY.
 *
 * The runner writes a private result and a witness handoff after its single case; the owner
 * records the witness outcome and the post-revoke SHOW GRANTS in a revocation receipt. These
 * methods only validate and render canonical documents. They never connect to a database,
 * never read the environment, never write a file and have no entry point.
 *
 * The runner's handoff is always `collector=disabled, status=pending`: the runner never
 * claims evidence. Evidence comes only from the separate witness workflow
 * (Qa3316BatchDWitness), whose connect() refuses until review and owner approval.
 */
final class Qa3316BatchDLifecycle
{
    public const RESULT_FORMAT = 'uim-qa3316-batchd-result-v1';

    public const WITNESS_FORMAT = 'uim-qa3316-batchd-witness-handoff-v1';

    public const REVOCATION_FORMAT = 'uim-qa3316-batchd-revocation-v1';

    public const RESULT_KEYS = ['format', 'case', 'attempt', 'schema', 'run_uuid', 'source_sha256', 'head_before', 'head_after', 'exit_status', 'finished_at', 'witness'];

    public const WITNESS_KEYS = ['format', 'schema', 'run_uuid', 'result_sha256', 'ledger_head', 'collector', 'status', 'created_at'];

    public const REVOCATION_KEYS = ['format', 'schema', 'run_uuid', 'result_sha256', 'witness_sha256', 'session_closed', 'grants', 'revoked_at'];

    public const WITNESS_PENDING = 'pending-disabled';

    /**
     * Verify the runner's post-case result and the state generation it advanced to.
     *
     * @param  array<string, mixed>  $result
     * @param  array{case: int, attempt: int, schema: string, run_uuid: string}  $plan
     */
    public static function assertResult(array $result, array $plan, string $sourceDigest, string $headBefore, int $now): void
    {
        self::require(array_keys($result) === self::RESULT_KEYS);
        self::require($result['format'] === self::RESULT_FORMAT);
        self::require($result['case'] === $plan['case'] && $result['attempt'] === $plan['attempt']);
        self::require($result['schema'] === $plan['schema'] && $result['run_uuid'] === $plan['run_uuid']);
        self::require(is_string($result['source_sha256']) && hash_equals($sourceDigest, $result['source_sha256']));
        // The result names the launch head it started from, and nothing else.
        self::require(is_string($result['head_before']) && hash_equals($headBefore, $result['head_before']));
        [$ledger, $before] = self::head($headBefore);
        [$afterLedger, $after] = self::head($result['head_after']);
        // The only transition after `running` is one generation to `ran` or `failed`.
        self::require($ledger === $afterLedger && $after === $before + 1);
        self::require(is_int($result['exit_status']) && $result['exit_status'] >= 0 && $result['exit_status'] <= 255);
        self::require(self::utc($result['finished_at']) <= $now + 60);
        self::require($result['witness'] === self::WITNESS_PENDING);
    }

    /** @param array<string, mixed> $result */
    public static function witnessHandoff(array $result, string $resultSha256, string $createdAt): array
    {
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $resultSha256) === 1);
        self::require(hash_equals(hash('sha256', self::encode($result)), $resultSha256));

        return ['format' => self::WITNESS_FORMAT, 'schema' => $result['schema'], 'run_uuid' => $result['run_uuid'],
            'result_sha256' => $resultSha256, 'ledger_head' => $result['head_after'], 'collector' => 'disabled',
            'status' => self::WITNESS_PENDING, 'created_at' => $createdAt];
    }

    /**
     * A handoff binds the disabled collector to exactly one result; it cannot claim evidence.
     *
     * @param  array<string, mixed>  $handoff
     * @param  array<string, mixed>  $result
     */
    public static function assertWitnessHandoff(array $handoff, array $result, string $resultSha256, int $now): void
    {
        self::require(array_keys($handoff) === self::WITNESS_KEYS);
        self::require($handoff['format'] === self::WITNESS_FORMAT);
        self::require($handoff['schema'] === $result['schema'] && $handoff['run_uuid'] === $result['run_uuid']);
        self::require($handoff['ledger_head'] === $result['head_after']);
        self::require($handoff['result_sha256'] === $resultSha256);
        self::require(hash_equals(hash('sha256', self::encode($result)), $resultSha256));
        self::require($handoff['collector'] === 'disabled' && $handoff['status'] === self::WITNESS_PENDING);
        self::require(self::utc($handoff['created_at']) <= $now + 60);
        self::require(self::utc($handoff['created_at']) >= self::utc($result['finished_at']));
    }

    /** @param array<string, mixed> $result */
    public static function revocation(array $result, string $resultSha256, string $witnessSha256, array $grants, string $revokedAt): array
    {
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $resultSha256) === 1 && preg_match('/\A[a-f0-9]{64}\z/D', $witnessSha256) === 1);

        return ['format' => self::REVOCATION_FORMAT, 'schema' => $result['schema'], 'run_uuid' => $result['run_uuid'],
            'result_sha256' => $resultSha256, 'witness_sha256' => $witnessSha256, 'session_closed' => true,
            'grants' => array_values($grants), 'revoked_at' => $revokedAt];
    }

    /**
     * Verify the owner's D-4 receipt: session closed, runner back to USAGE only, and the
     * receipt bound to this result and to the verified witness handoff it names. The handoff
     * itself is re-verified here, so a receipt can never vouch for a hash alone.
     *
     * @param  array<string, mixed>  $receipt
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $witness
     */
    public static function assertRevocation(array $receipt, array $result, string $resultSha256, array $witness, int $now): void
    {
        self::assertWitnessHandoff($witness, $result, $resultSha256, $now);
        $witnessSha256 = hash('sha256', self::encode($witness));
        self::require(array_keys($receipt) === self::REVOCATION_KEYS);
        self::require($receipt['format'] === self::REVOCATION_FORMAT);
        self::require($receipt['schema'] === $result['schema'] && $receipt['run_uuid'] === $result['run_uuid']);
        self::require($receipt['result_sha256'] === $resultSha256 && $receipt['witness_sha256'] === $witnessSha256);
        self::require($receipt['session_closed'] === true && is_array($receipt['grants']) && array_is_list($receipt['grants']));
        \Qa3316BatchDBaseline::assertRevoked(true, array_values(array_map('strval', $receipt['grants'])));
        self::require(self::utc($receipt['revoked_at']) <= $now + 60);
        self::require(self::utc($receipt['revoked_at']) >= self::utc($witness['created_at']));
    }

    /**
     * The only ledger state the owner may record after a verified D-4 receipt. The receipt is
     * never enough by itself. Revocation is accepted only with both independent documents
     * (Qa3316BatchDWitness): the runner probe, where the server reports the runner account's
     * own effective privileges after the revoke, and the later witness observation of no
     * runner session and no remaining runner privilege row.
     *
     * A failed case ends `failed-revoked` without witness evidence. A clean run ends `revoked`
     * only with complete, verified witness evidence (which also allowed `ran` -> `witnessed`);
     * without it, it refuses.
     *
     * @param  array<string, mixed>  $receipt
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $witness  the runner's witness handoff
     * @param  array<string, mixed>|null  $observation  independent post-revoke observation
     * @param  array<string, mixed>|null  $evidence  verified witness evidence (clean runs)
     * @param  array<string, mixed>|null  $baseline  the D-3 baseline receipt (clean runs)
     * @param  array<string, mixed>|null  $probe  the post-revoke runner probe
     * @param  array<string, mixed>|null  $contract  the event contract used at collection, if any
     */
    public static function terminalState(array $receipt, array $result, string $resultSha256, array $witness, int $now, ?array $observation = null, ?array $evidence = null, ?array $baseline = null, ?array $probe = null, ?array $contract = null): string
    {
        self::assertRevocation($receipt, $result, $resultSha256, $witness, $now);
        self::require($observation !== null && $probe !== null);
        if ($result['exit_status'] !== 0) {
            \Qa3316BatchDWitness::assertObservation($observation, $result, $resultSha256, $witness, null, $receipt, $probe, $now);

            return 'failed-revoked';
        }
        self::require($evidence !== null && $baseline !== null);
        \Qa3316BatchDWitness::assertEvidence($evidence, $result, $resultSha256, $witness, $baseline, $now, $contract);
        \Qa3316BatchDWitness::assertObservation($observation, $result, $resultSha256, $witness, $evidence, $receipt, $probe, $now);

        return 'revoked';
    }

    /** Canonical bytes for a private result or handoff file. */
    public static function encode(array $document): string
    {
        return json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /** @return array{0: string, 1: int} */
    private static function head(string $value): array
    {
        self::require(preg_match('/\A([a-f0-9]{32}):([0-9]{1,9}):([a-f0-9]{64})\z/D', $value, $matches) === 1);

        return [$matches[1], (int) $matches[2]];
    }

    private static function utc(string $value): int
    {
        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new DateTimeZone('UTC'));
        self::require($time !== false && $time->format('Y-m-d\TH:i:s\Z') === $value);

        return $time->getTimestamp();
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D lifecycle contract refused: preserve the runtime, ledger and handoffs; do not retry.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Batch D lifecycle contracts have no entry point: preparation only, pending review and D-1 … D-4.\n");
    exit(2);
}
