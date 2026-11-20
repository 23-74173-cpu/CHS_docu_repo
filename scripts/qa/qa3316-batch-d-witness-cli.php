<?php

require_once __DIR__.'/qa3316-batch-d.php';
require_once __DIR__.'/qa3316-batch-d-lifecycle.php';
require_once __DIR__.'/qa3316-batch-d-witness.php';
require_once __DIR__.'/qa3316-batch-d-owner-token.php';

/**
 * Phase 8.10 E2: owner-window witness collection, post-revoke probe and observation.
 *
 * Runs as the custody owner (uimqahead), never root or the runner. It reads a write-once
 * private handoff containing the two database credentials, opens exactly one PDO session
 * for the selected role, calls the reviewed Qa3316BatchDWitness adapter, and writes one
 * write-once document into the owner inbox. It never prints a credential, never writes into
 * the runner runtime, and never approves its own output; the owner helper validates the
 * document before any journal transition.
 */
final class Qa3316BatchDWitnessCli
{
    private const HANDOFF_KEYS = ['format', 'case', 'attempt', 'schema', 'run_uuid', 'source_sha256', 'approval_id',
        'expires_at', 'witness_username', 'witness_password', 'runner_username', 'runner_password',
        'result', 'witness_handoff', 'baseline', 'contract', 'at'];

    public const HANDOFF_FORMAT = 'uim-qa3316-batchd-witness-window-v1';

    public static function main(array $arguments): int
    {
        try {
            $options = self::arguments($arguments);
            $ownerUid = self::uid('UIM_QA_BATCHD_HEAD_OWNER_UID');
            self::require(posix_geteuid() === $ownerUid && $ownerUid !== 0);
            self::require(self::isPrivateDirectory($options['inbox']));
            $token = Qa3316BatchDOwnerToken::read(
                (int) $options['token-fd'], $ownerUid, $options['approval-id'], $options['expires-at'],
                ['kind' => self::kind($options['mode']), 'transition' => $options['mode'], 'case' => (int) $options['case'],
                    'attempt' => (int) $options['attempt'], 'schema' => $options['schema'], 'run_uuid' => $options['run-uuid'],
                    'source_sha256' => $options['source-sha256']],
                time(),
            );
            $handoff = self::handoff($options['handoff-file'], $ownerUid, $options, $token);
            self::clearRunnerEnvironment();
            $resultBytes = self::readDocument($handoff['result'], $ownerUid);
            $handoffBytes = self::readDocument($handoff['witness_handoff'], $ownerUid);
            $baselineBytes = self::readDocument($handoff['baseline'], $ownerUid);
            $contractBytes = $handoff['contract'] === null ? null : self::readDocument($handoff['contract'], $ownerUid);
            $result = self::decode($resultBytes);
            $witnessHandoff = self::decode($handoffBytes);
            $baseline = self::decode($baselineBytes);
            $contract = $contractBytes === null ? null : self::decode($contractBytes);
            $resultSha = hash('sha256', $resultBytes);
            $now = self::utc($handoff['at']);
            Qa3316BatchDLifecycle::assertResult($result, ['case' => $handoff['case'], 'attempt' => $handoff['attempt'],
                'schema' => $handoff['schema'], 'run_uuid' => $handoff['run_uuid']], $handoff['source_sha256'],
                $result['head_before'], $now);
            Qa3316BatchDLifecycle::assertWitnessHandoff($witnessHandoff, $result, $resultSha, $now);
            self::require(hash_equals($resultSha, $witnessHandoff['result_sha256']));
            $pdo = self::pdo($handoff, $options['mode']);
            $query = Qa3316BatchDWitness::pdoQuery($pdo);
            $document = match ($options['mode']) {
                'collect' => Qa3316BatchDWitness::collect($query, $result, $resultSha, $witnessHandoff, $baseline, $handoff['at'], $contract),
                'probe' => Qa3316BatchDWitness::probeRunner($query, $result, $resultSha, $witnessHandoff, $handoff['at']),
                'observe' => self::observe($query, $options, $handoff, $result, $resultSha, $witnessHandoff),
                default => throw new RuntimeException('Unsupported witness mode.'),
            };
            $status = $document['status'] ?? null;
            self::require(is_string($status) && in_array($status, ['complete', 'mismatch', 'incomplete'], true));
            self::write($options['inbox'], $options['out'], Qa3316BatchDWitness::encode($document), $ownerUid);
            fwrite(STDOUT, json_encode(['status' => $status, 'findings' => count($document['findings'] ?? []), 'mode' => $options['mode']], JSON_THROW_ON_ERROR)."\n");

            return $status === 'complete' ? 0 : 3;
        } catch (Throwable) {
            fwrite(STDERR, "Batch D witness operation refused or incomplete: preserve the inbox and stop. No retry.\n");

            return 2;
        }
    }

