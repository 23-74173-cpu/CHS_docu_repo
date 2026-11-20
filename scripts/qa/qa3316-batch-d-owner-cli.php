<?php

require_once __DIR__.'/security-audit-bootstrap.php';
require_once __DIR__.'/qa3316-batch-d.php';
require_once __DIR__.'/qa3316-batch-d-baseline.php';
require_once __DIR__.'/qa3316-batch-d-head-custody.php';
require_once __DIR__.'/qa3316-batch-d-lifecycle.php';
require_once __DIR__.'/qa3316-batch-d-witness.php';

/**
 * Phase 8.10 E2: read-only owner validation and SQL rendering for the Batch D helper.
 *
 * This CLI never writes a file, never connects to MySQL/Docker and never approves anything.
 * The helper runs it as root/owner (except journal-tail, which runs as the runner so the
 * custody policy's access(2) check is authoritative). It prints only canonical documents or
 * short JSON summaries; it never reads the private credential handoff.
 */
final class Qa3316BatchDOwnerCli
{
    public static function main(array $arguments): int
    {
        try {
            $options = self::arguments($arguments);
            $command = $options['command'];
            $ownerUid = self::uid('UIM_QA_BATCHD_HEAD_OWNER_UID');
            $runnerUid = self::uid('UIM_QA_BATCHD_RUNNER_UID');
            if ($command === 'journal-tail') {
                self::require(posix_geteuid() === $runnerUid && $runnerUid !== $ownerUid && $runnerUid !== 0);
                $policy = Qa3316BatchDHeadCustodyPolicy::live((string) $ownerUid);
                $tail = Qa3316BatchDHeadCustody::tail($policy, $options['head-dir']);
                fwrite(STDOUT, $tail === null ? "null\n" : Qa3316BatchDLifecycle::encode($tail)."\n");

                return 0;
            }
            self::require((posix_geteuid() === 0 || posix_geteuid() === $ownerUid) && posix_geteuid() !== $runnerUid);
            match ($command) {
                'fingerprint' => self::fingerprint(),
                'sql' => self::sql($options),
                'validate-runner-granted' => self::runnerGranted($options),
                'validate-runner-revoked' => self::runnerRevoked($options),
                'validate-witness-observer' => self::witnessObserver($options),
                'validate-witness-usage' => self::witnessUsage($options),
                'validate-witness-case' => self::witnessCase($options),
                'validate-contract' => self::contract($options),
                'validate-baseline' => self::baseline($options),
                'validate-result' => self::result($options),
                'validate-evidence' => self::evidence($options),
                'validate-probe' => self::probe($options),
                'validate-observation' => self::observation($options),
                'revocation' => self::revocation($options),
                'terminal' => self::terminal($options),
                default => throw new RuntimeException('Unknown owner command.'),
            };

            return 0;
        } catch (Throwable $error) {
            $detail = preg_replace('/\s+/', ' ', get_class($error).': '.$error->getMessage());
            $detail = substr(is_string($detail) ? $detail : get_class($error), 0, 240);
            fwrite(STDERR, "Batch D owner validation refused ({$detail}): stop and preserve the run. No retry.\n");

            return 2;
        }
    }

    /** @param list<string> $arguments @return array<string, string> */
    private static function arguments(array $arguments): array
    {
        $values = [];
        foreach ($arguments as $argument) {
            if (preg_match('/\A--([a-z-]+)=(.*)\z/D', $argument, $match) !== 1) {
                throw new InvalidArgumentException('Unknown owner argument.');
            }
            if (isset($values[$match[1]])) {
                throw new InvalidArgumentException('Duplicate owner argument.');
            }
            $values[$match[1]] = $match[2];
        }
        self::require(isset($values['command']) && in_array($values['command'], [
            'fingerprint', 'sql', 'validate-runner-granted', 'validate-runner-revoked', 'validate-witness-observer',
            'validate-witness-case', 'validate-contract', 'validate-baseline', 'validate-result', 'validate-evidence',
            'validate-probe', 'validate-observation', 'revocation', 'terminal', 'journal-tail', 'validate-witness-usage',
        ], true));

        return $values;
    }

    private static function fingerprint(): void
    {
        $root = dirname(__DIR__, 2);
        fwrite(STDOUT, SecurityAuditRuntime::fingerprint($root)."\n");
    }

