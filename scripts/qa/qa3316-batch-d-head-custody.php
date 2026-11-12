<?php

/**
 * Phase 8.10 R3-02: trusted Batch D ledger-head custody. PREPARATION ONLY, READ-ONLY.
 *
 * Qa3316BatchDState refuses a missing, corrupted, rolled-back or re-initialized ledger, but
 * its `open()`/`inspect()` take the head from the caller. Until now the runner supplied that
 * head from its own private launch file, so a compromised or mistaken runner could accept a
 * head it had itself just written.
 *
 * This class separates the two: the ledger stays in the runner-writable state directory, and
 * every accepted head must appear as the last line of an owner-maintained append-only journal
 * in a separate directory. The journal is opened read-only here; this class has no write,
 * truncate or chmod path at all. The owner's custody procedure keeps the directory without
 * owner-write permission (0500) except while deliberately appending one transition, so no
 * runner step can add, replace or re-order a head.
 *
 * Residual (documented, not solved here): the operator account itself can still chmod and
 * append. True separation needs a different OS account or removable medium, which is left as
 * an owner integration (Q-10). Detection of that act depends on the owner's independent copy
 * of the last accepted line.
 *
 * No entry point, no database, no Docker, no network.
 */
final class Qa3316BatchDHeadCustody
{
    public const FORMAT = 'uim-qa3316-batchd-head-v1';

    public const FILE = 'heads.jsonl';

    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    public const KEYS = ['format', 'ledger_id', 'sequence', 'previous', 'head', 'from', 'run_uuid', 'approval_id', 'approved_at', 'line_digest'];

    public const MAX_BYTES = 262144;

    public const MAX_LINES = 512;

    /** Filesystem locations that a reboot or cleanup removes: never a home for custody. */
    public const VOLATILE = ['/tmp/', '/var/tmp/', '/dev/shm/', '/run/', '/proc/', '/sys/'];

    /**
     * The only check the arming path needs: the head this run intends to open is the last
     * transition the owner approved for exactly this run.
     *
     * @return array{ledger_id: string, head: string, transitions: int}
     */
    public static function assertApprovedHead(string $directory, string $expectedHead, string $runUuid, ?int $now = null): array
    {
        self::assertRunUuid($runUuid);
        $journal = self::read($directory);
        self::require($journal['lines'] !== []);
        $latest = $journal['lines'][count($journal['lines']) - 1];
        self::require(hash_equals($latest['head'], $expectedHead));
        self::require(hash_equals($latest['run_uuid'], $runUuid));
        self::require($latest['ledger_id'] === self::ledgerIdOf($expectedHead));
        if ($now !== null) {
            $approved = self::utc($latest['approved_at']);
            // An approval for a future window is refused; a stale head is a recovery decision.
            self::require($approved <= $now + 3600);
        }

        return ['ledger_id' => $latest['ledger_id'], 'head' => $latest['head'], 'transitions' => count($journal['lines'])];
    }

    /**
     * Read-only inspection for the owner and reviewers. Never accepts, appends or repairs.
     *
     * @return array{ledger_id: ?string, heads: list<array{sequence: int, head: string, run_uuid: string, approval_id: string, approved_at: string}>, valid: bool}
     */
    public static function inspect(string $directory): array
    {
        try {
            $journal = self::read($directory);
        } catch (Throwable) {
            return ['ledger_id' => null, 'heads' => [], 'valid' => false];
        }
        $heads = [];
        foreach ($journal['lines'] as $line) {
            $heads[] = ['sequence' => $line['sequence'], 'head' => $line['head'], 'run_uuid' => $line['run_uuid'],
                'approval_id' => $line['approval_id'], 'approved_at' => $line['approved_at']];
        }

        return ['ledger_id' => $journal['lines'][0]['ledger_id'] ?? null, 'heads' => $heads, 'valid' => true];
    }

    /**
     * Canonical bytes for one owner-approved transition. Pure: it writes nothing, and the
     * owner appends the result by hand (procedure: docs/phase8-10-batch-d-head-custody.md).
     *
     * @return array{line: string, line_digest: string}
     */
    public static function renderLine(string $ledgerId, int $sequence, string $previous, string $from, string $head, string $runUuid, string $approvalId): array
    {
        self::assertLedgerId($ledgerId);
        self::assertRunUuid($runUuid);
        self::assertApprovalId($approvalId);
        self::assertDigest($previous);
        self::require($sequence >= 0);
        self::require($from === '' || self::isHead($from));
        self::require(self::isHead($head) && self::ledgerIdOf($head) === $ledgerId);
        $line = ['format' => self::FORMAT, 'ledger_id' => $ledgerId, 'sequence' => $sequence, 'previous' => $previous,
            'head' => $head, 'from' => $from, 'run_uuid' => $runUuid, 'approval_id' => $approvalId,
            'approved_at' => gmdate('Y-m-d\TH:i:s\Z')];
        $line['line_digest'] = self::digest($line);

        return ['line' => self::encode($line)."\n", 'line_digest' => $line['line_digest']];
    }

    public static function digest(array $line): string
    {
        unset($line['line_digest']);
        self::require(array_keys($line) === array_slice(self::KEYS, 0, -1));

        return hash('sha256', self::FORMAT."\n".self::encode($line));
    }

