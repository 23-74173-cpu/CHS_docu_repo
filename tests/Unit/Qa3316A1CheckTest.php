<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Phase 8.10 A-1: offline tests of the pure preflight evaluators. Every input is synthetic,
 * captured-output text; nothing connects to Docker or MySQL.
 */
final class Qa3316A1CheckTest extends TestCase
{
    private const SYSTEM = "information_schema\nmysql\nperformance_schema\nsys";

    private const QA = "test_uim_qa3316_browser\ntest_uim_qa3316_browser_write\ntest_uim_qa3316_phpunit";

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-a1-check.php';
    }

    public function test_root_view_accepts_exactly_the_three_recorded_schemas_in_any_order(): void
    {
        $this->assertSame('V-6: exactly the three recorded QA schemas', \Qa3316A1Check::evaluate('schemas', [self::SYSTEM."\n".self::QA."\n"]));
        $shuffled = "test_uim_qa3316_phpunit\nsys\ntest_uim_qa3316_browser\nmysql\ninformation_schema\ntest_uim_qa3316_browser_write\nperformance_schema";
        $this->assertSame('V-6: exactly the three recorded QA schemas', \Qa3316A1Check::evaluate('schemas', [$shuffled]));
    }

    public function test_root_view_refuses_missing_unexpected_and_duplicated_schemas(): void
    {
        foreach (['test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write', 'mysql'] as $missing) {
            $rows = implode("\n", array_diff(explode("\n", self::SYSTEM."\n".self::QA), [$missing]));
            $this->assertSame('V-6-schema-missing', $this->code('schemas', [$rows]), $missing);
        }
        foreach (['test_uim_qa3316_audit', 'test_uim_qa3316_batchd_c01', 'chs_uim', 'test_uim_qa3316_phpunit2', 'Test_uim_qa3316_phpunit'] as $extra) {
            $this->assertSame('V-6-schema-unexpected', $this->code('schemas', [self::SYSTEM."\n".self::QA."\n".$extra]), $extra);
        }
        $this->assertSame('V-6-schema-unexpected', $this->code('schemas', [self::SYSTEM."\n".self::QA."\ntest_uim_qa3316_phpunit"]));
        $this->assertSame('V-6-schema-missing', $this->code('schemas', ['']));
        // Only one QA schema, as an ordinary runner would see it, is not the root view.
        $this->assertSame('V-6-schema-missing', $this->code('schemas', [self::SYSTEM."\ntest_uim_qa3316_phpunit"]));
    }

    public function test_the_account_view_is_exactly_its_own_schema(): void
    {
        $this->assertSame('V-1: uim_qa_phpunit sees exactly test_uim_qa3316_phpunit', \Qa3316A1Check::evaluate('account-schemas', ['uim_qa_phpunit', "test_uim_qa3316_phpunit\n"]));
        foreach (['none' => '', 'other schema' => 'test_uim_qa3316_browser', 'all three' => self::QA,
            'own plus another' => "test_uim_qa3316_phpunit\ntest_uim_qa3316_audit"] as $label => $rows) {
            $this->assertSame('V-1-schema-view', $this->code('account-schemas', ['uim_qa_phpunit', $rows]), $label);
        }
        $this->assertSame('V-1-account', $this->code('account-schemas', ['root', 'test_uim_qa3316_phpunit']));
    }

    public function test_the_shared_single_schema_guard_for_ordinary_runners_is_unchanged(): void
    {
        $preflight = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/qa/preflight.sh');
        $this->assertStringContainsString('if ($schemas !== [getenv("DB_DATABASE")]) {', $preflight);
        $this->assertStringContainsString('throw new RuntimeException("unexpected non-system schemas");', $preflight);
        $this->assertStringNotContainsString('qa3316-a1-check', $preflight);
        $this->assertStringNotContainsString('RECORDED_SCHEMAS', $preflight);
    }

    public function test_docker_context_and_daemon_must_be_local(): void
    {
        $this->assertSame('docker: default context, unix:///var/run/docker.sock', \Qa3316A1Check::evaluate('docker-context', ['', 'default', 'unix:///var/run/docker.sock', 'socket root']));
        $this->assertSame('docker: daemon on joed-host', \Qa3316A1Check::evaluate('docker-daemon', ['joed-host', 'joed-host']));
        foreach ([
            'A1-02-docker-override' => ["DOCKER_HOST=set\n", 'default', 'unix:///var/run/docker.sock', 'socket root'],
            'A1-02-docker-context' => ['', 'remote-builder', 'unix:///var/run/docker.sock', 'socket root'],
            'A1-02-docker-endpoint' => ['', 'default', 'tcp://10.0.0.5:2376', 'socket root'],
            'A1-02-docker-socket' => ['', 'default', 'unix:///var/run/docker.sock', 'socket joed'],
        ] as $code => $arguments) {
            $this->assertSame($code, $this->code('docker-context', $arguments), $code);
        }
        foreach (['DOCKER_CONTEXT', 'DOCKER_CONFIG', 'DOCKER_CERT_PATH', 'DOCKER_TLS', 'DOCKER_TLS_VERIFY'] as $name) {
            $this->assertSame('A1-02-docker-override', $this->code('docker-context', [$name."=set\n", 'default', 'unix:///var/run/docker.sock', 'socket root']), $name);
        }
        foreach (['', 'unix:///run/user/1000/docker.sock', 'ssh://host'] as $endpoint) {
            $this->assertSame('A1-02-docker-endpoint', $this->code('docker-context', ['', 'default', $endpoint, 'socket root']), $endpoint);
        }
        $this->assertSame('A1-02-docker-socket', $this->code('docker-context', ['', 'default', 'unix:///var/run/docker.sock', '']));
        $this->assertSame('A1-02-docker-socket', $this->code('docker-context', ['', 'default', 'unix:///var/run/docker.sock', 'regular file root']));
        $this->assertSame('A1-02-docker-daemon', $this->code('docker-daemon', ['build-server', 'joed-host']));
        $this->assertSame('A1-02-docker-daemon', $this->code('docker-daemon', ['', '']));
        // The variable values are never part of the check or its message.
        try {
            \Qa3316A1Check::evaluate('docker-context', ["DOCKER_HOST=set\n", 'default', 'unix:///var/run/docker.sock', 'socket root']);
        } catch (\A1Refusal $e) {
            $this->assertStringNotContainsString('tcp://', $e->getMessage());
        }
        $this->assertSame(['DOCKER_HOST', 'DOCKER_CONTEXT', 'DOCKER_CONFIG', 'DOCKER_CERT_PATH', 'DOCKER_TLS', 'DOCKER_TLS_VERIFY'], \Qa3316A1Check::DOCKER_OVERRIDES);
    }

    public function test_the_script_must_equal_the_block_in_the_approved_document(): void
    {
        $script = "#!/bin/bash\necho ok\n";
        $document = "# A-1\n\n```text\nbash a1-preflight.sh\n```\n\n```bash\n".$script."```\n";
        $this->assertStringStartsWith('script sha256 '.hash('sha256', $script), \Qa3316A1Check::evaluate('script-binding', [$document, $script]));
        foreach (['edited' => "#!/bin/bash\necho changed\n", 'missing final newline' => "#!/bin/bash\necho ok", 'extra line' => $script."true\n"] as $label => $other) {
            $this->assertSame('A1-03-script-mismatch', $this->code('script-binding', [$document, $other]), $label);
        }
        $this->assertSame('A1-03-script-source', $this->code('script-binding', ["# no script\n", $script]));
        $this->assertSame('A1-03-script-source', $this->code('script-binding', [$document."```bash\necho two\n```\n", $script]));

        // The real A-1 document holds exactly one script block.
        $real = (string) file_get_contents(dirname(__DIR__, 2).'/'.\Qa3316A1Check::DOC);
        $this->assertSame(1, preg_match_all('/```bash\n(.*?)```/s', $real, $blocks));
        $this->assertStringStartsWith('script sha256 ', \Qa3316A1Check::evaluate('script-binding', [$real, $blocks[1][0]]));
    }

    public function test_server_accounts_grants_settings_and_sessions(): void
    {
        $this->assertStringStartsWith('server ce0ac410', \Qa3316A1Check::evaluate('server-identity', ["ce0ac410-ddaf-11f1-b0a3-d6b545af897c\t8.0.45\tSYSTEM\tInnoDB\t00:00:00\n"]));
        foreach ([
            'SERVER-identity' => "00000000-0000-0000-0000-000000000000\t8.0.45\tSYSTEM\tInnoDB\t00:00:00",
            'SERVER-identity ' => "ce0ac410-ddaf-11f1-b0a3-d6b545af897c\t8.4.0\tSYSTEM\tInnoDB\t00:00:00",
            'SERVER-settings' => "ce0ac410-ddaf-11f1-b0a3-d6b545af897c\t8.0.45\tSYSTEM\tInnoDB\t08:00:00",
            'A1-04-identity-shape' => 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c 8.0.45',
        ] as $code => $row) {
            $this->assertSame(trim($code), $this->code('server-identity', [$row]), $code);
        }

        $accounts = "uim_qa_browser\t%\tN\tN\tcaching_sha2_password\nuim_qa_browser_write\t%\tN\tN\tcaching_sha2_password\nuim_qa_phpunit\t%\tN\tN\tcaching_sha2_password";
        $this->assertSame('V-2: exactly the three recorded accounts', \Qa3316A1Check::evaluate('accounts', [$accounts]));
        $this->assertSame('V-2-account-missing', $this->code('accounts', [implode("\n", array_slice(explode("\n", $accounts), 0, 2))]));
        $this->assertSame('V-2-account-unexpected', $this->code('accounts', [$accounts."\nuim_qa3316_audit\t%\tN\tN\tcaching_sha2_password"]));
        $this->assertSame('V-2-account-unexpected', $this->code('accounts', [$accounts."\nuim_qa_phpunit\t%\tN\tN\tcaching_sha2_password"]));
        $this->assertSame('V-2-account-state', $this->code('accounts', [str_replace("uim_qa_phpunit\t%\tN", "uim_qa_phpunit\t%\tY", $accounts)]));
        $this->assertSame('V-2-account-state', $this->code('accounts', [str_replace("uim_qa_browser\t%", "uim_qa_browser\tlocalhost", $accounts)]));

        $grant = fn (string $account, string $schema) => "GRANT USAGE ON *.* TO `{$account}`@`%`\nGRANT ALL PRIVILEGES ON `{$schema}`.* TO `{$account}`@`%`";
        $ok = [$grant('uim_qa_phpunit', 'test_uim_qa3316_phpunit'), $grant('uim_qa_browser', 'test_uim_qa3316_browser'), $grant('uim_qa_browser_write', 'test_uim_qa3316_browser_write')];
        $this->assertSame('V-3: no existing grant reaches a planned schema', \Qa3316A1Check::evaluate('grants', $ok));
        $this->assertSame('V-3-grants', $this->code('grants', [$grant('uim_qa_phpunit', 'test%'), $ok[1], $ok[2]]));
        $this->assertSame('V-3-grants', $this->code('grants', [$ok[0]."\nGRANT SELECT ON *.* TO `uim_qa_phpunit`@`%`", $ok[1], $ok[2]]));

        $this->assertStringStartsWith('V-4: partial_revokes=0', \Qa3316A1Check::evaluate('settings', ["0\t0\t0\tON"]));
        $this->assertSame('V-4-partial-revokes', $this->code('settings', ["1\t0\t0\tON"]));
        $this->assertSame('A1-04-settings-shape', $this->code('settings', ['0']));

        $this->assertSame('V-5: no uim_qa% session', \Qa3316A1Check::evaluate('sessions', ['']));
        $this->assertSame('V-5-session-open', $this->code('sessions', ["uim_qa_phpunit\t172.19.0.1:51234\ttest_uim_qa3316_phpunit\tSleep"]));
    }

    public function test_every_refusal_has_a_stable_code_and_the_class_has_no_side_effects(): void
    {
        $this->assertSame('A1-04-unknown-check', $this->code('commit', ['a', 'b', 'c']), 'the commit check is done in bash before repository code is trusted');
        $this->assertSame('A1-04-unknown-check', $this->code('kill', []));
        $this->assertSame('A1-04-arguments', $this->code('schemas', []));
        $this->assertSame('A1-04-arguments', $this->code('docker-context', ['', 'default']));

        $source = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a1-check.php');
        foreach (['new PDO', 'mysqli', 'proc_open', 'shell_exec', 'exec(', 'system(', 'passthru', 'getenv(', 'file_put_contents', 'fopen(', 'file_get_contents', 'curl_'] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        preg_match_all("/self::require\\([^;]*?, '([A-Za-z0-9-]+)',/s", $source, $codes);
        $this->assertNotEmpty($codes[1]);
        foreach ($codes[1] as $code) {
            $this->assertMatchesRegularExpression('/\A(?:A1-0[1-4]|V-[1-6]|SERVER)-[a-z0-9-]+\z/', $code);
        }
    }

    private function code(string $check, array $arguments): ?string
    {
        try {
            \Qa3316A1Check::evaluate($check, $arguments);
        } catch (\A1Refusal $e) {
            return $e->refusalCode;
        }

        return null;
    }
}