    /** @param array<string, string> $options */
    private static function sql(array $options): void
    {
        $kind = $options['kind'] ?? '';
        $case = isset($options['case']) ? self::caseNumber($options['case']) : 0;
        $attempt = isset($options['attempt']) ? self::attemptNumber($options['attempt']) : 0;
        $sql = match ($kind) {
            'grant' => Qa3316BatchD::grantSql($case, $attempt),
            'revoke' => Qa3316BatchD::revokeSql($case, $attempt),
            'witness-revoke' => Qa3316BatchD::witnessRevokeSql($case, $attempt),
            'observer' => Qa3316BatchDWitness::observerGrantSql(),
            'accounts' => Qa3316BatchD::accountSql(),
            default => throw new RuntimeException('Unknown SQL kind.'),
        };
        fwrite(STDOUT, $sql."\n");
    }

    /** @param array<string, string> $options */
    private static function runnerGranted(array $options): void
    {
        $case = self::caseNumber($options['case'] ?? '');
        $attempt = self::attemptNumber($options['attempt'] ?? '');
        Qa3316BatchD::assertRunnerGrants(self::grants($options['grants-file'] ?? ''), Qa3316BatchD::schemaFor($case, $attempt));
        fwrite(STDOUT, "granted\n");
    }

    /** @param array<string, string> $options */
    private static function runnerRevoked(array $options): void
    {
        Qa3316BatchD::assertRevoked(self::grants($options['grants-file'] ?? ''));
        fwrite(STDOUT, "revoked\n");
    }

    /** @param array<string, string> $options */
    private static function witnessObserver(array $options): void
    {
        Qa3316BatchDWitness::assertObserverGrants(self::grants($options['grants-file'] ?? ''));
        fwrite(STDOUT, "observer\n");
    }

    /** @param array<string, string> $options */
    private static function witnessUsage(array $options): void
    {
        Qa3316BatchDWitness::assertUsageOnly(self::grants($options['grants-file'] ?? ''));
        fwrite(STDOUT, "usage\n");
    }

    /** @param array<string, string> $options */
    private static function witnessCase(array $options): void
    {
        $case = self::caseNumber($options['case'] ?? '');
        $attempt = self::attemptNumber($options['attempt'] ?? '');
        Qa3316BatchDWitness::assertGrants(self::grants($options['grants-file'] ?? ''), Qa3316BatchD::schemaFor($case, $attempt));
        fwrite(STDOUT, "witness-case\n");
    }

    /** @param array<string, string> $options */
    private static function contract(array $options): void
    {
        $case = self::caseNumber($options['case'] ?? '');
        $attempt = self::attemptNumber($options['attempt'] ?? '');
        $schema = Qa3316BatchD::schemaFor($case, $attempt);
        self::require(($options['schema'] ?? '') === $schema);
        $contract = self::document($options['contract'] ?? '');
        Qa3316BatchDWitness::assertContract($contract, ['case' => $case, 'attempt' => $attempt, 'schema' => $schema,
            'source_sha256' => $options['source'] ?? '']);
        fwrite(STDOUT, "contract\n");
    }

    /** @param array<string, string> $options */
    private static function baseline(array $options): void
    {
        self::need($options, ['runtime', 'case', 'attempt', 'source', 'approval-id', 'expires-at']);
        $runtime = $options['runtime'];
        $case = self::caseNumber($options['case'] ?? '');
        $attempt = self::attemptNumber($options['attempt'] ?? '');
        $plan = Qa3316BatchDBaseline::plan($case, $attempt, $options['approval-id'] ?? '', $options['expires-at'] ?? '', time());
        $receipt = self::document($runtime.'/baseline.json');
        Qa3316BatchDBaseline::assertReceipt($receipt, $plan, $options['source'] ?? '', time());
        Qa3316BatchDBaseline::assertAcceptedCount($receipt['migrations']);
        fwrite(STDOUT, Qa3316BatchDLifecycle::encode($receipt)."\n");
    }

