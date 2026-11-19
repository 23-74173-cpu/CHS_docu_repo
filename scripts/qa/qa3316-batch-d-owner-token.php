<?php

require_once __DIR__.'/qa3316-batch-d.php';

/**
 * Phase 8.10 E2: owner-issued single-use tokens for the Batch D owner execution helper.
 *
 * The helper runs as the owner (root or the configured custody owner), writes one token file
 * per approval in the owner-only private directory, and passes the opened file descriptor to
 * a runner-side process. The runner-side process can prove the token came from the owner by
 * checking the descriptor's owner UID and mode; it cannot create such a file itself.
 *
 * This class only reads an already-open descriptor. It never creates, approves or consumes a
 * token, never connects to a database and has no standalone entry point.
 */
final class Qa3316BatchDOwnerToken
{
    public const FORMAT = 'uim-qa3316-batchd-owner-token-v1';

    public const KEYS = ['format', 'approval_id', 'kind', 'case', 'attempt', 'schema', 'transition', 'run_uuid',
        'source_sha256', 'owner_uid', 'issued_at', 'expires_at', 'nonce', 'authorization'];

    public const KINDS = ['STATE_INIT', 'CASE', 'TRANSITION', 'BASELINE', 'CONTRACT', 'WITNESS', 'PROBE', 'OBSERVE', 'TERMINAL'];

    public const TRANSITIONS = ['initialize', 'created', 'granted', 'running', 'ran', 'failed', 'witnessed',
        'revoked', 'failed-revoked', 'baseline', 'contract', 'collect', 'probe', 'observe', 'terminal'];

    public const MAX_BYTES = 8192;

    /**
     * Read and verify one token from an inherited descriptor.
     *
     * @param  array<string, mixed>  $expect  kind/transition/case/attempt/schema/run_uuid/source_sha256
     * @return array<string, mixed>
     */
    public static function read(int $fd, int $ownerUid, string $approvalId, string $expiresAt, array $expect, int $now): array
    {
        self::require($fd >= 3 && $ownerUid >= 1 && $ownerUid !== 0);
        $stream = @fopen('php://fd/'.$fd, 'rb');
        self::require($stream !== false);
        try {
            $stat = fstat($stream);
            self::require(is_array($stat) && ($stat['mode'] & 0170000) === 0100000 && $stat['nlink'] === 1);
            self::require($stat['uid'] === $ownerUid && ($stat['mode'] & 0777) === 0600);
            self::require($stat['size'] > 0 && $stat['size'] <= self::MAX_BYTES);
            $bytes = stream_get_contents($stream, self::MAX_BYTES + 1);
        } finally {
            fclose($stream);
        }
        self::require(is_string($bytes) && strlen($bytes) <= self::MAX_BYTES);
        try {
            $token = json_decode($bytes, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            self::require(false);
        }
        self::require(is_array($token) && array_keys($token) === self::KEYS);
        self::require($token['format'] === self::FORMAT);
        self::require(is_string($token['approval_id']) && hash_equals($approvalId, $token['approval_id'])
            && preg_match('/\A[a-zA-Z0-9_-]{8,80}\z/D', $token['approval_id']) === 1);
        self::require(is_string($token['expires_at']) && hash_equals($expiresAt, $token['expires_at']));
        self::require(is_string($token['kind']) && in_array($token['kind'], self::KINDS, true));
        self::require(is_string($token['transition']) && in_array($token['transition'], self::TRANSITIONS, true));
        self::require(is_int($token['case']) && is_int($token['attempt']) && is_int($token['owner_uid']) && $token['owner_uid'] === $ownerUid);
        self::require(is_string($token['schema']) && is_string($token['run_uuid']) && is_string($token['source_sha256']));
        self::require(is_string($token['authorization']) && preg_match('/\A[A-Za-z0-9._:-]{8,120}\z/D', $token['authorization']) === 1);
        self::require(is_string($token['nonce']) && preg_match('/\A[a-f0-9]{32}\z/D', $token['nonce']) === 1);
        $issued = self::utc($token['issued_at']);
        $expiry = self::utc($token['expires_at']);
        self::require($issued <= $now + 60 && $expiry > $now && $expiry <= $issued + 3600);
        if ($token['kind'] === 'STATE_INIT') {
            self::require($token['case'] === 0 && $token['attempt'] === 0 && $token['schema'] === '' && $token['run_uuid'] === '');
            self::require($token['transition'] === 'initialize');
        } else {
            self::require($token['case'] >= 1 && $token['case'] <= Qa3316BatchD::CASES);
            self::require($token['attempt'] >= 0 && $token['attempt'] <= Qa3316BatchD::MAX_ATTEMPT);
            self::require($token['schema'] === Qa3316BatchD::schemaFor($token['case'], $token['attempt']));
            self::require(preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D', $token['run_uuid']) === 1);
        }
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $token['source_sha256']) === 1);
        foreach ($expect as $key => $value) {
            self::require(array_key_exists($key, $token) && $token[$key] === $value);
        }

        return $token;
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
            throw new RuntimeException('Batch D owner token refused: stop and preserve the run.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Batch D owner tokens have no entry point: preparation only.\n");
    exit(2);
}