    /** @param list<string> $arguments @return array<string, string> */
    private static function arguments(array $arguments): array
    {
        $values = [];
        foreach ($arguments as $argument) {
            if (preg_match('/\A--(mode|inbox|out|handoff-file|token-fd|case|attempt|schema|run-uuid|approval-id|expires-at|source-sha256|evidence|probe|revocation)=(.*)\z/D', $argument, $match) !== 1) {
                throw new InvalidArgumentException('Unknown witness argument.');
            }
            if (isset($values[$match[1]])) {
                throw new InvalidArgumentException('Duplicate witness argument.');
            }
            $values[$match[1]] = $match[2];
        }
        foreach (['mode', 'inbox', 'out', 'handoff-file', 'token-fd', 'case', 'attempt', 'schema', 'run-uuid', 'approval-id', 'expires-at', 'source-sha256'] as $key) {
            self::require(isset($values[$key]) && $values[$key] !== '');
        }
        self::require(in_array($values['mode'], ['collect', 'probe', 'observe'], true));
        if ($values['mode'] === 'observe') {
            foreach (['probe', 'revocation'] as $key) {
                self::require(isset($values[$key]) && $values[$key] !== '');
            }
        }
        self::require(str_starts_with($values['inbox'], '/') && str_starts_with($values['out'], $values['inbox'].'/')
            && ! str_contains($values['inbox'], "\0") && ! str_contains($values['out'], "\0"));
        self::require(preg_match('/\A(?:[3-9]|[1-9][0-9]{1,5})\z/D', $values['token-fd']) === 1);
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $values['source-sha256']) === 1);

        return $values;
    }

    /** @param array<string, mixed> $token @return array<string, mixed> */
    private static function handoff(string $path, int $ownerUid, array $options, array $token): array
    {
        $stat = self::privateFile($path, $ownerUid);
        $handoff = self::decode(file_get_contents($path));
        self::require(array_keys($handoff) === self::HANDOFF_KEYS && $handoff['format'] === self::HANDOFF_FORMAT);
        self::require($handoff['case'] === (int) $options['case'] && $handoff['attempt'] === (int) $options['attempt']
            && $handoff['schema'] === $options['schema'] && $handoff['run_uuid'] === $options['run-uuid']
            && $handoff['source_sha256'] === $options['source-sha256'] && $handoff['approval_id'] === $options['approval-id']
            && $handoff['expires_at'] === $options['expires-at'] && $handoff['approval_id'] === $token['approval_id']);
        self::require($stat['size'] > 0 && $stat['size'] <= 32768);
        self::require(is_string($handoff['witness_username']) && $handoff['witness_username'] === Qa3316BatchD::WITNESS);
        self::require(is_string($handoff['runner_username']) && $handoff['runner_username'] === Qa3316BatchD::RUNNER);
        foreach (['witness_password', 'runner_password'] as $key) {
            self::require(is_string($handoff[$key]) && preg_match('/\A[a-f0-9]{64}\z/D', $handoff[$key]) === 1);
        }
        foreach (['result', 'witness_handoff', 'baseline'] as $key) {
            self::require(is_string($handoff[$key]) && str_starts_with($handoff[$key], $options['inbox'].'/') && ! is_link($handoff[$key]));
        }
        self::require($handoff['contract'] === null || (is_string($handoff['contract']) && str_starts_with($handoff['contract'], $options['inbox'].'/') && ! is_link($handoff['contract'])));
        self::require(is_string($handoff['at']) && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z\z/D', $handoff['at']) === 1);

        return $handoff;
    }

    private static function pdo(array $handoff, string $mode): PDO
    {
        $username = $mode === 'probe' ? $handoff['runner_username'] : $handoff['witness_username'];
        $password = $mode === 'probe' ? $handoff['runner_password'] : $handoff['witness_password'];
        $database = $mode === 'probe' ? '' : ';dbname='.$handoff['schema'];

        return new PDO('mysql:host='.Qa3316BatchD::HOST.';port='.Qa3316BatchD::PORT.$database.';charset=utf8mb4',
            $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5, PDO::ATTR_STRINGIFY_FETCHES => false]);
    }

    /** @return array<string, mixed> */
    private static function observe(Closure $query, array $options, array $handoff, array $result, string $resultSha, array $witnessHandoff): array
    {
        $ownerUid = (int) getenv('UIM_QA_BATCHD_HEAD_OWNER_UID');
        $probeBytes = self::readDocument($options['probe'], $ownerUid);
        $revocationBytes = self::readDocument($options['revocation'], $ownerUid);
        $baseline = self::decode(self::readDocument($handoff['baseline'], $ownerUid));
        $contract = $handoff['contract'] === null ? null : self::decode(self::readDocument($handoff['contract'], $ownerUid));
        $evidenceBytes = isset($options['evidence']) ? self::readDocument($options['evidence'], $ownerUid) : null;
        $evidence = $evidenceBytes === null ? null : self::decode($evidenceBytes);
        $probe = self::decode($probeBytes);
        $revocation = self::decode($revocationBytes);
        $now = self::utc($handoff['at']);
        self::require(($evidence === null) === ($result['exit_status'] !== 0));
        if ($evidence !== null) {
            Qa3316BatchDWitness::assertEvidence($evidence, $result, $resultSha, $witnessHandoff, $baseline, $now, $contract);
        }
        Qa3316BatchDWitness::assertProbe($probe, $result, $resultSha, $witnessHandoff, $revocation, $now);
        $observation = Qa3316BatchDWitness::observe($query, $result, $resultSha, $witnessHandoff,
            $evidenceBytes === null ? null : hash('sha256', $evidenceBytes), hash('sha256', $probeBytes), $handoff['at']);
        Qa3316BatchDWitness::assertObservation($observation, $result, $resultSha, $witnessHandoff, $evidence, $revocation, $probe, $now);

        return $observation;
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

    private static function readDocument(string $path, int $ownerUid): string
    {
        self::privateFile($path, $ownerUid);
        $bytes = file_get_contents($path);
        self::require(is_string($bytes) && $bytes !== '' && strlen($bytes) <= 16777216);

        return $bytes;
    }

    /** @return array<string, mixed> */
    private static function privateFile(string $path, int $ownerUid): array
    {
        self::require(str_starts_with($path, '/') && ! str_contains($path, "\0") && ! is_link($path));
        $stat = lstat($path);
        self::require($stat !== false && ($stat['mode'] & 0170000) === 0100000 && $stat['nlink'] === 1
            && $stat['uid'] === $ownerUid && ($stat['mode'] & 0777) === 0600);

        return $stat;
    }

    private static function isPrivateDirectory(string $directory): bool
    {
        clearstatcache(true, $directory);
        if (! str_starts_with($directory, '/') || $directory === '/' || str_contains($directory, "\0") || is_link($directory)
            || realpath($directory) !== $directory || ! is_dir($directory)) {
            return false;
        }
        $stat = lstat($directory);

        return $stat !== false && $stat['uid'] === posix_geteuid() && ($stat['mode'] & 0777) === 0700;
    }

    private static function write(string $directory, string $path, string $bytes, int $ownerUid): void
    {
        self::require(self::isPrivateDirectory($directory) && str_starts_with($path, $directory.'/') && ! file_exists($path) && ! is_link($path));
        $previous = umask(0077);
        try {
            $stream = fopen($path, 'x');
        } finally {
            umask($previous);
        }
        self::require($stream !== false);
        try {
            self::require(chmod($path, 0600) && fwrite($stream, $bytes) === strlen($bytes) && fflush($stream) && fsync($stream));
        } finally {
            fclose($stream);
        }
        $stat = lstat($path);
        self::require($stat !== false && $stat['uid'] === $ownerUid && ($stat['mode'] & 0777) === 0600 && $stat['nlink'] === 1);
        $handle = fopen($directory, 'r');
        self::require($handle !== false);
        try {
            self::require(fsync($handle));
        } finally {
            fclose($handle);
        }
    }

    private static function clearRunnerEnvironment(): void
    {
        foreach (['DB_USERNAME', 'DB_PASSWORD', 'UIM_QA_LOCK_FD', 'UIM_QA_INSTANCE_LOCK_FD', 'UIM_QA_BATCHD_APPROVAL_ID', 'UIM_QA_BATCHD_APP_KEY'] as $key) {
            putenv($key);
        }
        self::require(in_array(getenv('DB_USERNAME'), [false, ''], true));
    }

    private static function kind(string $mode): string
    {
        return match ($mode) {
            'collect' => 'WITNESS',
            'probe' => 'PROBE',
            'observe' => 'OBSERVE',
            default => throw new RuntimeException('Unsupported witness mode.'),
        };
    }

    private static function utc(string $value): int
    {
        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new DateTimeZone('UTC'));
        self::require($time !== false && $time->format('Y-m-d\TH:i:s\Z') === $value);

        return $time->getTimestamp();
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
            throw new RuntimeException('Batch D witness CLI refused.');
        }
    }
}

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    fwrite(STDERR, "Refusing: the Batch D witness CLI is a CLI-only owner tool.\n");
    exit(2);
}

exit(Qa3316BatchDWitnessCli::main(array_values(array_slice($argv, 1))));
