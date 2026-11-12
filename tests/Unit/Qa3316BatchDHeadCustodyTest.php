<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Offline only: synthetic, canonical head journals in a private durable scratch directory.
 * No database, Docker, application boot, ledger open or Batch D execution.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316BatchDHeadCustodyTest extends TestCase
{
    private const LEDGER = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const RUN = '11111111-1111-4111-8111-111111111111';

    private string $directory;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-head-custody.php';
        $home = (string) getenv('HOME');
        $this->assertTrue($home !== '' && is_dir($home.'/.cache'));
        $this->directory = $home.'/.cache/uim-qa3316-heads-'.bin2hex(random_bytes(6));
        mkdir($this->directory, 0700);
        chmod($this->directory, 0700);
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
        $result = \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $head, self::RUN);
        $this->assertSame(self::LEDGER, $result['ledger_id']);
        $this->assertSame($head, $result['head']);
        $this->assertSame(1, $result['transitions']);

        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $this->head('2'), self::RUN)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $head, '22222222-2222-4222-9222-222222222222')));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $head, self::RUN, time() - 7200)));
    }

    public function test_a_longer_chain_accepts_only_its_last_transition(): void
    {
        $first = $this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001');
        [, $firstDigest] = $first;
        $second = $this->line(1, $firstDigest, $this->head('3'), '4', self::RUN, 'batchd-head-0002');
        $latest = $this->write([$first, $second]);
        $this->assertSame($latest, \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $latest, self::RUN)['head']);
        $this->assertSame(1, \Qa3316BatchDHeadCustody::inspect($this->directory)['heads'][1]['sequence']);
        // A declared head that was approved earlier is a rollback, not an alternative.
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $this->head('3'), self::RUN)));
    }

    public function test_missing_file_and_directory_refuse(): void
    {
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $this->head('3'), self::RUN)));
        $this->assertFalse(\Qa3316BatchDHeadCustody::inspect($this->directory)['valid']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory.'-missing', $this->head('3'), self::RUN)));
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
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $this->head('3'), self::RUN)), $label);
            $this->assertFalse(\Qa3316BatchDHeadCustody::inspect($this->directory)['valid'], $label);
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
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $two[2] ?? $this->head('4'), self::RUN)), $label);
        }
    }

    public function test_a_second_ledger_identity_refuses(): void
    {
        $first = $this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001');
        $foreign = \Qa3316BatchDHeadCustody::renderLine('bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb', 1, $first[1], $this->head('3'), 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb:4:'.str_repeat('c', 64), self::RUN, 'batchd-head-0002');
        $this->put($first[0]."\n".$foreign['line']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb:4:'.str_repeat('c', 64), self::RUN)));
        $this->assertFalse(\Qa3316BatchDHeadCustody::inspect($this->directory)['valid']);
    }

    public function test_a_self_consistent_replacement_journal_for_another_head_is_refused(): void
    {
        // The runner rewrites the whole journal consistently for a head it chose itself. The
        // chain is valid; only the owner-recorded head detects the replacement.
        $recorded = $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001')]);
        $replacement = $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '5', '22222222-2222-4222-9222-222222222222', 'batchd-head-0009')]);
        $this->assertNotSame($recorded, $replacement);
        $this->assertTrue(\Qa3316BatchDHeadCustody::inspect($this->directory)['valid']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $recorded, self::RUN)));
        $this->assertSame($replacement, \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $replacement, '22222222-2222-4222-9222-222222222222')['head']);
    }

    public function test_untrusted_locations_and_modes_refuse(): void
    {
        $head = $this->write([$this->line(0, \Qa3316BatchDHeadCustody::GENESIS, '', '3', self::RUN, 'batchd-head-0001')]);
        chmod($this->directory.'/heads.jsonl', 0644);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $head, self::RUN)));
        chmod($this->directory.'/heads.jsonl', 0400);
        $this->assertSame($head, \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $head, self::RUN)['head']);
        chmod($this->directory, 0755);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $head, self::RUN)));
        chmod($this->directory, 0500);
        $this->assertSame($head, \Qa3316BatchDHeadCustody::assertApprovedHead($this->directory, $head, self::RUN)['head']);
        chmod($this->directory, 0700);
        $link = $this->directory.'-link';
        symlink($this->directory, $link);
        try {
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead($link, $head, self::RUN)));
        } finally {
            unlink($link);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDHeadCustody::assertApprovedHead('/tmp/opencode', $head, self::RUN)));
    }

    public function test_the_custody_class_has_no_write_path(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-head-custody.php');
        foreach (["'w'", "'a'", "'x'", "'c'", "'r+'", 'file_put_contents', 'fwrite', 'unlink(', 'rename(', 'chmod(', 'mkdir(', 'touch(', 'new PDO', 'mysqli', 'curl_', 'exit(', '$_SERVER', '$argv'] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        $this->assertStringContainsString('fopen($path, \'rb\')', $source);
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