    /** @param array<string, string> $options */
    private static function result(array $options): void
    {
        self::need($options, ['runtime', 'case', 'attempt', 'schema', 'run-uuid', 'source', 'head-before']);
        $runtime = $options['runtime'];
        $resultBytes = self::bytes($runtime.'/result.json');
        $handoffBytes = self::bytes($runtime.'/witness-handoff.json');
        $result = self::decode($resultBytes);
        $handoff = self::decode($handoffBytes);
        self::require(Qa3316BatchDLifecycle::encode($result) === $resultBytes);
        self::require(Qa3316BatchDLifecycle::encode($handoff) === $handoffBytes);
        $plan = ['case' => self::caseNumber($options['case'] ?? ''), 'attempt' => self::attemptNumber($options['attempt'] ?? ''),
            'schema' => $options['schema'] ?? '', 'run_uuid' => $options['run-uuid'] ?? ''];
        $resultSha = hash('sha256', $resultBytes);
        Qa3316BatchDLifecycle::assertResult($result, $plan, $options['source'] ?? '', $options['head-before'] ?? '', time());
        Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $resultSha, time());
        fwrite(STDOUT, Qa3316BatchDLifecycle::encode(['head_after' => $result['head_after'], 'exit_status' => $result['exit_status'],
            'result_sha256' => $resultSha, 'witness_sha256' => hash('sha256', $handoffBytes)])."\n");
    }

    /** @param array<string, string> $options */
    private static function evidence(array $options): void
    {
        self::need($options, ['inbox']);
        $inbox = $options['inbox'];
        $resultBytes = self::bytes($inbox.'/result.json');
        $handoffBytes = self::bytes($inbox.'/witness-handoff.json');
        $result = self::decode($resultBytes);
        $handoff = self::decode($handoffBytes);
        self::require(Qa3316BatchDLifecycle::encode($result) === $resultBytes);
        self::require(Qa3316BatchDLifecycle::encode($handoff) === $handoffBytes);
        $evidence = self::document($inbox.'/evidence.json');
        $baseline = self::document($inbox.'/baseline.json');
        $contract = is_file($inbox.'/contract.json') ? self::document($inbox.'/contract.json') : null;
        $resultSha = hash('sha256', $resultBytes);
        Qa3316BatchDWitness::assertEvidence($evidence, $result, $resultSha, $handoff, $baseline, time(), $contract);
        fwrite(STDOUT, "witnessed\n");
    }

    /** @param array<string, string> $options */
    private static function probe(array $options): void
    {
        self::need($options, ['inbox', 'revocation']);
        $inbox = $options['inbox'];
        $resultBytes = self::bytes($inbox.'/result.json');
        $handoffBytes = self::bytes($inbox.'/witness-handoff.json');
        $result = self::decode($resultBytes);
        $handoff = self::decode($handoffBytes);
        self::require(Qa3316BatchDLifecycle::encode($result) === $resultBytes);
        self::require(Qa3316BatchDLifecycle::encode($handoff) === $handoffBytes);
        $receipt = self::document($options['revocation'] ?? '');
        $probe = self::document($inbox.'/probe.json');
        Qa3316BatchDWitness::assertProbe($probe, $result, hash('sha256', $resultBytes), $handoff, $receipt, time());
        fwrite(STDOUT, "probed\n");
    }

    /** @param array<string, string> $options */
    private static function observation(array $options): void
    {
        self::need($options, ['inbox', 'revocation']);
        $inbox = $options['inbox'];
        $resultBytes = self::bytes($inbox.'/result.json');
        $handoffBytes = self::bytes($inbox.'/witness-handoff.json');
        $result = self::decode($resultBytes);
        $handoff = self::decode($handoffBytes);
        self::require(Qa3316BatchDLifecycle::encode($result) === $resultBytes);
        self::require(Qa3316BatchDLifecycle::encode($handoff) === $handoffBytes);
        $receipt = self::document($options['revocation'] ?? '');
        $probe = self::document($inbox.'/probe.json');
        $observation = self::document($inbox.'/observation.json');
        $evidence = $result['exit_status'] === 0 ? self::document($inbox.'/evidence.json') : null;
        Qa3316BatchDWitness::assertObservation($observation, $result, hash('sha256', $resultBytes), $handoff, $evidence, $receipt, $probe, time());
        fwrite(STDOUT, "observed\n");
    }

    /** @param array<string, string> $options */
    private static function revocation(array $options): void
    {
        self::need($options, ['inbox', 'grants-file']);
        $inbox = $options['inbox'];
        $resultBytes = self::bytes($inbox.'/result.json');
        $handoffBytes = self::bytes($inbox.'/witness-handoff.json');
        $result = self::decode($resultBytes);
        $handoff = self::decode($handoffBytes);
        self::require(Qa3316BatchDLifecycle::encode($result) === $resultBytes);
        self::require(Qa3316BatchDLifecycle::encode($handoff) === $handoffBytes);
        $receipt = Qa3316BatchDLifecycle::revocation($result, hash('sha256', $resultBytes), hash('sha256', $handoffBytes),
            self::grants($options['grants-file'] ?? ''), gmdate('Y-m-d\TH:i:s\Z'));
        Qa3316BatchDLifecycle::assertRevocation($receipt, $result, hash('sha256', $resultBytes), $handoff, time());
        fwrite(STDOUT, Qa3316BatchDLifecycle::encode($receipt)."\n");
    }

    /** @param array<string, string> $options */
    private static function terminal(array $options): void
    {
        self::need($options, ['inbox']);
        $inbox = $options['inbox'];
        $resultBytes = self::bytes($inbox.'/result.json');
        $handoffBytes = self::bytes($inbox.'/witness-handoff.json');
        $result = self::decode($resultBytes);
        $handoff = self::decode($handoffBytes);
        self::require(Qa3316BatchDLifecycle::encode($result) === $resultBytes);
        self::require(Qa3316BatchDLifecycle::encode($handoff) === $handoffBytes);
        $receipt = self::document($inbox.'/revocation.json');
        $probe = self::document($inbox.'/probe.json');
        $observation = self::document($inbox.'/observation.json');
        $evidence = $result['exit_status'] === 0 ? self::document($inbox.'/evidence.json') : null;
        $baseline = $result['exit_status'] === 0 ? self::document($inbox.'/baseline.json') : null;
        $contract = $result['exit_status'] === 0 && is_file($inbox.'/contract.json') ? self::document($inbox.'/contract.json') : null;
        $state = Qa3316BatchDLifecycle::terminalState($receipt, $result, hash('sha256', $resultBytes), $handoff, time(),
            $observation, $evidence, $baseline, $probe, $contract);
        fwrite(STDOUT, $state."\n");
    }

    /** @return list<string> */
    private static function grants(string $path): array
    {
        $bytes = self::bytes($path);
        $grants = self::decode($bytes);
        self::require(array_is_list($grants) && $grants !== []);
        foreach ($grants as $grant) {
            self::require(is_string($grant) && $grant !== '' && strlen($grant) <= 2048);
        }

        return array_values($grants);
    }

    /** @return array<string, mixed> */
    private static function document(string $path): array
    {
        return self::decode(self::bytes($path));
    }

    private static function bytes(string $path): string
    {
        self::require($path !== '' && str_starts_with($path, '/') && ! str_contains($path, "\0") && ! is_link($path));
        $stat = lstat($path);
        self::require($stat !== false && ($stat['mode'] & 0170000) === 0100000 && $stat['nlink'] === 1
            && $stat['size'] > 0 && $stat['size'] <= 16777216);
        $bytes = file_get_contents($path);
        self::require(is_string($bytes) && $bytes !== '');

        return $bytes;
    }

    /** @return array<string, mixed> */
    private static function decode(string $bytes): array
    {
        try {
            $document = json_decode($bytes, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            self::require(false);
        }
        self::require(is_array($document));

        return $document;
    }

    private static function caseNumber(string $value): int
    {
        self::require(preg_match('/\A(?:[1-9]|[1-4][0-9]|5[01])\z/D', $value) === 1);

        return (int) $value;
    }

    private static function attemptNumber(string $value): int
    {
        self::require(preg_match('/\A[0-9]\z/D', $value) === 1);

        return (int) $value;
    }

    /** @param array<string, string> $options @param list<string> $keys */
    private static function need(array $options, array $keys): void
    {
        foreach ($keys as $key) {
            self::require(isset($options[$key]) && $options[$key] !== '');
        }
    }

    private static function uid(string $key): int
    {
        $value = getenv($key);
        self::require(is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/D', $value) === 1);

        return (int) $value;
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D owner CLI refused.');
        }
    }
}

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    fwrite(STDERR, "Refusing: the Batch D owner CLI is a CLI-only tool.\n");
    exit(2);
}

exit(Qa3316BatchDOwnerCli::main(array_values(array_slice($argv, 1))));
