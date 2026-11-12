<?php

/**
 * Phase 8.10 R3-01: durable Batch A evidence preservation. PREPARATION ONLY.
 *
 * The Batch A runner keeps its execution runtime in a private temporary directory
 * (/tmp/opencode/security-audit-qa-*). A reboot deletes it. This class mirrors the five
 * evidence artifacts into a durable, private directory outside the checkout at explicit
 * checkpoints, so a crash or reboot never loses what the run had already recorded.
 *
 * Every checkpoint is atomic (exclusive temporary file, fsync, rename, directory fsync),
 * hash-chained through a manifest that is itself replaced atomically, and refused if the
 * artifact is unknown, out of order, malformed, already recorded, or looks like a secret.
 * Accepted evidence is never overwritten, never reordered and never reconstructed: a
 * missing or interrupted artifact makes the run incomplete, not successful.
 *
 * This file has no entry point and never opens a database, a Docker socket or a network
 * connection. The live-runner integration is prepared, unapplied, in
 * docs/patches/phase8-10-batch-a-evidence-vault.patch.
 *
 * R3-02 (trusted head custody) does not apply here: a durable directory is created once per
 * run_uuid and its manifest records the run's own approval. Batch D keeps its separate,
 * owner-custodied head journal (scripts/qa/qa3316-batch-d-head-custody.php).
 */
final class QaAuditEvidenceVault
{
    public const FORMAT = 'uim-qa-audit-evidence-vault-v1';

    public const MANIFEST = 'manifest.json';

    public const NEXT = 'manifest.json.next';

    public const LOCK = 'vault.lock';

    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    /** Defined checkpoint order: nothing may be skipped, reordered or repeated. */
    public const ARTIFACTS = ['launch', 'baseline', 'testing', 'junit', 'result'];

    public const FILES = [
        'launch' => 'launch.json',
        'baseline' => 'baseline.json',
        'testing' => 'testing.json',
        'junit' => 'junit.xml',
        'result' => 'result.json',
    ];

    public const MAX_BYTES = [
        'launch' => 4096,
        'baseline' => 4194304,
        'testing' => 4096,
        'junit' => 16777216,
        'result' => 16384,
    ];

    /** Top-level keys of each JSON artifact, as the runner writes them today. */
    public const SHAPES = [
        'launch' => ['approval_id', 'mode', 'phase', 'run_uuid'],
        'baseline' => ['counts', 'migrations', 'schema'],
        'testing' => ['run_uuid', 'users_max'],
        'result' => ['assertions', 'deployment_append_only', 'errors', 'failures', 'qa_capabilities', 'tests'],
    ];

    public const MODES = ['apply-and-test', 'verify-existing'];

    /** Filesystem locations that a reboot or cleanup removes: never a home for evidence. */
    public const VOLATILE = ['/tmp/', '/var/tmp/', '/dev/shm/', '/run/', '/proc/', '/sys/'];

    public const KEYS = ['format', 'run_uuid', 'approval_id', 'mode', 'generation', 'previous', 'checkpoints', 'recoveries'];

    /** @param resource $lock @param array<string, mixed> $document */
    private function __construct(private readonly string $directory, private $lock, private array $document) {}

    /**
     * The durable-directory policy for the owner-facing procedure. The store itself repeats
     * the checkout, volatile, ownership, mode and symlink checks on open/initialize.
     */
    public static function assertDurableLocation(string $directory): void
    {
        self::require(str_starts_with($directory, '/') && $directory !== '/' && ! str_contains($directory, "\0"));
        self::require(realpath($directory) === $directory && is_dir($directory) && ! is_link($directory));
        $root = dirname(__DIR__, 2);
        self::require($directory !== $root && ! str_starts_with($directory, $root.'/'));
        foreach (self::VOLATILE as $prefix) {
            self::require(! str_starts_with($directory.'/', $prefix));
        }
        $stat = lstat($directory);
        self::require($stat !== false && $stat['uid'] === posix_getuid());
        self::require(($stat['mode'] & 0022) === 0);
    }