    /**
     * @return array{lines: list<array{format: string, ledger_id: string, sequence: int, previous: string, head: string, from: string, run_uuid: string, approval_id: string, approved_at: string, line_digest: string}>}
     */
    private static function read(string $directory): array
    {
        self::assertPrivateDirectory($directory);
        $path = $directory.'/'.self::FILE;
        self::assertPrivateFile($path);
        $size = filesize($path);
        self::require(is_int($size) && $size > 0 && $size <= self::MAX_BYTES);
        $stream = fopen($path, 'rb');
        self::require($stream !== false);
        $bytes = '';
        try {
            $bytes = (string) stream_get_contents($stream);
            $meta = stream_get_meta_data($stream);
            self::require(($meta['mode'] ?? '') === 'rb');
        } finally {
            fclose($stream);
        }
        self::require($bytes !== '' && str_ends_with($bytes, "\n") && substr_count($bytes, "\n") <= self::MAX_LINES);
        $lines = [];
        $ledgerId = null;
        $previous = self::GENESIS;
        $approvals = [];
        $lastGeneration = -1;
        $lastApproved = '';
        foreach (explode("\n", substr($bytes, 0, -1)) as $index => $encoded) {
            self::require($encoded !== '');
            $line = json_decode($encoded, true, 16, JSON_THROW_ON_ERROR);
            self::require(is_array($line) && array_keys($line) === self::KEYS);
            self::require($encoded === self::encode($line));
            self::require($line['format'] === self::FORMAT);
            self::assertLedgerId($line['ledger_id']);
            $ledgerId ??= $line['ledger_id'];
            self::require($line['ledger_id'] === $ledgerId, 'conflicting ledger identities');
            self::require($line['sequence'] === $index, 'conflicting or missing transitions');
            self::require($line['previous'] === $previous, 'broken head chain');
            self::require(hash_equals($line['line_digest'], self::digest($line)));
            self::require(self::isHead($line['head']) && self::ledgerIdOf($line['head']) === $ledgerId);
            self::require($line['from'] === ($index === 0 ? '' : $lines[$index - 1]['head']), 'unlinked transition');
            $generation = self::generationOf($line['head']);
            self::require($generation > $lastGeneration, 'rolled back or repeated head');
            $lastGeneration = $generation;
            self::assertRunUuid($line['run_uuid']);
            self::assertApprovalId($line['approval_id']);
            self::require(! isset($approvals[$line['approval_id']]), 'reused transition approval');
            $approvals[$line['approval_id']] = true;
            $approved = self::utc($line['approved_at']);
            self::require($lastApproved === '' || $approved >= self::utc($lastApproved), 'transitions out of order');
            $lastApproved = $line['approved_at'];
            $previous = $line['line_digest'];
            $lines[] = $line;
        }
        self::require($lines !== []);

        return ['lines' => $lines];
    }

    private static function assertPrivateDirectory(string $directory): void
    {
        self::require(str_starts_with($directory, '/') && $directory !== '/' && ! str_contains($directory, "\0"));
        self::require(realpath($directory) === $directory && is_dir($directory) && ! is_link($directory));
        $root = dirname(__DIR__, 2);
        self::require($directory !== $root && ! str_starts_with($directory, $root.'/'));
        foreach (self::VOLATILE as $prefix) {
            self::require(! str_starts_with($directory.'/', $prefix));
        }
        $path = '';
        foreach (array_slice(explode('/', $directory), 1) as $part) {
            $path .= '/'.$part;
            $info = lstat($path);
            self::require($info !== false && ! is_link($path) && is_dir($path));
            self::require(in_array($info['uid'], [0, posix_getuid()], true));
            self::require(($info['mode'] & 0022) === 0 || ($info['uid'] === 0 && ($info['mode'] & 01000) !== 0));
        }
        $stat = lstat($directory);
        self::require($stat !== false && $stat['uid'] === posix_getuid());
        // 0500 is the custody mode: the runner cannot append. 0700 is only for the owner's
        // append step, and the class never writes either way.
        self::require(in_array($stat['mode'] & 0777, [0500, 0700], true));
    }

    private static function assertPrivateFile(string $path): void
    {
        clearstatcache(true, $path);
        self::require(! is_link($path) && is_file($path));
        $stat = lstat($path);
        self::require($stat !== false);
        self::require($stat['uid'] === posix_getuid() && $stat['nlink'] === 1);
        self::require(in_array($stat['mode'] & 0777, [0400, 0600], true));
    }

    private static function encode(array $line): string
    {
        return json_encode($line, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    private static function isHead(string $head): bool
    {
        return preg_match('/\A[a-f0-9]{32}:[0-9]{1,9}:[a-f0-9]{64}\z/D', $head) === 1;
    }

    private static function ledgerIdOf(string $head): string
    {
        self::require(self::isHead($head));

        return explode(':', $head)[0];
    }

    private static function generationOf(string $head): int
    {
        self::require(self::isHead($head));

        return (int) explode(':', $head)[1];
    }

    private static function assertLedgerId(string $id): void
    {
        self::require(preg_match('/\A[a-f0-9]{32}\z/D', $id) === 1);
    }

    private static function assertDigest(string $digest): void
    {
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $digest) === 1);
    }

    private static function assertRunUuid(mixed $uuid): void
    {
        self::require(is_string($uuid) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D', $uuid) === 1);
    }

    private static function assertApprovalId(mixed $id): void
    {
        self::require(is_string($id) && preg_match('/\A[a-zA-Z0-9_-]{8,80}\z/D', $id) === 1);
    }

    private static function utc(string $value): int
    {
        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new DateTimeZone('UTC'));
        self::require($time !== false && $time->format('Y-m-d\TH:i:s\Z') === $value);

        return $time->getTimestamp();
    }

    private static function require(bool $condition, string $message = 'Batch D head custody refused. Stop and preserve the head journal.'): void
    {
        if (! $condition) {
            throw new RuntimeException($message);
        }
    }
}
