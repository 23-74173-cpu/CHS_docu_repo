<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Phase 8.10 E2: offline contract for the owner-issued Batch D approval token.
 *
 * Every token here is a synthetic private file owned by the current test user. A short-lived
 * child PHP process opens the file as descriptor 3 and calls the reviewed reader; nothing reads
 * the real custody tree, mints an approval, connects to MySQL/Docker or starts the runner.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316BatchDOwnerTokenTest extends TestCase
{
    private const RUN = '11111111-1111-4111-8111-111111111111';

    private const SCRIPT = <<<'PHP'
<?php
require $argv[1].'/scripts/qa/qa3316-batch-d.php';
require $argv[1].'/scripts/qa/qa3316-batch-d-owner-token.php';
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
try {
    $token = Qa3316BatchDOwnerToken::read(3, $input['owner'], $input['approval'], $input['expires'], $input['expect'], $input['now']);
    fwrite(STDOUT, json_encode(['ok' => true, 'approval_id' => $token['approval_id']], JSON_THROW_ON_ERROR));
} catch (Throwable) {
    fwrite(STDOUT, json_encode(['ok' => false]));
}
PHP;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-batch-d-owner-token.php';
    }

    private function token(array $overrides = []): array
    {
        $now = time();
        $token = [
            'format' => \Qa3316BatchDOwnerToken::FORMAT,
            'approval_id' => 'BD-TRANSITION-C01a0-'.gmdate('Ymd\THis\Z', $now).'-abcdef12',
            'kind' => 'TRANSITION',
            'case' => 1,
            'attempt' => 0,
            'schema' => \Qa3316BatchD::schemaFor(1, 0),
            'transition' => 'created',
            'run_uuid' => self::RUN,
            'source_sha256' => str_repeat('b', 64),
            'owner_uid' => posix_geteuid(),
            'issued_at' => gmdate('Y-m-d\TH:i:s\Z', $now),
            'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $now + 3600),
            'nonce' => str_repeat('a', 32),
            'authorization' => 'E2-TOKEN-TEST',
        ];
        self::assertSame(\Qa3316BatchDOwnerToken::KEYS, array_keys($token));

        return array_replace($token, $overrides);
    }

    /** @return array{ok: bool, approval_id?: string} */
    private function readToken(array $token, array $expect, int $mode = 0600, ?int $owner = null): array
    {
        $path = tempnam(sys_get_temp_dir(), 'bd-token-');
        self::assertIsString($path);
        file_put_contents($path, json_encode($token, JSON_THROW_ON_ERROR));
        chmod($path, $mode);
        $script = tempnam(sys_get_temp_dir(), 'bd-token-reader-');
        self::assertIsString($script);
        file_put_contents($script, self::SCRIPT);
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'], 3 => ['file', $path, 'r']];
        $process = proc_open([PHP_BINARY, '-n', $script, dirname(__DIR__, 2)], $descriptors, $pipes);
        self::assertIsResource($process);
        try {
            fwrite($pipes[0], json_encode([
                'owner' => $owner ?? posix_geteuid(),
                'approval' => $token['approval_id'],
                'expires' => $token['expires_at'],
                'expect' => $expect,
                'now' => time(),
            ], JSON_THROW_ON_ERROR));
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($process));
        } finally {
            @unlink($path);
            @unlink($script);
        }
        $result = json_decode((string) $stdout, true);
        if (! is_array($result) || ! array_key_exists('ok', $result)) {
            throw new RuntimeException('token reader child failed');
        }

        return $result;
    }

    public function test_a_well_formed_transition_token_is_read(): void
    {
        $token = $this->token();
        $result = $this->readToken($token, ['kind' => 'TRANSITION', 'transition' => 'created', 'case' => 1,
            'attempt' => 0, 'schema' => \Qa3316BatchD::schemaFor(1, 0), 'run_uuid' => self::RUN,
            'source_sha256' => str_repeat('b', 64)]);
        self::assertTrue($result['ok']);
        self::assertSame($token['approval_id'], $result['approval_id']);
    }

    public function test_an_expired_token_is_refused(): void
    {
        $now = time();
        $token = $this->token(['issued_at' => gmdate('Y-m-d\TH:i:s\Z', $now - 3600),
            'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $now - 1)]);
        self::assertFalse($this->readToken($token, ['kind' => 'TRANSITION'])['ok']);
    }

    public function test_a_window_longer_than_one_hour_is_refused(): void
    {
        $now = time();
        $token = $this->token(['issued_at' => gmdate('Y-m-d\TH:i:s\Z', $now),
            'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $now + 3601)]);
        self::assertFalse($this->readToken($token, ['kind' => 'TRANSITION'])['ok']);
    }

    public function test_a_token_for_another_kind_is_refused(): void
    {
        self::assertFalse($this->readToken($this->token(), ['kind' => 'BASELINE'])['ok']);
    }

    public function test_a_token_for_another_case_is_refused(): void
    {
        self::assertFalse($this->readToken($this->token(), ['case' => 2])['ok']);
    }

    public function test_a_token_for_another_owner_is_refused(): void
    {
        self::assertFalse($this->readToken($this->token(), ['kind' => 'TRANSITION'], 0600, posix_geteuid() + 1)['ok']);
    }

    public function test_a_world_readable_token_is_refused(): void
    {
        self::assertFalse($this->readToken($this->token(), ['kind' => 'TRANSITION'], 0644)['ok']);
    }

    public function test_an_unbound_run_uuid_is_refused(): void
    {
        self::assertFalse($this->readToken($this->token(['run_uuid' => 'not-a-uuid']), ['kind' => 'TRANSITION'])['ok']);
    }

    public function test_an_extra_key_is_refused(): void
    {
        $token = $this->token();
        $token['extra'] = 'x';
        self::assertFalse($this->readToken($token, ['kind' => 'TRANSITION'])['ok']);
    }

    public function test_a_state_init_token_has_no_case_binding(): void
    {
        $now = time();
        $token = $this->token([
            'approval_id' => 'BD-STATE_INIT-STATE-INIT-'.gmdate('Ymd\THis\Z', $now).'-abcdef12',
            'kind' => 'STATE_INIT',
            'transition' => 'initialize',
            'case' => 0,
            'attempt' => 0,
            'schema' => '',
            'run_uuid' => '',
        ]);
        $result = $this->readToken($token, ['kind' => 'STATE_INIT', 'transition' => 'initialize']);
        self::assertTrue($result['ok']);
    }

    public function test_a_state_init_token_with_a_case_binding_is_refused(): void
    {
        $token = $this->token(['kind' => 'STATE_INIT', 'transition' => 'initialize', 'case' => 1]);
        self::assertFalse($this->readToken($token, ['kind' => 'STATE_INIT'])['ok']);
    }
}