    /**
     * First and only creation of a run's evidence. The directory must already exist, be
     * empty and private; initialization is never implicit and never reuses a directory.
     */
    public static function initialize(string $directory, string $runUuid, string $approvalId): self
    {
        self::assertRunUuid($runUuid);
        self::assertApprovalId($approvalId);
        self::assertPrivateDirectory($directory);
        $lock = self::acquire($directory);
        $names = array_values(array_diff(scandir($directory) ?: ['?'], ['.', '..', self::LOCK]));
        self::require($names === []);
        $document = [
            'format' => self::FORMAT, 'run_uuid' => $runUuid, 'approval_id' => $approvalId,
            'mode' => null, 'generation' => 0, 'previous' => self::GENESIS,
            'checkpoints' => [], 'recoveries' => [],
        ];
        $document['digest'] = self::digest($document);
        self::validate($document);
        self::write($directory, $document);

        return new self($directory, $lock, $document);
    }

    /**
     * Reopen an existing run after an interruption. The owner supplies the head
     * (`run_uuid:generation:digest`) they recorded; a missing, rolled-back or rewritten
     * manifest refuses. Never creates a manifest.
     */
    public static function open(string $directory, string $expectedHead): self
    {
        self::assertPrivateDirectory($directory);
        $lock = self::acquire($directory);
        self::require(! file_exists($directory.'/'.self::NEXT) && ! is_link($directory.'/'.self::NEXT));
        self::require(self::leftovers($directory) === []);
        $document = self::read($directory);
        // A run with retained interruption evidence is reviewed, never resumed.
        self::require($document['recoveries'] === []);
        self::require(hash_equals($expectedHead, self::headOf($document)));

        return new self($directory, $lock, $document);
    }

    /**
     * Record one artifact at its defined checkpoint. `$sourcePath` is the runner's private
     * runtime copy; the bytes are validated here and stored verbatim.
     */
    public function checkpoint(string $artifact, string $phase, string $sourcePath, ?string $recordedAt = null): void
    {
        self::require(in_array($artifact, self::ARTIFACTS, true));
        $index = array_search($artifact, self::ARTIFACTS, true);
        $document = $this->document;
        self::require($index === count($document['checkpoints']));
        self::require(in_array($phase, self::MODES, true));
        self::require($document['mode'] === null || $document['mode'] === $phase);
        $bytes = self::readSource($artifact, $sourcePath);
        self::assertArtifactContent($artifact, $phase, $bytes, $document['run_uuid'], $document['approval_id']);
        $recordedAt ??= gmdate('Y-m-d\TH:i:s\Z');
        self::assertUtc($recordedAt);

        // Never overwrite accepted evidence, even if the file was removed out of band.
        $target = $this->directory.'/'.self::FILES[$artifact];
        self::require(! file_exists($target) && ! is_link($target));
        self::writeAtomic($this->directory, self::temporaryName($artifact), $target, $bytes);

        $successor = $document;
        $successor['mode'] = $phase;
        $successor['checkpoints'][] = [
            'seq' => $index + 1, 'artifact' => $artifact, 'file' => self::FILES[$artifact],
            'phase' => $phase, 'sha256' => hash('sha256', $bytes),
            'bytes' => strlen($bytes), 'recorded_at' => $recordedAt,
        ];
        $this->commit($successor);
    }

    /** `run_uuid:generation:digest` — the owner records it after every checkpoint. */
    public function head(): string
    {
        return self::headOf($this->document);
    }

    /** @return list<array{seq: int, artifact: string, file: string, phase: string, sha256: string, bytes: int, recorded_at: string}> */
    public function checkpoints(): array
    {
        return $this->document['checkpoints'];
    }

