<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Offline only: private, durable scratch directories under the operator's cache, plus
 * throwaway source fixtures. No database, Docker, application boot or Batch A execution.
 */
final class QaAuditEvidenceVaultTest extends TestCase
{
    private const RUN = '33333333-3333-4333-8333-333333333333';

    private const APPROVAL = 'audit-approval-01';

    private string $directory;

    private string $sources;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa-audit-evidence-vault.php';
        $home = (string) getenv('HOME');
        $this->assertTrue($home !== '' && is_dir($home.'/.cache'), 'A durable home cache is required for this offline test.');
        $this->directory = $home.'/.cache/uim-audit-evidence-test-'.bin2hex(random_bytes(6));
        mkdir($this->directory, 0700);
        chmod($this->directory, 0700);
        $this->sources = sys_get_temp_dir().'/qa-evidence-source-'.bin2hex(random_bytes(6));
        mkdir($this->sources, 0700);
        chmod($this->sources, 0700);
    }

    protected function tearDown(): void
    {
        foreach ([$this->directory, $this->sources] as $root) {
            foreach (glob($root.'/{,.}*', GLOB_BRACE) ?: [] as $path) {
                if (! in_array(basename($path), ['.', '..'], true)) {
                    is_dir($path) && ! is_link($path) ? rmdir($path) : unlink($path);
                }
            }
            if (is_dir($root)) {
                rmdir($root);
            }
        }
    }

    public function test_initialization_creates_a_private_genesis_manifest_and_reopens_only_by_its_head(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $head = $vault->head();
        $this->assertMatchesRegularExpression('/\A'.self::RUN.':0:[a-f0-9]{64}\z/', $head);
        $manifest = $this->directory.'/manifest.json';
        $this->assertSame(0600, fileperms($manifest) & 0777);
        $this->assertSame(1, lstat($manifest)['nlink']);
        $this->assertSame(0600, fileperms($this->directory.'/vault.lock') & 0777);
        $this->assertSame([], $vault->checkpoints());

        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::open($this->directory, self::RUN.':0:'.str_repeat('0', 64))));
        unset($vault);
        $reopened = \QaAuditEvidenceVault::open($this->directory, $head);
        $this->assertSame($head, $reopened->head());
        $this->assertTrue($this->refuses(function (): void {
            \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        }));
    }

    public function test_full_checkpoint_sequence_is_ordered_hashed_and_complete(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $previous = $vault->head();
        foreach ($this->artifacts() as $artifact => $bytes) {
            $vault->checkpoint($artifact, 'apply-and-test', $this->source($artifact, $bytes));
            $this->assertNotSame($previous, $vault->head());
            $previous = $vault->head();
        }
        $this->assertSame(['launch', 'baseline', 'testing', 'junit', 'result'], array_column($vault->checkpoints(), 'artifact'));
        unset($vault);

        $verified = \QaAuditEvidenceVault::verify($this->directory);
        $this->assertSame('complete', $verified['state']);
        $this->assertSame(['launch', 'baseline', 'testing', 'junit', 'result'], $verified['recorded']);
        $this->assertSame([], $verified['missing']);
        $this->assertSame([], $verified['leftovers']);
        $complete = \QaAuditEvidenceVault::assertComplete($this->directory);
        $this->assertSame('complete', $complete['state']);
        $this->assertSame(5, $complete['artifacts']);
        foreach (array_values(\QaAuditEvidenceVault::FILES) as $file) {
            $this->assertSame(0600, fileperms($this->directory.'/'.$file) & 0777);
        }
    }

    public function test_out_of_order_duplicate_unknown_and_invalid_phase_refuse(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $launch = $this->source('launch', $this->launch());
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('baseline', 'apply-and-test', $this->source('baseline', $this->baseline()))));
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('unknown', 'apply-and-test', $launch)));
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'pre-run', $launch)));
        $vault->checkpoint('launch', 'apply-and-test', $launch);
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'apply-and-test', $launch)));
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('result', 'apply-and-test', $this->source('result', $this->resultArtifact()))));
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('baseline', 'verify-existing', $this->source('baseline', $this->baseline()))));
    }

    public function test_missing_or_oversized_source_refuses(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'apply-and-test', $this->sources.'/absent.json')));
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'apply-and-test', $this->source('launch', str_repeat('x', 5000)))));
        $link = $this->source('launch', $this->launch());
        $symlink = $this->sources.'/launch-link.json';
        symlink($link, $symlink);
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'apply-and-test', $symlink)));
    }

    public function test_wrong_run_identity_and_approval_in_launch_refuse(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $other = $this->launch(['run_uuid' => '44444444-4444-4444-8444-444444444444']);
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'apply-and-test', $this->source('launch', $other))));
        $approval = $this->launch(['approval_id' => 'other-approval-01']);
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'apply-and-test', $this->source('launch', $approval))));
        $mode = $this->launch(['mode' => 'verify-existing']);
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'apply-and-test', $this->source('launch', $mode))));
        $testing = json_encode(['run_uuid' => '44444444-4444-4444-8444-444444444444', 'users_max' => '0'], JSON_THROW_ON_ERROR);
        $vault->checkpoint('launch', 'apply-and-test', $this->source('launch', $this->launch()));
        $vault->checkpoint('baseline', 'apply-and-test', $this->source('baseline', $this->baseline()));
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('testing', 'apply-and-test', $this->source('testing', $testing))));
    }

    public function test_secret_material_and_handoff_content_refuse(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $launch = json_encode(['mode' => 'apply-and-test', 'run_uuid' => self::RUN, 'approval_id' => self::APPROVAL,
            'phase' => 'launch', 'password' => 'secret'], JSON_THROW_ON_ERROR);
        $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'apply-and-test', $this->source('launch', $launch))));
        foreach ([
            "DB_PASSWORD=example\r\n",
            "-----BEGIN RSA PRIVATE KEY-----\r\n",
            "APP_KEY=base64:example\r\n",
            "UIM_QA_PHPUNIT_PASSWORD=example\r\n",
            '<testsuites password="example"></testsuites>',
        ] as $index => $bytes) {
            $path = $this->sources.'/secret-'.$index;
            file_put_contents($path, $bytes);
            chmod($path, 0600);
            $this->assertTrue($this->refuses(fn () => $vault->checkpoint('launch', 'apply-and-test', $path)), 'secret form '.$index);
        }
        $this->assertSame([], $vault->checkpoints());
    }

    public function test_missing_and_corrupted_manifests_refuse(): void
    {
        \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $manifest = $this->directory.'/manifest.json';
        $original = (string) file_get_contents($manifest);
        foreach ([
            'truncated' => substr($original, 0, -8),
            'empty' => '',
            'not json' => 'not json',
            'pretty printed' => json_encode(json_decode($original, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'flipped digest' => str_replace('"digest":"', '"digest":"x', $original),
        ] as $label => $bytes) {
            file_put_contents($manifest, $bytes);
            chmod($manifest, 0600);
            $this->assertSame('inconsistent', \QaAuditEvidenceVault::verify($this->directory)['state'], $label);
            $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::open($this->directory, self::RUN.':0:'.str_repeat('a', 64))), $label);
        }
        file_put_contents($manifest, $original);
        chmod($manifest, 0600);
        unlink($manifest);
        $this->assertSame('inconsistent', \QaAuditEvidenceVault::verify($this->directory)['state']);
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::open($this->directory, self::RUN.':0:'.str_repeat('a', 64))));
    }

    public function test_tampered_and_missing_artifacts_are_not_complete(): void
    {
        $vault = $this->completeRun();
        $head = $vault->head();
        unset($vault);
        $baseline = $this->directory.'/baseline.json';
        $bytes = (string) file_get_contents($baseline);
        file_put_contents($baseline, str_replace('users', 'members', $bytes));
        chmod($baseline, 0600);
        $verified = \QaAuditEvidenceVault::verify($this->directory);
        $this->assertSame('inconsistent', $verified['state']);
        $this->assertSame(['baseline'], $verified['mismatched']);
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::assertComplete($this->directory)));
        unlink($baseline);
        $verified = \QaAuditEvidenceVault::verify($this->directory);
        $this->assertSame('incomplete', $verified['state']);
        $this->assertSame(['baseline'], $verified['missing']);
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::assertComplete($this->directory)));
        // The owner-recorded head still opens the manifest; completeness is judged separately.
        $this->assertSame($head, $this->reopen($head)->head());
    }

    public function test_silent_reinitialization_rollback_and_unrecorded_files_refuse(): void
    {
        $vault = $this->completeRun();
        $head = $vault->head();
        $manifest = (string) file_get_contents($this->directory.'/manifest.json');
        unset($vault);
        $document = json_decode($manifest, true, 32, JSON_THROW_ON_ERROR);
        $document['generation']--;
        $document['checkpoints'] = array_slice($document['checkpoints'], 0, -1);
        $document['previous'] = str_repeat('a', 64);
        $document['digest'] = \QaAuditEvidenceVault::digest($document);
        file_put_contents($this->directory.'/manifest.json', json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        chmod($this->directory.'/manifest.json', 0600);
        $verified = \QaAuditEvidenceVault::verify($this->directory);
        $this->assertSame('inconsistent', $verified['state']);
        $this->assertContains('result.json', $verified['unrecorded']);
        $this->assertTrue($this->refuses(fn () => $this->reopen($head)));
        file_put_contents($this->directory.'/manifest.json', $manifest);
        chmod($this->directory.'/manifest.json', 0600);
        // Owner-recorded head still reopens the intact evidence.
        $this->assertSame($head, $this->reopen($head)->head());
        // A same-uid self-consistent rewrite is visible only as a changed head.
        $rewritten = json_decode($manifest, true, 32, JSON_THROW_ON_ERROR);
        $rewritten['checkpoints'][4]['sha256'] = hash('sha256', 'rewritten');
        $rewritten['digest'] = \QaAuditEvidenceVault::digest($rewritten);
        file_put_contents($this->directory.'/manifest.json', json_encode($rewritten, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        chmod($this->directory.'/manifest.json', 0600);
        $this->assertSame('inconsistent', \QaAuditEvidenceVault::verify($this->directory)['state']);
        $this->assertTrue($this->refuses(fn () => $this->reopen($head)));
    }

    public function test_unsafe_storage_refuses(): void
    {
        foreach (['/tmp', '/tmp/opencode/evidence', '/var/tmp/x', '/dev/shm/x', '/run/user/1000/x', '/proc/self', '/sys/x', 'relative', "/home/x\0"] as $path) {
            $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::assertDurableLocation($path)), $path);
        }
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::initialize(dirname(__DIR__, 2).'/', self::RUN, self::APPROVAL)));
        chmod($this->directory, 0755);
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL)));
        chmod($this->directory, 0700);
        $link = $this->directory.'-link';
        symlink($this->directory, $link);
        try {
            $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::initialize($link, self::RUN, self::APPROVAL)));
        } finally {
            unlink($link);
        }
    }

    public function test_concurrent_writers_refuse_while_the_lock_is_held(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $head = $vault->head();
        $this->assertTrue($this->refuses(fn () => $this->reopen($head)));
        unset($vault);
        $this->assertSame($head, $this->reopen($head)->head());
        $this->assertFileExists($this->directory.'/vault.lock');
    }

    public function test_interrupted_leftovers_are_detected_and_preserved_only_by_exact_sha(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $vault->checkpoint('launch', 'apply-and-test', $this->source('launch', $this->launch()));
        unset($vault);
        $leftover = $this->directory.'/.partial-baseline-'.bin2hex(random_bytes(8));
        file_put_contents($leftover, 'half');
        chmod($leftover, 0600);
        $verified = \QaAuditEvidenceVault::verify($this->directory);
        $this->assertSame('interrupted', $verified['state']);
        $this->assertCount(1, $verified['leftovers']);
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::assertComplete($this->directory)));
        $name = basename($leftover);
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::preserveInterrupted($this->directory, 'recovery-approval-01', [$name => str_repeat('a', 64)])));
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::preserveInterrupted($this->directory, 'recovery-approval-01', ['.partial-baseline-ffffffffffffffff' => hash('sha256', 'half')])));
        $sha = (string) hash_file('sha256', $leftover);
        \QaAuditEvidenceVault::preserveInterrupted($this->directory, 'recovery-approval-01', [$name => $sha]);
        $this->assertFileDoesNotExist($leftover);
        $this->assertFileExists($this->directory.'/interrupted-'.$name.'-'.$sha);
        $verified = \QaAuditEvidenceVault::verify($this->directory);
        $this->assertSame('interrupted', $verified['state'], 'Preserving a leftover never turns the run into accepted evidence.');
        $this->assertSame([], $verified['leftovers']);
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::assertComplete($this->directory)));
        // An interrupted run cannot be continued, only reviewed and re-executed.
        $this->assertTrue($this->refuses(fn () => $this->reopen((string) $verified['head'])));
    }

    public function test_manifest_write_leftover_is_detected(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        unset($vault);
        $next = $this->directory.'/manifest.json.next';
        file_put_contents($next, '{}');
        chmod($next, 0600);
        $this->assertSame('interrupted', \QaAuditEvidenceVault::verify($this->directory)['state']);
        $this->assertTrue($this->refuses(fn () => \QaAuditEvidenceVault::open($this->directory, self::RUN.':0:'.str_repeat('a', 64))));
        $sha = (string) hash_file('sha256', $next);
        \QaAuditEvidenceVault::preserveInterrupted($this->directory, 'recovery-approval-02', ['manifest.json.next' => $sha]);
        $this->assertFileExists($this->directory.'/interrupted-manifest.json.next-'.$sha);
        $this->assertSame('interrupted', \QaAuditEvidenceVault::verify($this->directory)['state']);
    }

    public function test_verify_is_read_only_and_never_repairs(): void
    {
        $vault = $this->completeRun();
        unset($vault);
        $before = $this->snapshot();
        \QaAuditEvidenceVault::verify($this->directory);
        $this->assertSame($before, $this->snapshot());
        unlink($this->directory.'/result.json');
        $this->assertSame('incomplete', \QaAuditEvidenceVault::verify($this->directory)['state']);
        $this->assertFileDoesNotExist($this->directory.'/result.json');
    }

    public function test_junit_must_be_plain_xml(): void
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        $vault->checkpoint('launch', 'apply-and-test', $this->source('launch', $this->launch()));
        $vault->checkpoint('baseline', 'apply-and-test', $this->source('baseline', $this->baseline()));
        $vault->checkpoint('testing', 'apply-and-test', $this->source('testing', $this->testing()));
        foreach ([
            'not xml' => 'plain text',
            'doctype' => '<?xml version="1.0"?><!DOCTYPE testsuites [<!ENTITY x "y">]><testsuites/>',
            'missing root' => '<?xml version="1.0"?><testsuite/>',
        ] as $label => $bytes) {
            $this->assertTrue($this->refuses(fn () => $vault->checkpoint('junit', 'apply-and-test', $this->source('junit', $bytes))), $label);
        }
    }

    public function test_file_has_no_entry_point_and_no_database_code(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa-audit-evidence-vault.php');
        foreach (['new PDO', 'PDO(', 'mysqli', 'curl_', 'docker', 'fsockopen', 'stream_socket_client', '$_SERVER', 'exit('] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        $this->assertStringNotContainsString('SCRIPT_FILENAME', $source);
        $cli = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa-audit-evidence.php');
        $this->assertStringContainsString("require_once __DIR__.'/qa-audit-evidence-vault.php'", $cli);
        foreach (['new PDO', 'mysqli', 'curl_', 'docker '] as $needle) {
            $this->assertStringNotContainsString($needle, $cli, $needle);
        }
    }

    private function completeRun(): \QaAuditEvidenceVault
    {
        $vault = \QaAuditEvidenceVault::initialize($this->directory, self::RUN, self::APPROVAL);
        foreach ($this->artifacts() as $artifact => $bytes) {
            $vault->checkpoint($artifact, 'apply-and-test', $this->source($artifact, $bytes));
        }

        return $vault;
    }

    private function reopen(string $head): \QaAuditEvidenceVault
    {
        return \QaAuditEvidenceVault::open($this->directory, $head);
    }

    /** @return array<string, string> */
    private function artifacts(): array
    {
        return [
            'launch' => $this->launch(),
            'baseline' => $this->baseline(),
            'testing' => $this->testing(),
            'junit' => $this->junit(),
            'result' => $this->resultArtifact(),
        ];
    }

    /** @param array<string, string> $overrides */
    private function launch(array $overrides = []): string
    {
        return json_encode(array_merge(['mode' => 'apply-and-test', 'run_uuid' => self::RUN,
            'approval_id' => self::APPROVAL, 'phase' => 'launch'], $overrides), JSON_THROW_ON_ERROR);
    }

    private function baseline(): string
    {
        return json_encode([
            'schema' => ['migrations' => 'CREATE TABLE `migrations` (`id` int unsigned NOT NULL AUTO_INCREMENT, `migration` varchar(255) NOT NULL, `batch` int NOT NULL)', 'users' => 'CREATE TABLE `users` (`id` bigint unsigned NOT NULL, `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL)'],
            'counts' => ['migrations' => 1, 'users' => 0],
            'migrations' => [['id' => 1, 'migration' => '0001_01_01_000000_create_users_table', 'batch' => 1]],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    private function testing(): string
    {
        return json_encode(['run_uuid' => self::RUN, 'users_max' => '0'], JSON_THROW_ON_ERROR);
    }

    private function junit(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<testsuites tests="22" assertions="123" failures="0" errors="0" skipped="0">'
            .'<testsuite name="SecurityAuditTest" tests="22" assertions="123" failures="0" errors="0" skipped="0"><testcase class="Tests\\Feature\\SecurityAuditTest" name="test_ledger"/></testsuite></testsuites>';
    }

    private function resultArtifact(): string
    {
        return json_encode(['tests' => 22, 'assertions' => 123, 'failures' => 0, 'errors' => 0,
            'qa_capabilities' => ['select' => true], 'deployment_append_only' => 'NOT VERIFIED'], JSON_THROW_ON_ERROR);
    }

    private function source(string $artifact, string $bytes): string
    {
        $path = $this->sources.'/'.$artifact.'-'.bin2hex(random_bytes(4)).'-'.\QaAuditEvidenceVault::FILES[$artifact];
        file_put_contents($path, $bytes);
        chmod($path, 0600);

        return $path;
    }

    /** @return array<string, string> */
    private function snapshot(): array
    {
        $hashes = [];
        foreach (glob($this->directory.'/{,.}*', GLOB_BRACE) ?: [] as $path) {
            if (is_file($path)) {
                $hashes[basename($path)] = hash_file('sha256', $path);
            }
        }
        ksort($hashes);

        return $hashes;
    }

    private function refuses(callable $callable): bool
    {
        try {
            $callable();
        } catch (RuntimeException) {
            return true;
        }

        return false;
    }
}
