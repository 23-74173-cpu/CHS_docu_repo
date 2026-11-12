<?php

require_once __DIR__.'/qa3316-batch-d.php';

/**
 * Phase 8.10 F2-02: fail-closed persistent Batch D case state. PREPARATION ONLY.
 *
 * A hash-chained JSON ledger in a private 0700 directory outside the checkout, written
 * atomically (exclusive temp file, fsync, rename, directory fsync) under an exclusive,
 * non-blocking lock held for the object's lifetime. Every load verifies the digest and must
 * match the head (ledger id, generation, digest) that the owner recorded from the previous
 * write, so a missing, corrupted, rolled-back, re-initialized or concurrently changed ledger
 * refuses instead of silently resetting. Entries are never removed, so a used schema can never
 * be selected again (Qa3316BatchD::assertCanStart()). Interruptions need an explicit recovery
 * approval. Nothing here connects to a database, and nothing calls it until the reviewed
 * arming patch and owner approval D-1.
 */
final class Qa3316BatchDState
{
    public const FORMAT = 'uim-qa3316-batchd-ledger-v1';

    public const LEDGER = 'ledger.json';

    public const NEXT = 'ledger.json.next';

    public const LOCK = 'ledger.lock';

    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    public const MAX_BYTES = 1048576;

    public const KEYS = ['format', 'server_uuid', 'ledger_id', 'initialized_by', 'generation', 'previous', 'entries', 'active', 'recoveries'];

    /** Cleared at reboot or by periodic cleanup: never a home for recovery state. */
    public const VOLATILE = ['/tmp/', '/var/tmp/', '/dev/shm/', '/run/', '/proc/', '/sys/'];

    /** @param resource $lock @param array<string, mixed> $document */
    private function __construct(private readonly string $directory, private $lock, private array $document) {}

    /** Durability policy for the arming path; the store itself is location-agnostic. */
    public static function assertDurableLocation(string $directory): void
    {
        self::require(str_starts_with($directory, '/') && ! str_contains($directory, "\0"));
        foreach (self::VOLATILE as $prefix) {
            self::require(! str_starts_with($directory.'/', $prefix));
        }
    }

    /** First and only creation, in an empty private directory, under an explicit approval. */
    public static function initialize(string $directory, string $approvalId): self
    {
        self::assertApprovalId($approvalId);
        $lock = self::acquire($directory);
        $names = array_values(array_diff(scandir($directory) ?: ['?'], ['.', '..', self::LOCK]));
        self::require($names === []);
        $document = ['format' => self::FORMAT, 'server_uuid' => Qa3316BatchD::SERVER_UUID, 'ledger_id' => bin2hex(random_bytes(16)),
            'initialized_by' => $approvalId, 'generation' => 0, 'previous' => self::GENESIS, 'entries' => [], 'active' => null, 'recoveries' => []];
        $document['digest'] = self::digest($document);
        self::validate($document);
        self::write($directory, $document);

        return new self($directory, $lock, $document);
    }

    /** Load and verify the ledger the owner's recorded head names. Never creates one. */
    public static function open(string $directory, string $expectedHead): self
    {
        $lock = self::acquire($directory);
        self::require(! file_exists($directory.'/'.self::NEXT) && ! is_link($directory.'/'.self::NEXT));
        $document = self::read($directory);
        self::require(hash_equals($expectedHead, self::headOf($document)));

        return new self($directory, $lock, $document);
    }

    /**
     * Read-only verification for the PHPUnit child of the runner that holds the state lock:
     * never locks, never writes, and refuses unless that lock is currently held.
     *
     * @return array{entries: list<array{schema: string, state: string}>, active: array{schema: string, run_uuid: string}|null}
     */
    public static function inspect(string $directory, string $expectedHead): array
    {
        self::assertPrivateDirectory($directory);
        self::require(! file_exists($directory.'/'.self::NEXT) && ! is_link($directory.'/'.self::NEXT));
        $document = self::read($directory);
        self::require(hash_equals($expectedHead, self::headOf($document)));
        $path = $directory.'/'.self::LOCK;
        self::assertPrivateFile($path);
        $probe = fopen($path, 'r');
        self::require($probe !== false);
        try {
            self::require(! flock($probe, LOCK_SH | LOCK_NB));
        } finally {
            fclose($probe);
        }

        return ['entries' => $document['entries'], 'active' => $document['active']];
    }

