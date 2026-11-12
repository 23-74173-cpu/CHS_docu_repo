<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Phase 8.10 SR-02: offline review of the prepared Batch D result, witness-handoff and
 * revocation-receipt contracts. No database, Docker, application boot, ledger write or case
 * execution; every fixture is synthetic.
 */
final class Qa3316BatchDLifecycleTest extends TestCase
{
    private const NOW = 1_800_000_000;

    private const SOURCE = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const RUN = '11111111-1111-4111-8111-111111111111';

    private const LEDGER = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    private const BEFORE = self::LEDGER.':0:cccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccc';

    private const AFTER = self::LEDGER.':1:dddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddd';

    private const USAGE = 'GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`%`';

    private const EXTRA_GRANT = 'GRANT SELECT ON `test\\_uim\\_qa3316\\_batchd\\_c01`.* TO `uim_qa3316_batchd`@`%`';

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-arming.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-baseline.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-lifecycle.php';
    }

    public function test_a_runner_result_binds_one_case_source_and_exactly_one_state_generation(): void
    {
        $plan = $this->plan();
        $result = $this->caseResult();
        \Qa3316BatchDLifecycle::assertResult($result, $plan, self::SOURCE, self::BEFORE, self::NOW);

        foreach ([
            'format' => ['format' => 'uim-qa3316-batchd-result-v0'],
            'case' => ['case' => 2],
            'attempt' => ['attempt' => 1],
            'schema' => ['schema' => 'test_uim_qa3316_batchd_c02'],
            'run uuid' => ['run_uuid' => '22222222-2222-4222-8222-222222222222'],
            'source' => ['source_sha256' => str_repeat('b', 64)],
            'head before foreign' => ['head_before' => self::LEDGER.':0:'.str_repeat('e', 64)],
            'head after syntax' => ['head_after' => 'not-a-head'],
            'head after ledger' => ['head_after' => str_repeat('e', 32).':1:'.str_repeat('d', 64)],
            'head generation skipped' => ['head_after' => self::LEDGER.':2:'.str_repeat('d', 64)],
            'exit status negative' => ['exit_status' => -1],
            'exit status high' => ['exit_status' => 256],
            'future finish' => ['finished_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW + 3600)],
            'local time' => ['finished_at' => gmdate('Y-m-d\TH:i:s', self::NOW)],
            'witness claimed' => ['witness' => 'collected'],
            'extra key' => ['evidence' => 'none'],
        ] as $label => $change) {
            $tampered = $result;
            foreach ($change as $key => $value) {
                $tampered[$key] = $value;
            }
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::assertResult($tampered, $plan, self::SOURCE, self::BEFORE, self::NOW)), $label);
        }
        unset($result['witness']);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::assertResult($result, $plan, self::SOURCE, self::BEFORE, self::NOW)));
    }

    public function test_the_witness_handoff_cannot_claim_evidence_while_collection_is_disabled(): void
    {
        $result = $this->caseResult();
        $bytes = \Qa3316BatchDLifecycle::encode($result);
        $sha = hash('sha256', $bytes);
        $handoff = $this->witness($sha);
        \Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, $sha, self::NOW);
        $this->assertSame($sha, hash('sha256', $bytes));

        foreach ([
            'format' => ['format' => 'uim-qa3316-batchd-witness-handoff-v2'],
            'collector' => ['collector' => 'enabled'],
            'status' => ['status' => 'collected'],
            'result hash' => ['result_sha256' => str_repeat('e', 64)],
            'head' => ['ledger_head' => self::BEFORE],
            'schema' => ['schema' => 'test_uim_qa3316_batchd_c02'],
            'run uuid' => ['run_uuid' => '22222222-2222-4222-8222-222222222222'],
            'future' => ['created_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW + 3600)],
            'extra key' => ['evidence' => 'snapshot'],
        ] as $label => $change) {
            $tampered = $handoff;
            foreach ($change as $key => $value) {
                $tampered[$key] = $value;
            }
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::assertWitnessHandoff($tampered, $result, $sha, self::NOW)), $label);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $result, str_repeat('f', 64), self::NOW)));
        // The hash must be of exactly this result, and the handoff cannot predate it.
        $other = array_replace($result, ['exit_status' => 1]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::assertWitnessHandoff($handoff, $other, $sha, self::NOW)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::witnessHandoff($result, str_repeat('f', 64), $this->utc(self::NOW))));
        $early = array_replace($handoff, ['created_at' => $this->utc(self::NOW - 60)]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::assertWitnessHandoff($early, $result, $sha, self::NOW)));
    }

    public function test_revocation_requires_a_closed_session_usage_only_and_both_handoff_hashes(): void
    {
        $result = $this->caseResult();
        $resultSha = hash('sha256', \Qa3316BatchDLifecycle::encode($result));
        $witness = $this->witness($resultSha);
        $witnessSha = hash('sha256', \Qa3316BatchDLifecycle::encode($witness));
        $receipt = \Qa3316BatchDLifecycle::revocation($result, $resultSha, $witnessSha, [self::USAGE], $this->utc(self::NOW));
        \Qa3316BatchDLifecycle::assertRevocation($receipt, $result, $resultSha, $witness, self::NOW);

        foreach ([
            'format' => ['format' => 'uim-qa3316-batchd-revocation-v2'],
            'session still open' => ['session_closed' => false],
            'schema' => ['schema' => 'test_uim_qa3316_batchd_c02'],
            'run uuid' => ['run_uuid' => '22222222-2222-4222-8222-222222222222'],
            'result hash' => ['result_sha256' => str_repeat('e', 64)],
            'witness hash' => ['witness_sha256' => str_repeat('f', 64)],
            'leftover grant' => ['grants' => [self::USAGE, self::EXTRA_GRANT]],
            'no usage' => ['grants' => []],
            'future' => ['revoked_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW + 3600)],
            'before finish' => ['revoked_at' => gmdate('Y-m-d\TH:i:s\Z', self::NOW - 3600)],
            'local time' => ['revoked_at' => gmdate('Y-m-d\TH:i:s', self::NOW)],
            'extra key' => ['evidence' => 'reviewed'],
        ] as $label => $change) {
            $tampered = $receipt;
            foreach ($change as $key => $value) {
                $tampered[$key] = $value;
            }
            $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::assertRevocation($tampered, $result, $resultSha, $witness, self::NOW)), $label);
        }
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::assertRevocation($receipt, $result, str_repeat('e', 64), $witness, self::NOW)));
        // The witness handoff is re-verified, not trusted by hash: a tampered handoff with a
        // receipt rebuilt over its hash still refuses.
        $claimed = array_replace($witness, ['status' => 'collected']);
        $rebuilt = \Qa3316BatchDLifecycle::revocation($result, $resultSha, hash('sha256', \Qa3316BatchDLifecycle::encode($claimed)), [self::USAGE], $this->utc(self::NOW));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::assertRevocation($rebuilt, $result, $resultSha, $claimed, self::NOW)));
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::revocation($result, 'not-a-hash', $witnessSha, [self::USAGE], $this->utc(self::NOW))));
    }

    public function test_a_receipt_alone_closes_no_case_and_a_clean_run_never_closes_without_a_witness(): void
    {
        $failed = array_replace($this->caseResult(), ['exit_status' => 1]);
        $failedSha = hash('sha256', \Qa3316BatchDLifecycle::encode($failed));
        $failedWitness = \Qa3316BatchDLifecycle::witnessHandoff($failed, $failedSha, $this->utc(self::NOW));
        $receipt = \Qa3316BatchDLifecycle::revocation($failed, $failedSha, hash('sha256', \Qa3316BatchDLifecycle::encode($failedWitness)), [self::USAGE], $this->utc(self::NOW));
        // The owner's receipt alone no longer closes even a failed case: an independent
        // post-revoke observation is required (Qa3316BatchDWitnessTest covers the accepted path).
        \Qa3316BatchDLifecycle::assertRevocation($receipt, $failed, $failedSha, $failedWitness, self::NOW);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($receipt, $failed, $failedSha, $failedWitness, self::NOW)));
        $this->assertContains('failed-revoked', \Qa3316BatchD::TRANSITIONS['failed']);

        // A clean run is `ran`; `ran` cannot reach `revoked` without `witnessed`, which needs
        // verified witness evidence that this receipt does not carry.
        $clean = $this->caseResult();
        $cleanSha = hash('sha256', \Qa3316BatchDLifecycle::encode($clean));
        $cleanWitness = $this->witness($cleanSha);
        $cleanReceipt = \Qa3316BatchDLifecycle::revocation($clean, $cleanSha, hash('sha256', \Qa3316BatchDLifecycle::encode($cleanWitness)), [self::USAGE], $this->utc(self::NOW));
        \Qa3316BatchDLifecycle::assertRevocation($cleanReceipt, $clean, $cleanSha, $cleanWitness, self::NOW);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($cleanReceipt, $clean, $cleanSha, $cleanWitness, self::NOW)));
        $this->assertNotContains('revoked', \Qa3316BatchD::TRANSITIONS['ran']);

        $leftover = array_replace($receipt, ['grants' => [self::USAGE, self::EXTRA_GRANT]]);
        $this->assertTrue($this->refuses(fn () => \Qa3316BatchDLifecycle::terminalState($leftover, $failed, $failedSha, $failedWitness, self::NOW)));
    }

    public function test_handoffs_encode_as_canonical_single_documents(): void
    {
        $result = $this->caseResult();
        $bytes = \Qa3316BatchDLifecycle::encode($result);
        $this->assertSame($result, json_decode($bytes, true, 8, JSON_THROW_ON_ERROR));
        $this->assertSame($bytes, \Qa3316BatchDLifecycle::encode($result));
        $this->assertStringNotContainsString("\n", $bytes);
    }

    /** @return array{case: int, attempt: int, schema: string, run_uuid: string} */
    private function plan(): array
    {
        return ['case' => 1, 'attempt' => 0, 'schema' => 'test_uim_qa3316_batchd_c01', 'run_uuid' => self::RUN];
    }

    /** @return array<string, mixed> */
    private function caseResult(): array
    {
        return ['format' => \Qa3316BatchDLifecycle::RESULT_FORMAT, 'case' => 1, 'attempt' => 0,
            'schema' => 'test_uim_qa3316_batchd_c01', 'run_uuid' => self::RUN, 'source_sha256' => self::SOURCE,
            'head_before' => self::BEFORE, 'head_after' => self::AFTER, 'exit_status' => 0,
            'finished_at' => $this->utc(self::NOW), 'witness' => \Qa3316BatchDLifecycle::WITNESS_PENDING];
    }

    /** @return array<string, mixed> */
    private function witness(string $resultSha): array
    {
        return \Qa3316BatchDLifecycle::witnessHandoff($this->caseResult(), $resultSha, $this->utc(self::NOW));
    }

    private function utc(int $timestamp): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', $timestamp);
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