    /**
     * Read-only verification. Never locks, never writes, never repairs.
     *
     * states: `complete` (all five verified, no leftovers), `incomplete` (verified prefix,
     * something is missing), `interrupted` (a checkpoint or manifest write was cut off) or
     * `inconsistent` (unrecorded files, changed bytes, invalid manifest).
     *
     * @return array{state: string, head: ?string, recorded: list<string>, missing: list<string>, unrecorded: list<string>, leftovers: list<string>, mismatched: list<string>}
     */
    public static function verify(string $directory): array
    {
        self::assertReadableDirectory($directory);
        $result = ['state' => 'inconsistent', 'head' => null, 'recorded' => [], 'missing' => [], 'unrecorded' => [], 'leftovers' => [], 'mismatched' => []];
        $result['leftovers'] = self::leftovers($directory);
        try {
            $document = self::read($directory);
        } catch (Throwable) {
            return $result;
        }
        $result['head'] = self::headOf($document);
        foreach ($document['checkpoints'] as $entry) {
            $result['recorded'][] = $entry['artifact'];
            $path = $directory.'/'.$entry['file'];
            if (! file_exists($path) && ! is_link($path)) {
                $result['missing'][] = $entry['artifact'];

                continue;
            }
            try {
                self::assertPrivateFile($path);
                $bytes = file_get_contents($path);
                self::require(is_string($bytes) && strlen($bytes) === $entry['bytes']);
                self::require(hash_equals($entry['sha256'], hash('sha256', $bytes)));
            } catch (Throwable) {
                $result['mismatched'][] = $entry['artifact'];
            }
        }
        $recordedFiles = array_column($document['checkpoints'], 'file');
        foreach (self::FILES as $artifact => $file) {
            if (file_exists($directory.'/'.$file) && ! in_array($file, $recordedFiles, true)) {
                $result['unrecorded'][] = $file;
            }
        }
        $known = [self::MANIFEST, self::LOCK, ...array_values(self::FILES)];
        foreach (array_diff(scandir($directory) ?: ['?'], ['.', '..', ...$known]) as $name) {
            if (! str_starts_with($name, 'interrupted-')) {
                $result['unrecorded'][] = $name;
            }
        }
        $result['state'] = match (true) {
            $result['leftovers'] !== [] || $document['recoveries'] !== [] => 'interrupted',
            $result['mismatched'] !== [] || $result['unrecorded'] !== [] => 'inconsistent',
            $result['missing'] !== [] => 'incomplete',
            count($result['recorded']) === count(self::ARTIFACTS) => 'complete',
            default => 'incomplete',
        };

        return $result;
    }

    /**
     * Acceptance helper: evidence is `complete` only when every artifact is present, in
     * order, with matching bytes. It reports the observed facts and never claims a pass.
     *
     * @return array{state: string, head: string, artifacts: int}
     */
    public static function assertComplete(string $directory): array
    {
        $verified = self::verify($directory);
        self::require($verified['state'] === 'complete' && $verified['head'] !== null);

        return ['state' => 'complete', 'head' => $verified['head'], 'artifacts' => count($verified['recorded'])];
    }

    /**
     * Preserve crash leftovers under their exact approved SHA-256 so they can be reviewed
     * without being mistaken for accepted evidence. The run stays interrupted: nothing is
     * adopted, repaired or re-ordered.
     *
     * @param  array<string, string>  $approved  leftover basename => expected SHA-256
     */
    public static function preserveInterrupted(string $directory, string $approvalId, array $approved): void
    {
        self::assertApprovalId($approvalId);
        self::assertPrivateDirectory($directory);
        self::require($approved !== []);
        $lock = self::acquire($directory);
        $actual = self::leftovers($directory);
        $names = array_keys($approved);
        sort($names);
        sort($actual);
        self::require($names === $actual);
        $subjects = [];
        foreach ($approved as $name => $sha256) {
            self::require((self::isLeftover($name) || $name === self::NEXT) && preg_match('/\A[a-f0-9]{64}\z/D', $sha256) === 1);
            $path = $directory.'/'.$name;
            self::assertPrivateFile($path);
            self::require(hash_equals($sha256, (string) hash_file('sha256', $path)));
            $retained = $directory.'/interrupted-'.$name.'-'.$sha256;
            self::require(! file_exists($retained) && ! is_link($retained));
            self::require(rename($path, $retained));
            chmod($retained, 0600);
            self::assertPrivateFile($retained);
            $subjects[] = $name.':'.$sha256;
        }
        $document = self::read($directory);
        $state = new self($directory, $lock, $document);
        $successor = $document;
        $successor['recoveries'][] = ['kind' => 'interrupted-checkpoint', 'subject' => implode(',', $subjects), 'approval_id' => $approvalId];
        $state->commit($successor);
    }