    /**
     * Recovery from an interrupted write: the owner reviews the leftover temp file and approves
     * its exact SHA-256. It is retained as evidence, never deleted, and the recovery is recorded.
     */
    public static function discardInterruptedWrite(string $directory, string $expectedHead, string $approvedSha256, string $approvalId): self
    {
        self::assertApprovalId($approvalId);
        self::require(preg_match('/\A[a-f0-9]{64}\z/D', $approvedSha256) === 1);
        $lock = self::acquire($directory);
        $document = self::read($directory);
        self::require(hash_equals($expectedHead, self::headOf($document)));
        $next = $directory.'/'.self::NEXT;
        self::assertPrivateFile($next);
        self::require(hash_equals($approvedSha256, (string) hash_file('sha256', $next)));
        $retained = $directory.'/interrupted-'.($document['generation'] + 1).'-'.$approvedSha256.'.json';
        self::require(! file_exists($retained) && ! is_link($retained) && rename($next, $retained));
        $state = new self($directory, $lock, $document);
        $successor = $state->document;
        $successor['recoveries'][] = ['kind' => 'interrupted-write', 'subject' => $approvedSha256, 'approval_id' => $approvalId];
        $state->commit($successor);

        return $state;
    }

    /** `ledger_id:generation:digest` — the owner records it after every write. */
    public function head(): string
    {
        return self::headOf($this->document);
    }

    /** @return list<array{schema: string, state: string}> */
    public function entries(): array
    {
        return $this->document['entries'];
    }

    /** @return array{schema: string, run_uuid: string}|null */
    public function active(): ?array
    {
        return $this->document['active'];
    }

    /** @param list<string> $runnerGrants */
    public function begin(int $case, int $attempt, ?string $approvedRetrySchema, array $runnerGrants, string $runUuid): string
    {
        self::assertRunUuid($runUuid);
        self::require($this->document['active'] === null);
        Qa3316BatchD::assertCanStart($this->document['entries'], $case, $attempt, $approvedRetrySchema, $runnerGrants);
        $schema = Qa3316BatchD::schemaFor($case, $attempt);
        $successor = $this->document;
        $successor['entries'] = Qa3316BatchD::transition($successor['entries'], $schema, 'created');
        $successor['active'] = ['schema' => $schema, 'run_uuid' => $runUuid];
        $this->commit($successor);

        return $schema;
    }

    /**
     * Only the run that owns the active case may advance it. Both terminal states need the
     * runner's post-revoke SHOW GRANTS (USAGE only) and release the active slot.
     *
     * @param  list<string>|null  $runnerGrants
     */
    public function advance(string $schema, string $to, string $runUuid, ?array $runnerGrants = null): void
    {
        self::assertRunUuid($runUuid);
        $active = $this->document['active'];
        self::require($active !== null && $active['schema'] === $schema && hash_equals($active['run_uuid'], $runUuid));
        self::require($to !== 'created');
        $terminal = in_array($to, ['revoked', 'failed-revoked'], true);
        if ($terminal) {
            self::require($runnerGrants !== null);
            Qa3316BatchD::assertRevoked($runnerGrants);
        }
        $successor = $this->document;
        $successor['entries'] = Qa3316BatchD::transition($successor['entries'], $schema, $to);
        $successor['active'] = $terminal ? null : $active;
        $this->commit($successor);
    }

    /**
     * After an interruption a new run may take over the active case only with an explicit
     * approval naming it; the case becomes `failed` and can only end as `failed-revoked`.
     */
    public function recover(string $schema, string $approvalId, string $runUuid): void
    {
        self::assertApprovalId($approvalId);
        self::assertRunUuid($runUuid);
        $active = $this->document['active'];
        self::require($active !== null && $active['schema'] === $schema && ! hash_equals($active['run_uuid'], $runUuid));
        // validate() refuses a reused recovery approval id.
        $successor = $this->document;
        $state = array_column($successor['entries'], 'state', 'schema')[$schema];
        if ($state !== 'failed') {
            $successor['entries'] = Qa3316BatchD::transition($successor['entries'], $schema, 'failed');
        }
        $successor['active'] = ['schema' => $schema, 'run_uuid' => $runUuid];
        $successor['recoveries'][] = ['kind' => 'interrupted-case', 'subject' => $schema, 'approval_id' => $approvalId];
        $this->commit($successor);
    }

