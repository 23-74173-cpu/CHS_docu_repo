<?php

require_once __DIR__.'/qa3316-batch-d.php';
require_once __DIR__.'/qa3316-batch-d-head-custody.php';
require_once __DIR__.'/qa3316-batch-d-owner-token.php';

/**
 * Phase 8.10 E2: owner-only append to the Batch D ledger-head journal.
 *
 * Runs as the configured custody owner (uimqahead), never root or the runner. It verifies an
 * inherited owner-token descriptor, re-reads the existing chain, renders the next canonical
 * line, appends it with O_APPEND and fsync, and writes a write-once digest copy. It never
 * truncates, rewrites or removes a line. The helper runs a runner-context tail check
 * immediately before this command, so access(2)/ACL checks remain authoritative.
 */
final class Qa3316BatchDHeadAppend
{
    public static function main(array $arguments): int
    {
        try {
            $options = self::arguments($arguments);
            $ownerUid = self::uid('UIM_QA_BATCHD_HEAD_OWNER_UID');
            $runnerUid = self::uid('UIM_QA_BATCHD_RUNNER_UID');
            self::require(posix_geteuid() === $ownerUid && posix_geteuid() !== 0 && $ownerUid !== $runnerUid);
            $kind = in_array($options['transition'], ['revoked', 'failed-revoked'], true) ? 'TERMINAL' : 'TRANSITION';
            $token = Qa3316BatchDOwnerToken::read(
                (int) $options['token-fd'], $ownerUid, $options['approval-id'], $options['expires-at'],
                ['kind' => $kind, 'transition' => $options['transition'], 'case' => (int) $options['case'],
                    'attempt' => (int) $options['attempt'], 'schema' => $options['schema'], 'run_uuid' => $options['run-uuid']],
                time(),
            );
            $policy = Qa3316BatchDHeadCustodyPolicy::liveOwner((string) $ownerUid, (string) $runnerUid);
            $tail = Qa3316BatchDHeadCustody::tail($policy, $options['head-dir']);
            $ledgerId = explode(':', $options['head'])[0] ?? '';
            self::require(preg_match('/\A[a-f0-9]{32}\z/D', $ledgerId) === 1 && $options['ledger-id'] === $ledgerId);
            if ($tail === null) {
                self::require((int) $options['sequence'] === 0
                    && $options['previous'] === Qa3316BatchDHeadCustody::GENESIS
                    && $options['from'] === '');
            } else {
                self::require((int) $options['sequence'] === $tail['sequence'] + 1
                    && $options['previous'] === $tail['line_digest']
                    && $options['from'] === $tail['head']
                    && $tail['ledger_id'] === $ledgerId);
            }
            $rendered = Qa3316BatchDHeadCustody::renderLine(
                $ledgerId, (int) $options['sequence'], $options['previous'], $options['from'],
                $options['head'], $options['run-uuid'], $token['approval_id'],
            );
            self::append($policy, $options['head-dir'], $rendered['line']);
            self::writeDigest($options['digest-dir'], $ledgerId, (int) $options['sequence'], $rendered['line_digest'], $options['head'], $token['approval_id']);
            $journal = Qa3316BatchDHeadCustody::inspect($policy, $options['head-dir']);
            $latest = $journal['heads'][count($journal['heads']) - 1] ?? null;
            self::require($journal['valid'] && is_array($latest) && $latest['head'] === $options['head']
                && $latest['sequence'] === (int) $options['sequence']);
            self::emit(['line_digest' => $rendered['line_digest'], 'head' => $options['head'], 'sequence' => (int) $options['sequence']]);

            return 0;
        } catch (Throwable) {
            fwrite(STDERR, "Batch D head append refused: preserve the journal and stop. No retry.\n");

            return 2;
        }
    }