    /** @return list<string> */
    private static function leftovers(string $directory): array
    {
        $names = array_values(array_filter(scandir($directory) ?: [], fn (string $name): bool => self::isLeftover($name) || $name === self::NEXT));
        sort($names);

        return $names;
    }

    private static function isLeftover(string $name): bool
    {
        return preg_match('/\A\.partial-(?:launch|baseline|testing|junit|result)-[a-f0-9]{16}\z/D', $name) === 1;
    }

    private static function temporaryName(string $artifact): string
    {
        return '.partial-'.$artifact.'-'.bin2hex(random_bytes(8));
    }

    private static function readSource(string $artifact, string $sourcePath): string
    {
        self::require(str_starts_with($sourcePath, '/') && ! str_contains($sourcePath, "\0"));
        self::assertPrivateFile($sourcePath);
        $size = filesize($sourcePath);
        self::require(is_int($size) && $size > 0 && $size <= self::MAX_BYTES[$artifact]);
        $bytes = file_get_contents($sourcePath);
        self::require(is_string($bytes) && strlen($bytes) === $size);

        return $bytes;
    }

    private static function assertArtifactContent(string $artifact, string $phase, string $bytes, string $runUuid, string $approvalId): void
    {
        self::assertNoSecretMaterial($bytes);
        if ($artifact === 'junit') {
            self::require(str_starts_with(ltrim($bytes), '<?xml') && str_contains($bytes, '<testsuites'));
            self::require(stripos($bytes, '<!DOCTYPE') === false && stripos($bytes, '<!ENTITY') === false);

            return;
        }
        try {
            $data = json_decode($bytes, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            self::require(false);
        }
        self::require(is_array($data) && array_is_list($data) === false);
        $keys = array_keys($data);
        sort($keys);
        $expected = self::SHAPES[$artifact];
        sort($expected);
        self::require($keys === $expected);
        if ($artifact === 'launch' || $artifact === 'testing') {
            self::require(($data['run_uuid'] ?? null) === $runUuid);
        }
        if ($artifact === 'launch') {
            self::require(($data['approval_id'] ?? null) === $approvalId);
            self::require(($data['phase'] ?? null) === 'launch');
            self::require(($data['mode'] ?? null) === $phase);
        }
        if ($artifact === 'result') {
            self::require(is_string($data['deployment_append_only'] ?? null));
            foreach (['tests', 'assertions', 'failures', 'errors'] as $key) {
                self::require(is_int($data[$key] ?? null) && $data[$key] >= 0);
            }
        }
    }

    /** Credentials, keys and environment assignments never belong in evidence. */
    private static function assertNoSecretMaterial(string $bytes): void
    {
        $patterns = [
            '/-----BEGIN [A-Z ]*PRIVATE KEY-----/',
            '/\b(?:DB_PASSWORD|MYSQL_PWD|DB_PASS|APP_KEY|AWS_SECRET_ACCESS_KEY|AWS_ACCESS_KEY_ID)\s*[=:]/',
            '/\bUIM_QA_[A-Z0-9_]*(?:PASSWORD|SECRET|KEY)\s*[=:]/',
            '/\bpassword\s*=/i',
        ];
        foreach ($patterns as $pattern) {
            self::require(preg_match($pattern, $bytes) !== 1);
        }
    }

    /** @param array<string, mixed> $successor */
    private function commit(array $successor): void
    {
        $current = $this->document;
        $successor['generation'] = $current['generation'] + 1;
        $successor['previous'] = $current['digest'];
        foreach (['format', 'run_uuid', 'approval_id'] as $key) {
            self::require($successor[$key] === $current[$key]);
        }
        // The mode is fixed by the first checkpoint and never changes afterwards.
        self::require($current['mode'] === null || $successor['mode'] === $current['mode']);
        self::require($successor['mode'] === null || in_array($successor['mode'], self::MODES, true));
        self::require(array_slice($successor['checkpoints'], 0, count($current['checkpoints'])) === $current['checkpoints']);
        self::require(count($successor['checkpoints']) - count($current['checkpoints']) <= 1);
        self::require(array_slice($successor['recoveries'], 0, count($current['recoveries'])) === $current['recoveries']);
        self::require(count($successor['recoveries']) - count($current['recoveries']) <= 1);
        $successor['digest'] = self::digest($successor);
        self::validate($successor);
        // Under the lock: the on-disk manifest must still be the generation this object read.
        self::require(hash_equals(self::headOf($current), self::headOf(self::read($this->directory))));
        self::write($this->directory, $successor);
        $this->document = $successor;
    }

    /** @param array<string, mixed> $document */
    private static function write(string $directory, array $document): void
    {
        $bytes = json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        self::require(strlen($bytes) <= 1048576);
        $next = $directory.'/'.self::NEXT;
        self::require(! file_exists($next) && ! is_link($next));
        // The manifest is replaced atomically; artifacts are only ever created.
        self::writeAtomic($directory, self::NEXT, $directory.'/'.self::MANIFEST, $bytes, true);
    }

    /** Exclusive 0600 temporary file, fsync, rename, directory fsync. */
    private static function writeAtomic(string $directory, string $temporary, string $target, string $bytes, bool $replace = false): void
    {
        $path = $directory.'/'.$temporary;
        self::require(! file_exists($path) && ! is_link($path));
        $previous = umask(0077);
        try {
            $stream = fopen($path, 'x');
        } finally {
            umask($previous);
        }
        self::require($stream !== false);
        try {
            self::require(chmod($path, 0600));
            self::require(fwrite($stream, $bytes) === strlen($bytes) && fflush($stream) && fsync($stream));
        } finally {
            fclose($stream);
        }
        self::assertPrivateFile($path);
        self::require(! is_link($target) && ($replace || ! file_exists($target)));
        self::require(rename($path, $target));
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
        $path = $directory.'/'.self::MANIFEST;
        self::assertPrivateFile($path);
        $size = filesize($path);
        self::require(is_int($size) && $size > 0 && $size <= 1048576);
        $bytes = file_get_contents($path);
        self::require(is_string($bytes));
        try {
            $document = json_decode($bytes, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            self::require(false);
        }
        self::require(is_array($document));
        self::validate($document);
        // Canonical bytes only: no duplicate keys, padding or alternative encodings.
        self::require($bytes === json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return $document;
    }

    /** @param array<string, mixed> $document */
    public static function digest(array $document): string
    {
        unset($document['digest']);
        self::require(array_keys($document) === self::KEYS);

        return hash('sha256', self::FORMAT."\n".json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /** @param array<string, mixed> $document */
    public static function validate(array $document): void
    {
        self::require(array_keys($document) === [...self::KEYS, 'digest']);
        self::require($document['format'] === self::FORMAT);
        self::assertRunUuid($document['run_uuid']);
        self::assertApprovalId($document['approval_id']);
        self::require($document['mode'] === null || in_array($document['mode'], self::MODES, true));
        self::require(is_int($document['generation']) && $document['generation'] >= 0);
        self::require(is_string($document['previous']) && preg_match('/\A[a-f0-9]{64}\z/D', $document['previous']) === 1);
        self::require(($document['generation'] === 0) === ($document['previous'] === self::GENESIS));
        self::require(is_array($document['checkpoints']) && array_is_list($document['checkpoints']));
        self::require(is_array($document['recoveries']) && array_is_list($document['recoveries']));
        foreach ($document['checkpoints'] as $index => $entry) {
            self::require(is_array($entry) && array_keys($entry) === ['seq', 'artifact', 'file', 'phase', 'sha256', 'bytes', 'recorded_at']);
            $artifact = $entry['artifact'];
            self::require($index < count(self::ARTIFACTS) && $artifact === self::ARTIFACTS[$index]);
            self::require($entry['seq'] === $index + 1 && $entry['file'] === self::FILES[$artifact]);
            self::require($entry['phase'] === $document['mode']);
            self::require(preg_match('/\A[a-f0-9]{64}\z/D', $entry['sha256']) === 1);
            self::require(is_int($entry['bytes']) && $entry['bytes'] > 0 && $entry['bytes'] <= self::MAX_BYTES[$artifact]);
            self::assertUtc($entry['recorded_at']);
        }
        $approvals = [];
        foreach ($document['recoveries'] as $recovery) {
            self::require(is_array($recovery) && array_keys($recovery) === ['kind', 'subject', 'approval_id']);
            self::require($recovery['kind'] === 'interrupted-checkpoint' && is_string($recovery['subject']) && $recovery['subject'] !== '');
            self::assertApprovalId($recovery['approval_id']);
            self::require(! isset($approvals[$recovery['approval_id']]));
            $approvals[$recovery['approval_id']] = true;
        }
        if ($document['generation'] === 0) {
            self::require($document['checkpoints'] === [] && $document['recoveries'] === [] && $document['mode'] === null);
        }
        self::require(is_string($document['digest']) && hash_equals(self::digest($document), $document['digest']));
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
        // Contention refuses; the lock file is never removed to resolve it.
        self::require(flock($lock, LOCK_EX | LOCK_NB));

        return $lock;
    }

    private static function assertPrivateDirectory(string $directory): void
    {
        self::assertDurableLocation($directory);
        $stat = lstat($directory);
        self::require($stat !== false && ($stat['mode'] & 0777) === 0700);
        $path = '';
        foreach (array_slice(explode('/', $directory), 1) as $part) {
            $path .= '/'.$part;
            $info = lstat($path);
            self::require($info !== false && ! is_link($path) && is_dir($path));
            self::require(in_array($info['uid'], [0, posix_getuid()], true));
            self::require(($info['mode'] & 0022) === 0 || ($info['uid'] === 0 && ($info['mode'] & 01000) !== 0));
        }
    }

    /** Verification may read an evidence directory the owner has since made read-only. */
    private static function assertReadableDirectory(string $directory): void
    {
        self::assertDurableLocation($directory);
        $stat = lstat($directory);
        self::require($stat !== false && $stat['uid'] === posix_getuid());
        self::require(in_array($stat['mode'] & 0777, [0700, 0500], true));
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
        return $document['run_uuid'].':'.$document['generation'].':'.$document['digest'];
    }

    private static function assertRunUuid(mixed $uuid): void
    {
        self::require(is_string($uuid) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D', $uuid) === 1);
    }

    private static function assertApprovalId(mixed $id): void
    {
        self::require(is_string($id) && preg_match('/\A[a-zA-Z0-9_-]{8,80}\z/D', $id) === 1);
    }

    private static function assertUtc(string $value): void
    {
        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new DateTimeZone('UTC'));
        self::require($time !== false && $time->format('Y-m-d\TH:i:s\Z') === $value);
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch A evidence vault refused. Stop and preserve the evidence directory.');
        }
    }
}
