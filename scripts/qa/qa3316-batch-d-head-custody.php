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
 * truncate or chmod path at all.
 *
 * Custody model (independent-review finding: C-1 vs same-UID guards). The journal and its
 * directory belong to one explicitly configured owner UID that is neither the runner nor
 * root. The runner only reads: the directory and file must not be group- or world-writable,
 * the runner must not be able to write either (access(2), so ACLs count), and no ancestor may
 * belong to the runner, which could otherwise swap the directory. A runner-owned journal is
 * refused. Creating that owner account and directory is an owner act outside this repository.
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
    public static function assertApprovedHead(Qa3316BatchDHeadCustodyPolicy $custody, string $directory, string $expectedHead, string $runUuid, ?int $now = null): array
    {
        self::assertRunUuid($runUuid);
        $journal = self::read($custody, $directory);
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
     * Read-only tail for the owner append path. An absent or empty journal is the only case
     * that returns null; a malformed journal still refuses.
     *
     * @return array{format: string, ledger_id: string, sequence: int, previous: string, head: string, from: string, run_uuid: string, approval_id: string, approved_at: string, line_digest: string}|null
     */
    public static function tail(Qa3316BatchDHeadCustodyPolicy $custody, string $directory): ?array
    {
        self::assertCustodyDirectory($custody, $directory);
        $path = $directory.'/'.self::FILE;
        $stat = $custody->lstat($path);
        if ($stat === false) {
            return null;
        }
        self::require(($stat['mode'] & 0170000) === 0100000 && $stat['nlink'] === 1);
        self::require($stat['uid'] === $custody->ownerUid && ($stat['mode'] & 07133) === 0);
        self::require($stat['size'] <= self::MAX_BYTES && ! $custody->writable($path));
        if ($stat['size'] === 0) {
            return null;
        }
        $journal = self::read($custody, $directory);

        return $journal['lines'][count($journal['lines']) - 1];
    }

    /**
     * Read-only inspection for the owner and reviewers. Never accepts, appends or repairs.
     *
     * @return array{ledger_id: ?string, heads: list<array{sequence: int, head: string, run_uuid: string, approval_id: string, approved_at: string}>, valid: bool}
     */
    public static function inspect(Qa3316BatchDHeadCustodyPolicy $custody, string $directory): array
    {
        try {
            $journal = self::read($custody, $directory);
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
    private static function read(Qa3316BatchDHeadCustodyPolicy $custody, string $directory): array
    {
        self::assertCustodyDirectory($custody, $directory);
        $path = $directory.'/'.self::FILE;
        $checked = self::assertCustodyFile($custody, $path);
        $stream = fopen($path, 'rb');
        self::require($stream !== false);
        $bytes = '';
        try {
            // The opened file must be the one whose ownership was checked, not a replacement.
            $opened = fstat($stream);
            self::require($opened !== false && $opened['ino'] === $checked['ino'] && $opened['dev'] === $checked['dev']);
            self::require($opened['size'] > 0 && $opened['size'] <= self::MAX_BYTES);
            $bytes = (string) stream_get_contents($stream, self::MAX_BYTES + 1);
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

    private static function assertCustodyDirectory(Qa3316BatchDHeadCustodyPolicy $custody, string $directory): void
    {
        self::require(str_starts_with($directory, '/') && $directory !== '/' && ! str_contains($directory, "\0"));
        self::require(realpath($directory) === $directory);
        $root = dirname(__DIR__, 2);
        self::require($directory !== $root && ! str_starts_with($directory, $root.'/'));
        foreach (self::VOLATILE as $prefix) {
            self::require(! str_starts_with($directory.'/', $prefix));
        }
        $path = '';
        foreach (array_slice(explode('/', $directory), 1) as $part) {
            $path .= '/'.$part;
            $info = $custody->lstat($path);
            // Ancestors: root or the owner only. A runner-owned ancestor could rename the
            // custody directory away and put its own in place.
            self::require($info !== false && ($info['mode'] & 0170000) === 0040000);
            self::require(in_array($info['uid'], [0, $custody->ownerUid], true));
            self::require(($info['mode'] & 0022) === 0 || ($info['uid'] === 0 && ($info['mode'] & 01000) !== 0));
        }
        $stat = $custody->lstat($directory);
        self::require($stat !== false && ($stat['mode'] & 0170000) === 0040000);
        self::require($stat['uid'] === $custody->ownerUid && ($stat['mode'] & 07022) === 0);
        self::require(! $custody->writable($directory));
    }

    /** @return array<string, int> */
    private static function assertCustodyFile(Qa3316BatchDHeadCustodyPolicy $custody, string $path): array
    {
        $stat = $custody->lstat($path);
        // A regular file (never a symlink), one link, the owner's, read-only for the runner.
        self::require($stat !== false && ($stat['mode'] & 0170000) === 0100000 && $stat['nlink'] === 1);
        self::require($stat['uid'] === $custody->ownerUid && ($stat['mode'] & 07133) === 0);
        self::require($stat['size'] > 0 && $stat['size'] <= self::MAX_BYTES);
        self::require(! $custody->writable($path));

        return $stat;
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

/**
 * The configured custody owner and the metadata source the validator trusts. live() reads
 * real metadata and the real runner UID; synthetic() exists only for offline review tests and
 * is never called by the wrapper, runner or arming path (source-contract tested).
 */
final class Qa3316BatchDHeadCustodyPolicy
{
    /** @param Closure(string): (array<string, int>|false) $lstat @param Closure(string): bool $writable */
    private function __construct(
        public readonly int $ownerUid,
        public readonly int $runnerUid,
        private readonly Closure $lstat,
        private readonly Closure $writable,
    ) {
        // An explicit owner that is neither the runner nor root: same-UID custody is refused.
        if ($ownerUid < 1 || $runnerUid < 1 || $ownerUid === $runnerUid) {
            throw new RuntimeException('Batch D head custody refused: the owner UID must be configured, non-root and different from the runner.');
        }
    }

    /** @param string $configuredOwnerUid the decimal UID from UIM_QA_BATCHD_HEAD_OWNER_UID */
    public static function live(string $configuredOwnerUid): self
    {
        if (preg_match('/\A[1-9][0-9]{0,9}\z/D', $configuredOwnerUid) !== 1) {
            throw new RuntimeException('Batch D head custody refused: the owner UID is not configured.');
        }

        return new self((int) $configuredOwnerUid, posix_getuid(), static function (string $path): array|false {
            clearstatcache(true, $path);

            return file_exists($path) || is_link($path) ? lstat($path) : false;
        }, static fn (string $path): bool => is_writable($path));
    }

    /** Offline review only: synthetic ownership metadata over real files. */
    public static function synthetic(int $ownerUid, int $runnerUid, Closure $lstat, Closure $writable): self
    {
        return new self($ownerUid, $runnerUid, $lstat, $writable);
    }

    /**
     * Owner-process policy: real metadata, explicit runner UID. The owner process cannot use
     * is_writable() as the runner, so the writable closure is a conservative mode-bit check.
     * The helper additionally runs Qa3316BatchDHeadCustody::tail() as the runner immediately
     * before an append; that path uses live() and access(2), so ACLs are still enforced.
     */
    public static function liveOwner(string $configuredOwnerUid, string $configuredRunnerUid): self
    {
        if (preg_match('/\A[1-9][0-9]{0,9}\z/D', $configuredOwnerUid) !== 1
            || preg_match('/\A[1-9][0-9]{0,9}\z/D', $configuredRunnerUid) !== 1) {
            throw new RuntimeException('Batch D head custody refused: the owner and runner UIDs are not configured.');
        }
        $runnerUid = (int) $configuredRunnerUid;

        return new self((int) $configuredOwnerUid, $runnerUid, static function (string $path): array|false {
            clearstatcache(true, $path);

            return file_exists($path) || is_link($path) ? lstat($path) : false;
        }, static function (string $path) use ($runnerUid): bool {
            $stat = @lstat($path);
            if ($stat === false) {
                return false;
            }
            $mode = $stat['mode'] & 0777;
            if ($stat['uid'] === $runnerUid) {
                return ($mode & 0200) !== 0;
            }
            // Conservative: group/world write bits are refused even if the runner is not in
            // that group. ACL grants are checked by the runner-context tail preflight.
            return ($mode & 0022) !== 0;
        });
    }

    /** @return array<string, int>|false */
    public function lstat(string $path): array|false
    {
        return ($this->lstat)($path);
    }

    public function writable(string $path): bool
    {
        return ($this->writable)($path) === true;
    }
}