    /** @param array<string, mixed> $document */
    public static function digest(array $document): string
    {
        unset($document['digest']);
        self::require(array_keys($document) === self::KEYS);

        return hash('sha256', self::FORMAT."\n".json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /** Structural and integrity checks, independent of any head. @param array<string, mixed> $document */
    public static function validate(array $document): void
    {
        self::require(array_keys($document) === [...self::KEYS, 'digest']);
        self::require($document['format'] === self::FORMAT && $document['server_uuid'] === Qa3316BatchD::SERVER_UUID);
        self::require(is_string($document['ledger_id']) && preg_match('/\A[a-f0-9]{32}\z/D', $document['ledger_id']) === 1);
        self::assertApprovalId($document['initialized_by']);
        self::require(is_int($document['generation']) && $document['generation'] >= 0);
        self::require(is_string($document['previous']) && preg_match('/\A[a-f0-9]{64}\z/D', $document['previous']) === 1);
        self::require(($document['generation'] === 0) === ($document['previous'] === self::GENESIS));
        self::require(is_array($document['entries']) && array_is_list($document['entries']));
        self::require(is_array($document['recoveries']) && array_is_list($document['recoveries']));
        $open = [];
        $seen = [];
        foreach ($document['entries'] as $entry) {
            self::require(is_array($entry) && array_keys($entry) === ['schema', 'state'] && is_string($entry['schema']) && is_string($entry['state']));
            self::require(preg_match('/\A'.Qa3316BatchD::BASE.'_c(0[1-9]|[1-4][0-9]|5[01])(?:r[1-9])?\z/D', $entry['schema']) === 1);
            self::require(isset(Qa3316BatchD::TRANSITIONS[$entry['state']]) && ! isset($seen[$entry['schema']]));
            $seen[$entry['schema']] = true;
            if (! in_array($entry['state'], ['revoked', 'failed-revoked'], true)) {
                $open[] = $entry['schema'];
            }
        }
        // At most one case in flight, and it is exactly the active one.
        self::require(count($open) <= 1);
        $active = $document['active'];
        if ($open === []) {
            self::require($active === null);
        } else {
            self::require(is_array($active) && array_keys($active) === ['schema', 'run_uuid'] && $active['schema'] === $open[0]);
            self::assertRunUuid($active['run_uuid']);
        }
        $approvals = [];
        foreach ($document['recoveries'] as $recovery) {
            self::require(is_array($recovery) && array_keys($recovery) === ['kind', 'subject', 'approval_id']);
            self::require(in_array($recovery['kind'], ['interrupted-case', 'interrupted-write'], true) && is_string($recovery['subject']));
            self::assertApprovalId($recovery['approval_id']);
            self::require(! isset($approvals[$recovery['approval_id']]));
            $approvals[$recovery['approval_id']] = true;
        }
        if ($document['generation'] === 0) {
            self::require($document['entries'] === [] && $active === null && $document['recoveries'] === []);
        }
        self::require(is_string($document['digest']) && hash_equals(self::digest($document), $document['digest']));
    }

    /** @param array<string, mixed> $successor */
    private function commit(array $successor): void
    {
        $current = $this->document;
        // Successor of exactly the verified head: one generation on, chained, nothing removed.
        $successor['generation'] = $current['generation'] + 1;
        $successor['previous'] = $current['digest'];
        foreach (['format', 'server_uuid', 'ledger_id', 'initialized_by'] as $key) {
            self::require($successor[$key] === $current[$key]);
        }
        self::require(array_slice($successor['recoveries'], 0, count($current['recoveries'])) === $current['recoveries']);
        foreach ($current['entries'] as $index => $entry) {
            $next = $successor['entries'][$index] ?? null;
            self::require(is_array($next) && $next['schema'] === $entry['schema']);
            self::require($next['state'] === $entry['state'] || in_array($next['state'], Qa3316BatchD::TRANSITIONS[$entry['state']], true));
        }
        self::require(count($successor['entries']) - count($current['entries']) <= 1);
        $successor['digest'] = self::digest($successor);
        self::validate($successor);
        // Conflict check under the lock: the file on disk must still be the head this object verified.
        self::require(hash_equals(self::headOf($current), self::headOf(self::read($this->directory))));
        self::write($this->directory, $successor);
        $this->document = $successor;
    }

    /** @param array<string, mixed> $document */
    private static function write(string $directory, array $document): void
    {
        $bytes = json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        self::require(strlen($bytes) <= self::MAX_BYTES);
        $next = $directory.'/'.self::NEXT;
        $previous = umask(0077);
        try {
            $stream = fopen($next, 'x');
        } finally {
            umask($previous);
        }
        self::require($stream !== false);
        try {
            self::require(chmod($next, 0600) && fwrite($stream, $bytes) === strlen($bytes) && fflush($stream) && fsync($stream));
        } finally {
            fclose($stream);
        }
        self::assertPrivateFile($next);
        self::require(rename($next, $directory.'/'.self::LEDGER));
        $handle = fopen($directory, 'r');
        self::require($handle !== false);
        try {
            self::require(fsync($handle));
        } finally {
            fclose($handle);
        }
    }

    /** @return array<string, mixed> */
    private static function read(string $directory): array
    {
        $path = $directory.'/'.self::LEDGER;
        self::assertPrivateFile($path);
        self::require(filesize($path) > 0 && filesize($path) <= self::MAX_BYTES);
        $bytes = file_get_contents($path);
        self::require(is_string($bytes));
        try {
            $document = json_decode($bytes, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            self::require(false);
        }
        self::require(is_array($document));
        self::validate($document);
        // Canonical bytes only: no duplicate keys, padding or alternative encodings.
        self::require($bytes === json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return $document;
    }

    /** @return resource */
    private static function acquire(string $directory)
    {
        self::assertPrivateDirectory($directory);
        $path = $directory.'/'.self::LOCK;
        $previous = umask(0077);
        try {
            $lock = is_link($path) ? false : fopen($path, 'c');
        } finally {
            umask($previous);
        }
        self::require($lock !== false);
        self::assertPrivateFile($path);
        self::require(fstat($lock)['ino'] === lstat($path)['ino']);
        // Contention refuses; the lock file is never removed.
        self::require(flock($lock, LOCK_EX | LOCK_NB));

        return $lock;
    }

    private static function assertPrivateDirectory(string $directory): void
    {
        self::require(str_starts_with($directory, '/') && $directory !== '/' && realpath($directory) === $directory);
        $root = dirname(__DIR__, 2);
        self::require($directory !== $root && ! str_starts_with($directory, $root.'/'));
        $path = '';
        foreach (array_slice(explode('/', $directory), 1) as $part) {
            $path .= '/'.$part;
            $stat = lstat($path);
            self::require($stat !== false && ! is_link($path) && is_dir($path));
            self::require(in_array($stat['uid'], [0, posix_getuid()], true));
            self::require(($stat['mode'] & 0022) === 0 || ($stat['uid'] === 0 && ($stat['mode'] & 01000) !== 0));
        }
        $stat = lstat($directory);
        self::require($stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0700);
    }

    private static function assertPrivateFile(string $path): void
    {
        clearstatcache(true, $path);
        self::require(! is_link($path) && is_file($path));
        $stat = lstat($path);
        self::require($stat !== false);
        self::require($stat['uid'] === posix_getuid() && ($stat['mode'] & 0777) === 0600 && $stat['nlink'] === 1);
    }

    /** @param array<string, mixed> $document */
    private static function headOf(array $document): string
    {
        return $document['ledger_id'].':'.$document['generation'].':'.$document['digest'];
    }

    private static function assertApprovalId(mixed $id): void
    {
        self::require(is_string($id) && preg_match('/\A[a-zA-Z0-9_-]{8,80}\z/D', $id) === 1);
    }

    private static function assertRunUuid(mixed $uuid): void
    {
        self::require(is_string($uuid) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D', $uuid) === 1);
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D 3316 case-state guard refused. Stop and preserve evidence.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "Batch D 3316 case state has no entry point: preparation only, pending independent review and owner approval.\n");
    exit(2);
}
