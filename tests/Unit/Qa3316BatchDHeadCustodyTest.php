<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Offline only: synthetic, canonical head journals in a private durable scratch directory.
 * Ownership is synthetic metadata over real files (the test account plays the custody owner
 * and a fictitious UID plays the runner); no account, ownership or permission on the host is
 * changed. No database, Docker, application boot, ledger open or Batch D execution.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316BatchDHeadCustodyTest extends TestCase
{
    private const LEDGER = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const RUN = '11111111-1111-4111-8111-111111111111';

    private const OWNER = 61000;

    private const RUNNER_UID = 62000;

    private string $directory;

    /** @var Closure(string, int): int maps a real owner UID to the synthetic one */
    private \Closure $uid;

    /** @var Closure(string): bool what the synthetic runner could write */
    private \Closure $writable;

    /** @var Closure(string, array<string, int>): array<string, int> */
    private \Closure $tamper;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-head-custody.php';
        $home = (string) getenv('HOME');
        $this->assertTrue($home !== '' && is_dir($home.'/.cache'));
        $this->directory = $home.'/.cache/uim-qa3316-heads-'.bin2hex(random_bytes(6));
        mkdir($this->directory, 0700);
        chmod($this->directory, 0700);
        // The real owner of these files plays the custody owner; the runner is someone else.
        $real = posix_getuid();
        $this->uid = fn (string $path, int $uid): int => $uid === $real ? self::OWNER : $uid;
        $this->writable = fn (string $path): bool => false;
        $this->tamper = fn (string $path, array $stat): array => $stat;
    }

    private function policy(?int $owner = null, ?int $runner = null): \Qa3316BatchDHeadCustodyPolicy
    {
        return \Qa3316BatchDHeadCustodyPolicy::synthetic($owner ?? self::OWNER, $runner ?? self::RUNNER_UID, function (string $path): array|false {
            clearstatcache(true, $path);
            $stat = file_exists($path) || is_link($path) ? lstat($path) : false;
            if ($stat === false) {
                return false;
            }
            $stat['uid'] = ($this->uid)($path, $stat['uid']);

            return ($this->tamper)($path, $stat);
        }, fn (string $path): bool => ($this->writable)($path));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/{,.}*', GLOB_BRACE) ?: [] as $path) {
            if (! in_array(basename($path), ['.', '..'], true) && is_file($path)) {
                unlink($path);
            }
        }
        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    public function test_one_owner_approved_transition_is_the_only_accepted_head(): void
    {
        $head = $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001')]);
        $result = \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN);
        $this->assertSame(self::LEDGER, $result['ledger_id']);
        $this->assertSame($head, $result['head']);
        $this->assertSame(1, $result['transitions']);

        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $this->head('2'), self::RUN)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, '22222222-2222-4222-9222-222222222222')));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN, time() - 7200)));
    }

    public function test_a_longer_chain_accepts_only_its_last_transition(): void
    {
        $first = $this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001');
        [, $firstDigest] = $first;
        $second = $this->line(1, $firstDigest, $this->head('3'), '4', self::RUN, 'batchd-head-0002');
        $latest = $this->write([$first, $second]);
        $this->assertSame($latest, \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $latest, self::RUN)['head']);
        $this->assertSame(1, \Qa3316BatchDHeadCustody::inspect($this->policy(), $this->directory)['heads'][1]['sequence']);
        // A declared head that was approved earlier is a rollback, not an alternative.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $this->head('3'), self::RUN)));
    }

    public function test_missing_file_and_directory_refuse(): void
    {
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $this->head('3'), self::RUN)));
        $this->assertFalse(\Qa3316BatchDHeadCustody::inspect($this->policy(), $this->directory)['valid']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory.'-missing', $this->head('3'), self::RUN)));
    }

    public function test_malformed_and_non_canonical_lines_refuse(): void
    {
        $line = $this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001')[0];
        foreach ([
            'not json' => "not json\n",
            'missing newline' => rtrim($line, "\n"),
            'blank line' => $line."\n\n",
            'extra field' => str_replace('"format":', '"extra":1,"format":', $line)."\n",
            'pretty printed' => json_encode(json_decode($line, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n",
            'flipped digest' => str_replace('"line_digest":"', '"line_digest":"x', $line)."\n",
            'truncated' => substr($line, 0, -10),
        ] as $label => $bytes) {
            $this->put($bytes);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $this->head('3'), self::RUN)), $label);
            $this->assertFalse(\Qa3316BatchDHeadCustody::inspect($this->policy(), $this->directory)['valid'], $label);
        }
    }

    public function test_chain_conflicts_rollback_and_reused_approvals_refuse(): void
    {
        $first = $this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001');
        $cases = [
            'broken previous' => [$first, $this->line(1, str_repeat('b', 64), $this->head('3'), '4', self::RUN, 'batchd-head-0002')],
            'duplicate sequence' => [$first, $this->line(0, $first[1], $this->head('3'), '4', self::RUN, 'batchd-head-0002')],
            'unlinked from' => [$first, $this->line(1, $first[1], $this->head('9'), '4', self::RUN, 'batchd-head-0002')],
            'generation rollback' => [$first, $this->line(1, $first[1], $this->head('3'), '2', self::RUN, 'batchd-head-0002')],
            'repeated generation' => [$first, $this->line(1, $first[1], $this->head('3'), '3', self::RUN, 'batchd-head-0002')],
            'reused approval' => [$first, $this->line(1, $first[1], $this->head('3'), '4', self::RUN, 'batchd-head-0001')],
        ];
        foreach ($cases as $label => [$one, $two]) {
            $this->put($one[0]."\n".$two[0]."\n");
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $two[2] ?? $this->head('4'), self::RUN)), $label);
        }
    }

    public function test_a_second_ledger_identity_refuses(): void
    {
        $first = $this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001');
        $foreign = \Qa3316BatchDHeadCustody::renderLine('bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb', 1, $first[1], $this->head('3'), 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb:4:'.str_repeat('c', 64), self::RUN, 'batchd-head-0002');
        $this->put($first[0]."\n".$foreign['line']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb:4:'.str_repeat('c', 64), self::RUN)));
        $this->assertFalse(\Qa3316BatchDHeadCustody::inspect($this->policy(), $this->directory)['valid']);
    }

    public function test_a_self_consistent_replacement_journal_for_another_head_is_refused(): void
    {
        // The runner rewrites the whole journal consistently for a head it chose itself. The
        // chain is valid; only the owner-recorded head detects the replacement.
        $recorded = $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001')]);
        $replacement = $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '5', '22222222-2222-4222-9222-222222222222', 'batchd-head-0009')]);
        $this->assertNotSame($recorded, $replacement);
        $this->assertTrue(\Qa3316BatchDHeadCustody::inspect($this->policy(), $this->directory)['valid']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $recorded, self::RUN)));
        $this->assertSame($replacement, \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $replacement, '22222222-2222-4222-9222-222222222222')['head']);
    }

    public function test_untrusted_locations_and_modes_refuse(): void
    {
        $head = $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001')]);
        $journal = $this->directory.'/heads.jsonl';
        // Readable by the runner, writable by nobody but the owner: accepted.
        foreach ([[0755, 0644], [0750, 0640], [0555, 0444], [0700, 0600]] as [$directoryMode, $fileMode]) {
            chmod($this->directory, $directoryMode);
            chmod($journal, $fileMode);
            $this->assertSame($head, \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN)['head'], decoct($directoryMode).'/'.decoct($fileMode));
        }
        // Group- or world-writable custody, executable or set-id journals: refused.
        foreach ([[0775, 0644], [0757, 0644], [0755, 0664], [0755, 0646], [0755, 0744], [01777, 0644], [0755, 04644]] as [$directoryMode, $fileMode]) {
            chmod($this->directory, $directoryMode);
            chmod($journal, $fileMode);
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN)), decoct($directoryMode).'/'.decoct($fileMode));
        }
        chmod($this->directory, 0700);
        chmod($journal, 0600);
        $link = $this->directory.'-link';
        symlink($this->directory, $link);
        try {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $link, $head, self::RUN)));
        } finally {
            unlink($link);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), '/tmp/opencode', $head, self::RUN)));
    }

    public function test_a_separate_owner_is_required_and_runner_or_foreign_ownership_refuses(): void
    {
        $head = $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001')]);
        $this->assertSame($head, \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN)['head']);

        // The policy itself refuses same-UID, root or unconfigured ownership.
        foreach (['same uid' => [self::RUNNER_UID, self::RUNNER_UID], 'root owner' => [0, self::RUNNER_UID], 'root runner' => [self::OWNER, 0]] as $label => [$owner, $runner]) {
            $this->assertTrue($this->refuses(fn () => $this->policy($owner, $runner)), $label);
        }
        foreach (['', '0', '-1', '61000 ', '0x1', '01', 'owner', '12345678901'] as $configured) {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustodyPolicy::live($configured)), var_export($configured, true));
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustodyPolicy::live((string) posix_getuid())), 'live same-uid');

        $journal = $this->directory.'/heads.jsonl';
        $cases = [
            'journal owned by the runner' => fn (string $path, int $uid): int => $path === $journal ? self::RUNNER_UID : ($uid === posix_getuid() ? self::OWNER : $uid),
            'directory owned by the runner' => fn (string $path, int $uid): int => $path === $this->directory ? self::RUNNER_UID : ($uid === posix_getuid() ? self::OWNER : $uid),
            'ancestor owned by the runner' => fn (string $path, int $uid): int => $path === dirname($this->directory) ? self::RUNNER_UID : ($uid === posix_getuid() ? self::OWNER : $uid),
            'journal owned by an unexpected uid' => fn (string $path, int $uid): int => $path === $journal ? 63000 : ($uid === posix_getuid() ? self::OWNER : $uid),
            'directory owned by an unexpected uid' => fn (string $path, int $uid): int => $path === $this->directory ? 63000 : ($uid === posix_getuid() ? self::OWNER : $uid),
            'everything owned by the runner (old same-UID model)' => fn (string $path, int $uid): int => $uid === posix_getuid() ? self::RUNNER_UID : $uid,
        ];
        foreach ($cases as $label => $mapping) {
            $this->uid = $mapping;
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN)), $label);
            $this->assertFalse(\Qa3316BatchDHeadCustody::inspect($this->policy(), $this->directory)['valid'], $label);
        }
    }

    public function test_runner_writable_custody_and_substituted_journals_refuse(): void
    {
        $head = $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001')]);
        $journal = $this->directory.'/heads.jsonl';
        // Write access through an ACL or group the mode bits do not show.
        foreach ([$this->directory, $journal] as $target) {
            $this->writable = fn (string $path): bool => $path === $target;
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN)), basename($target));
        }
        $this->writable = fn (string $path): bool => false;

        // The checked journal is not the opened one (replaced between check and open).
        $this->tamper = fn (string $path, array $stat): array => $path === $journal ? array_replace($stat, ['ino' => $stat['ino'] + 1]) : $stat;
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN)));
        $this->tamper = fn (string $path, array $stat): array => $stat;

        // A symlink or a second hard link in place of the journal.
        $real = $this->directory.'/real.jsonl';
        rename($journal, $real);
        symlink($real, $journal);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN)), 'symlinked journal');
        unlink($journal);
        link($real, $journal);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN)), 'hard-linked journal');
        unlink($real);
        $this->assertSame($head, \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $head, self::RUN)['head']);
    }

    public function test_missing_approvals_and_unapproved_heads_refuse(): void
    {
        [$encoded] = $this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001');
        $line = json_decode(rtrim($encoded, "\n"), true, 16, JSON_THROW_ON_ERROR);
        foreach (['approval id removed' => fn (array $l): array => array_diff_key($l, ['approval_id' => true]),
            'approval id empty' => fn (array $l): array => array_replace($l, ['approval_id' => '']),
            'approval time removed' => fn (array $l): array => array_diff_key($l, ['approved_at' => true])] as $label => $change) {
            $changed = $change($line);
            $changed['line_digest'] = hash('sha256', \Qa3316BatchDHeadCustody::FORMAT."\n".json_encode(array_diff_key($changed, ['line_digest' => true]), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
            $this->put(json_encode($changed, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n");
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $this->head('3'), self::RUN)), $label);
        }
        // A ledger head the owner never appended is not approved, even with a valid journal.
        $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001')]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, $this->head('4'), self::RUN)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->policy(), $this->directory, self::LEDGER.':3:'.str_repeat('b', 64), self::RUN)));
    }

    public function test_the_custody_class_has_no_write_path(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-head-custody.php');
        foreach (["'w'", "'a'", "'x'", "'c'", "'r+'", 'file_put_contents', 'fwrite', 'unlink(', 'rename(', 'chmod(', 'mkdir(', 'touch(', 'new PDO', 'mysqli', 'curl_', 'exit(', '$_SERVER', '$argv'] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        $this->assertStringContainsString('fopen($path, \'rb\')', $source);
        // The runtime paths use only live(), never the offline synthetic metadata source.
        foreach (['scripts/qa/qa3316-batch-d-arming.php', 'scripts/qa/qa3316-batch-d-run.php', 'scripts/qa/test-batch-d.sh'] as $file) {
            $runtime = (string) file_get_contents(dirname(__DIR__, 2).'/'.$file);
            $this->assertStringNotContainsString('synthetic(', $runtime, $file);
            $this->assertStringNotContainsString('renderLine(', $runtime, $file);
            $this->assertStringNotContainsString('heads.jsonl\', \'a', $runtime, $file);
        }
        foreach (['scripts/qa/qa3316-batch-d-arming.php', 'scripts/qa/qa3316-batch-d-run.php'] as $file) {
            $this->assertStringContainsString("Qa3316BatchDHeadCustodyPolicy::live(self::env('UIM_QA_BATCHD_HEAD_OWNER_UID'))", (string) file_get_contents(dirname(__DIR__, 2).'/'.$file), $file);
        }
        $this->assertStringContainsString('public static function renderLine', $source);
        $this->assertStringContainsString('public static function assertApprovedHead', $source);
    }

    public function test_rendered_lines_are_canonical_and_deterministic(): void
    {
        $rendered = \Qa3316BatchDHeadCustody::renderLine(self::LEDGER, 0, \Qa3316BatchDHeadCustody::GENESIS, '', $this->head('3'), self::RUN, 'batchd-head-0001');
        $this->assertStringEndsWith("\n", $rendered['line']);
        $decoded = json_decode(rtrim($rendered['line'], "\n"), true, 16, JSON_THROW_ON_ERROR);
        $this->assertSame($rendered['line_digest'], \Qa3316BatchDHeadCustody::digest($decoded));
        $this->assertSame($rendered['line'], json_encode($decoded, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n");
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::renderLine(self::LEDGER, 0, \Qa3316BatchDHeadCustody::GENESIS, '', 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb:3:'.str_repeat('a', 64), self::RUN, 'batchd-head-0001')));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::renderLine(self::LEDGER, 0, \Qa3316BatchDHeadCustody::GENESIS, '', $this->head('3'), 'not-a-uuid', 'batchd-head-0001')));
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function line(int $sequence, string $previous, string $from, string $generation, string $run, string $approval): array
    {
        $head = $this->head($generation);
        $rendered = \Qa3316BatchDHeadCustody::renderLine(self::LEDGER, $sequence, $previous, $from, $head, $run, $approval);

        return [$rendered['line'], $rendered['line_digest'], $head];
    }

    private function head(string $generation): string
    {
        return self::LEDGER.':'.$generation.':'.str_repeat('a', 64);
    }

    /** @param list<array{0: string, 1: string, 2: string}> $lines */
    private function write(array $lines): string
    {
        $this->put(implode('', array_column($lines, 0)));
        $latest = $lines[count($lines) - 1];

        return $latest[2];
    }

    private function put(string $bytes): void
    {
        $path = $this->directory.'/heads.jsonl';
        if (file_exists($path)) {
            unlink($path);
        }
        file_put_contents($path, $bytes);
        chmod($path, 0600);
    }

    private function refuses(callable $callable): bool
    {
        try {
            $callable();
        } catch (\Throwable) {
            return true;
        }

        return false;
    }
}