    /** @param list<string> $arguments @return array<string, string> */
    private static function arguments(array $arguments): array
    {
        $values = [];
        foreach ($arguments as $argument) {
            if (preg_match('/\A--(head-dir|digest-dir|ledger-id|sequence|previous|from|head|run-uuid|approval-id|expires-at|transition|case|attempt|schema|token-fd)=(.*)\z/D', $argument, $match) !== 1) {
                throw new InvalidArgumentException('Unknown head-append argument.');
            }
            if (isset($values[$match[1]])) {
                throw new InvalidArgumentException('Duplicate head-append argument.');
            }
            $values[$match[1]] = $match[2];
        }
        foreach (['head-dir', 'digest-dir', 'ledger-id', 'sequence', 'previous', 'from', 'head', 'run-uuid',
            'approval-id', 'expires-at', 'transition', 'case', 'attempt', 'schema', 'token-fd'] as $key) {
            self::require(isset($values[$key]));
        }
        self::require(in_array($values['transition'], ['created', 'granted', 'running', 'ran', 'failed', 'witnessed', 'revoked', 'failed-revoked'], true));
        self::require(preg_match('/\A[0-9]{1,4}\z/D', $values['sequence']) === 1);
        self::require(preg_match('/\A(?:[3-9]|[1-9][0-9]{1,5})\z/D', $values['token-fd']) === 1);
        self::require(str_starts_with($values['head-dir'], '/') && str_starts_with($values['digest-dir'], '/'));
        self::require(! str_contains($values['head-dir'], "\0") && ! str_contains($values['digest-dir'], "\0"));

        return $values;
    }

    private static function append(Qa3316BatchDHeadCustodyPolicy $policy, string $directory, string $line): void
    {
        $path = $directory.'/'.Qa3316BatchDHeadCustody::FILE;
        $before = $policy->lstat($path);
        if ($before === false) {
            $previous = umask(0077);
            try {
                $stream = fopen($path, 'xb');
            } finally {
                umask($previous);
            }
            self::require($stream !== false);
            self::require(chmod($path, 0644));
            fclose($stream);
            $before = $policy->lstat($path);
        }
        self::require(is_array($before) && ($before['mode'] & 0170000) === 0100000 && $before['uid'] === posix_geteuid()
            && ($before['mode'] & 07133) === 0 && $before['nlink'] === 1);
        $stream = @fopen($path, 'ab');
        self::require($stream !== false);
        try {
            $opened = fstat($stream);
            self::require(is_array($opened) && $opened['dev'] === $before['dev'] && $opened['ino'] === $before['ino']);
            self::require(flock($stream, LOCK_EX));
            self::require(fwrite($stream, $line) === strlen($line) && fflush($stream) && fsync($stream));
            flock($stream, LOCK_UN);
        } finally {
            fclose($stream);
        }
        $handle = fopen($directory, 'r');
        self::require($handle !== false);
        try {
            self::require(fsync($handle));
        } finally {
            fclose($handle);
        }
    }

    private static function writeDigest(string $directory, string $ledgerId, int $sequence, string $lineDigest, string $head, string $approvalId): void
    {
        self::require(self::isPrivateDirectory($directory));
        $path = $directory.'/'.$ledgerId.'-'.$sequence.'.json';
        self::require(! file_exists($path) && ! is_link($path));
        $document = ['format' => 'uim-qa3316-batchd-accepted-head-v1', 'ledger_id' => $ledgerId, 'sequence' => $sequence,
            'head' => $head, 'line_digest' => $lineDigest, 'approval_id' => $approvalId, 'accepted_at' => gmdate('Y-m-d\TH:i:s\Z')];
        $bytes = json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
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
        $handle = fopen($directory, 'r');
        self::require($handle !== false);
        try {
            self::require(fsync($handle));
        } finally {
            fclose($handle);
        }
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

    private static function uid(string $key): int
    {
        $value = getenv($key);
        self::require(is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/D', $value) === 1);

        return (int) $value;
    }

    /** @param array<string, mixed> $document */
    private static function emit(array $document): void
    {
        fwrite(STDOUT, json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n");
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D head append refused.');
        }
    }
}

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    fwrite(STDERR, "Refusing: the Batch D head append is a CLI-only owner tool.\n");
    exit(2);
}

exit(Qa3316BatchDHeadAppend::main(array_values(array_slice($argv, 1))));
