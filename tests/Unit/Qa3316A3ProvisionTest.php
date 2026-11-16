<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Offline only: A-3 preparation contracts over captured, secret-free observations. No database, Docker or credentials. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316A3ProvisionTest extends TestCase
{
    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/vendor/autoload.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-account-check.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-a3-provision.php';
    }

    private function refuses(callable $check): bool
    {
        try {
            $check();
        } catch (RuntimeException) {
            return true;
        }

        return false;
    }

    /** @return array<string, mixed> */
    private static function preflight(): array
    {
        return [
            'host' => '127.0.0.1', 'port' => '3316', 'container' => 'uim-mysql-qa-3316-20261111',
            'server_uuid' => 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c', 'version' => '8.0.45',
            'partial_revokes' => 0, 'skip_name_resolve' => 1, 'account_host' => '%', 'decision' => 'percent',
            'measured_source' => '172.19.0.1',
            'schemas' => ['chs_uim', 'test_uim_qa3316_phpunit', 'test_uim_qa3316_browser'],
            'accounts' => [['user' => 'uim_qa_phpunit', 'host' => '%'], ['user' => 'uim_qa_browser', 'host' => '%']],
            'sessions' => [],
        ];
    }

    /** @return array<string, mixed> */
    private static function postState(): array
    {
        $escaped = '`test\\_uim\\_qa3316\\_audit`';
        $runner = '`uim_qa3316_audit`@`%`';
        $witness = '`uim_qa3316_audit_ro`@`%`';

        return [
            'schema' => 'test_uim_qa3316_audit', 'account_host' => '%',
            'objects' => ['tables' => 0, 'routines' => 0, 'triggers' => 0, 'events' => 0],
            'accounts' => [
                'uim_qa3316_audit' => ['host' => '%', 'locked' => 0, 'expired' => 0, 'plugin' => 'caching_sha2_password'],
                'uim_qa3316_audit_ro' => ['host' => '%', 'locked' => 0, 'expired' => 0, 'plugin' => 'caching_sha2_password'],
            ],
            'grants' => [
                'uim_qa3316_audit' => [
                    'GRANT USAGE ON *.* TO '.$runner,
                    'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON '.$escaped.'.* TO '.$runner,
                ],
                'uim_qa3316_audit_ro' => [
                    'GRANT USAGE ON *.* TO '.$witness,
                    'GRANT SELECT, SHOW VIEW ON '.$escaped.'.* TO '.$witness,
                ],
            ],
            'sessions' => [['user' => 'root', 'host' => 'localhost']],
        ];
    }

    /** @param  array<string, mixed>  $overrides */
    private static function handoff(string $role, array $overrides = []): array
    {
        $runner = $role === 'runner';
        $directory = $runner ? '/home/qa-a3/runner' : '/home/qa-a3/witness';
        $user = $runner ? 'uim_qa3316_audit' : 'uim_qa3316_audit_ro';
        $secret = str_repeat($runner ? 'r' : 'w', 40);
        $digest = hash('sha256', $user."\0".$secret);

        return array_replace([
            'path' => $directory.'/handoff.env', 'directory' => $directory, 'mode' => 0o600, 'uid' => posix_getuid(),
            'symlink' => false, 'size' => 96, 'digest' => $digest,
            'fields' => $runner
                ? ['UIM_QA_PHPUNIT_USERNAME' => $user, 'UIM_QA_PHPUNIT_PASSWORD' => $secret]
                : ['UIM_QA_WITNESS_USERNAME' => $user, 'UIM_QA_WITNESS_PASSWORD' => $secret],
        ], $overrides);
    }

    /** @return array<string, mixed> */
    private static function lock(): array
    {
        return [
            'fd' => 9, 'port' => '3316', 'mode' => 'exclusive',
            'path' => '/tmp/uim-qa-phpunit-locks-'.posix_getuid().'/'.\Qa3316A3Provision::lockName(),
            'device' => 32, 'inode' => 424242, 'held' => true, 'contended' => false,
        ];
    }

    /** @return array<string, mixed> */
    private static function receipt(): array
    {
        $sql = \Qa3316AuditProfile::bootstrapSql();
        $created = 1_763_000_000;

        return [
            'format' => \Qa3316A3Provision::RECEIPT_FORMAT, 'operation' => \Qa3316A3Provision::OPERATION,
            'approval_id' => 'A3-SYNTHETIC-OFFLINE-01', 'created_at' => $created, 'expires_at' => $created + 600,
            'target' => [
                'host' => '127.0.0.1', 'port' => '3316', 'schema' => 'test_uim_qa3316_audit',
                'runner' => 'uim_qa3316_audit', 'witness' => 'uim_qa3316_audit_ro', 'account_host' => '%',
            ],
            'lock' => self::lock(),
            'evidence' => ['directory' => '/home/qa-a3/evidence', 'mode' => 0o700, 'uid' => posix_getuid(), 'symlink' => false],
            'artifacts' => [
                'preflight' => \Qa3316A3Provision::digest(self::preflight()),
                'stage-one-sql' => hash('sha256', $sql),
                'post-state' => \Qa3316A3Provision::digest(self::postState()),
            ],
            'outcome' => 'complete', 'cleanup' => false, 'retained' => ['preflight', 'stage-one-sql', 'post-state'],
            'retention_hours' => 24,
        ];
    }

    public function test_review_sql_is_exactly_the_five_reviewed_statements(): void
    {
        $sql = \Qa3316AuditProfile::bootstrapSql();
        \Qa3316A3Provision::assertStageOneSql($sql);
        foreach ([
            'quoted secret' => str_replace('<RUNNER_SECRET_FROM_PRIVATE_HANDOFF>', "'synthetic-secret-value'", $sql),
            'unescaped schema' => str_replace('test\\_uim\\_qa3316\\_audit', 'test_uim_qa3316_audit', $sql),
            'witness write privilege' => str_replace('GRANT SELECT, SHOW VIEW', 'GRANT SELECT, SHOW VIEW, INSERT', $sql),
            'extra statement' => $sql."\nREVOKE ALL PRIVILEGES ON `test\\_uim\\_qa3316\\_audit`.* FROM 'uim_qa3316_audit'@'%';",
            'wrong host' => str_replace("@'%'", "@'172.19.0.1'", $sql),
        ] as $label => $mutation) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertStageOneSql($mutation)), $label);
        }
    }

    public function test_gateway_is_the_single_recorded_measurement(): void
    {
        $this->assertSame(\Qa3316AccountCheck::GATEWAY, \Qa3316A3Provision::MEASURED_GATEWAY);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\.lock\z/D', \Qa3316A3Provision::lockName());
        $this->assertNotSame(\Qa3316A3Provision::lockName(), hash('sha256', "mysql\n127.0.0.1\n3315\n@instance").'.lock');
    }

    public function test_fresh_preflight_accepts_an_empty_exact_target_with_a_decided_host(): void
    {
        \Qa3316A3Provision::assertFreshPreflight(self::preflight());
        $this->addToAssertionCount(1);
    }

    public function test_fresh_preflight_refuses_identity_schema_account_and_session_collisions(): void
    {
        foreach ([
            'wrong host' => ['host' => 'localhost'],
            'wrong port' => ['port' => '3306'],
            'wrong container' => ['container' => 'mysql'],
            'wrong uuid' => ['server_uuid' => '11111111-1111-1111-1111-111111111111'],
            'wrong version' => ['version' => '8.4.0'],
            'partial revokes' => ['partial_revokes' => 1],
            'pending decision' => ['decision' => 'pending'],
            'percent with pinned host' => ['account_host' => '172.19.0.1'],
            'exact schema exists' => ['schemas' => ['test_uim_qa3316_audit']],
            'retry schema exists' => ['schemas' => ['TEST_UIM_QA3316_AUDIT_c01']],
            'runner account exists' => ['accounts' => [['user' => 'uim_qa3316_audit', 'host' => 'localhost']]],
            'witness account exists' => ['accounts' => [['user' => 'uim_qa3316_audit_ro', 'host' => '%']]],
            'case-variant runner' => ['accounts' => [['user' => 'UIM_QA3316_AUDIT', 'host' => '%']]],
            'prefixed runner' => ['accounts' => [['user' => 'uim_qa3316_audit_tmp', 'host' => '%']]],
            'competing qa session' => ['sessions' => [['user' => 'uim_qa_phpunit', 'host' => '172.19.0.1']]],
        ] as $label => $override) {
            $observed = array_replace(self::preflight(), $override);
            $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertFreshPreflight($observed)), $label);
        }
    }

    public function test_account_host_decision_must_match_the_reviewed_source(): void
    {
        \Qa3316A3Provision::assertAccountHost('%', 'percent', 0, null);
        $this->assertSame('%', \Qa3316AuditProfile::ACCOUNT_HOST);
        // A pinned decision needs the measured gateway, skip_name_resolve and an adopted source pin.
        foreach ([
            ['172.19.0.1', 'pinned', 1, '172.19.0.1'],
            ['172.19.0.1', 'pinned', '1', '172.19.0.1'],
        ] as [$host, $decision, $resolve, $source]) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertAccountHost($host, $decision, $resolve, $source)));
        }
        foreach ([
            'pinned without resolve' => ['172.19.0.1', 'pinned', 0, '172.19.0.1'],
            'pinned unmeasured source' => ['172.19.0.1', 'pinned', 1, null],
            'pinned other source' => ['172.19.0.1', 'pinned', 1, '172.19.0.5'],
            'percent other host' => ['127.0.0.1', 'percent', 1, null],
            'unknown decision' => ['%', 'either', 1, null],
        ] as $label => $arguments) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertAccountHost(...$arguments)), $label);
        }
    }

    public function test_post_state_requires_an_empty_schema_the_two_accounts_and_exact_grants(): void
    {
        \Qa3316A3Provision::assertPostState(self::postState());
        $this->addToAssertionCount(1);
    }

    public function test_post_state_refuses_wrong_objects_accounts_grants_and_lingering_sessions(): void
    {
        $base = self::postState();
        $mutate = fn (callable $change) => (function () use ($base, $change) {
            $value = $base;
            $change($value);

            return $value;
        })();
        foreach ([
            'wrong schema' => fn (&$v) => $v['schema'] = 'test_uim_qa3316_batchd',
            'pinned host without source' => fn (&$v) => $v['account_host'] = '172.19.0.1',
            'table created' => fn (&$v) => $v['objects']['tables'] = 1,
            'missing witness' => fn (&$v) => $v['accounts'] = ['uim_qa3316_audit' => $v['accounts']['uim_qa3316_audit']],
            'locked account' => fn (&$v) => $v['accounts']['uim_qa3316_audit']['locked'] = 1,
            'expired password' => fn (&$v) => $v['accounts']['uim_qa3316_audit_ro']['expired'] = 1,
            'older plugin' => fn (&$v) => $v['accounts']['uim_qa3316_audit']['plugin'] = 'mysql_native_password',
            'witness write grant' => fn (&$v) => $v['grants']['uim_qa3316_audit_ro'][1] = str_replace('SHOW VIEW', 'SHOW VIEW, INSERT', $v['grants']['uim_qa3316_audit_ro'][1]),
            'runner global grant' => fn (&$v) => $v['grants']['uim_qa3316_audit'][0] = 'GRANT SELECT ON *.* TO `uim_qa3316_audit`@`%`',
            'other schema grant' => fn (&$v) => $v['grants']['uim_qa3316_audit'][1] = str_replace('test\\_uim\\_qa3316\\_audit', 'test\\_uim\\_qa3316\\_%', $v['grants']['uim_qa3316_audit'][1]),
            'lingering runner session' => fn (&$v) => $v['sessions'][] = ['user' => 'uim_qa3316_audit', 'host' => '172.19.0.1'],
        ] as $label => $change) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertPostState($mutate($change))), $label);
        }
    }

    public function test_two_private_handoffs_must_be_separate_exact_and_untrimmed(): void
    {
        \Qa3316A3Provision::assertHandoffs(self::handoff('runner'), self::handoff('witness'));
        $runner = self::handoff('runner');
        $witness = self::handoff('witness');
        $sameDirectory = array_replace($witness, ['directory' => $runner['directory'], 'path' => $runner['directory'].'/witness.env']);
        foreach ([
            'same directory' => [$runner, $sameDirectory],
            'same secret' => [$runner, array_replace($witness, ['fields' => ['UIM_QA_WITNESS_USERNAME' => 'uim_qa3316_audit_ro', 'UIM_QA_WITNESS_PASSWORD' => $runner['fields']['UIM_QA_PHPUNIT_PASSWORD']]])],
            'same digest' => [$runner, array_replace($witness, ['digest' => $runner['digest']])],
            'short secret' => [$runner, array_replace($witness, ['fields' => ['UIM_QA_WITNESS_USERNAME' => 'uim_qa3316_audit_ro', 'UIM_QA_WITNESS_PASSWORD' => 'short']])],
            'trimmed secret' => [$runner, array_replace($witness, ['fields' => ['UIM_QA_WITNESS_USERNAME' => 'uim_qa3316_audit_ro', 'UIM_QA_WITNESS_PASSWORD' => ' '.str_repeat('w', 40)]])],
            'extra field' => [$runner, array_replace($witness, ['fields' => ['UIM_QA_WITNESS_USERNAME' => 'uim_qa3316_audit_ro', 'UIM_QA_WITNESS_PASSWORD' => str_repeat('w', 40), 'UIM_QA_EXTRA' => 'x']])],
            'wrong username' => [$runner, array_replace($witness, ['fields' => ['UIM_QA_WITNESS_USERNAME' => 'uim_qa3316_audit', 'UIM_QA_WITNESS_PASSWORD' => str_repeat('w', 40)]])],
            'public mode' => [$runner, array_replace($witness, ['mode' => 0o644])],
            'symlink' => [$runner, array_replace($witness, ['symlink' => true])],
            'other owner' => [$runner, array_replace($witness, ['uid' => posix_getuid() + 1])],
            'volatile directory' => [$runner, array_replace($witness, ['directory' => '/tmp/qa-a3', 'path' => '/tmp/qa-a3/handoff.env'])],
            'inside checkout' => [$runner, array_replace($witness, ['directory' => dirname(__DIR__, 2).'/storage/qa', 'path' => dirname(__DIR__, 2).'/storage/qa/handoff.env'])],
            'bad digest' => [$runner, array_replace($witness, ['digest' => str_repeat('z', 64)])],
            'empty file' => [$runner, array_replace($witness, ['size' => 0])],
            'path outside directory' => [$runner, array_replace($witness, ['path' => '/home/qa-a3/other.env'])],
        ] as $label => $pair) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertHandoffs($pair[0], $pair[1])), $label);
        }
    }

    public function test_exclusive_lock_identity_is_required_before_any_operation(): void
    {
        \Qa3316A3Provision::assertExclusiveLock(self::lock());
        foreach ([
            'missing descriptor' => ['fd' => null],
            'inherited stdio' => ['fd' => 2],
            'shared holder' => ['mode' => 'shared'],
            'contended' => ['contended' => true],
            'not held' => ['held' => false],
            'other port' => ['port' => '3315'],
            'other owner directory' => ['path' => '/tmp/uim-qa-phpunit-locks-'.(posix_getuid() + 1).'/'.\Qa3316A3Provision::lockName()],
            'wrong lock name' => ['path' => '/tmp/uim-qa-phpunit-locks-'.posix_getuid().'/'.str_repeat('a', 64).'.lock'],
            'missing inode' => ['inode' => 0],
        ] as $label => $override) {
            $lock = array_replace(self::lock(), $override);
            $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertExclusiveLock($lock)), $label);
        }
        $missing = self::lock();
        unset($missing['fd']);
        $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertExclusiveLock($missing)));
    }

    public function test_receipt_binds_target_lock_and_recomputed_artifact_digests(): void
    {
        $receipt = self::receipt();
        $sql = \Qa3316AuditProfile::bootstrapSql();
        \Qa3316A3Provision::assertReceipt($receipt, self::preflight(), self::postState(), $sql);
        $preflight = self::preflight();
        $preflight['sessions'] = [['user' => 'uim_qa_phpunit', 'host' => '172.19.0.1']];
        foreach ([
            'tampered preflight' => [$receipt, $preflight, self::postState(), $sql],
            'tampered post-state' => [$receipt, self::preflight(), array_replace(self::postState(), ['schema' => 'other']), $sql],
            'wrong sql' => [$receipt, self::preflight(), self::postState(), $sql."\n"],
            'cleanup performed' => [array_replace($receipt, ['cleanup' => true]), self::preflight(), self::postState(), $sql],
            'retained incomplete' => [array_replace($receipt, ['retained' => ['preflight']]), self::preflight(), self::postState(), $sql],
            'window too long' => [array_replace($receipt, ['expires_at' => $receipt['created_at'] + 3601]), self::preflight(), self::postState(), $sql],
            'no window' => [array_replace($receipt, ['expires_at' => $receipt['created_at']]), self::preflight(), self::postState(), $sql],
            'short approval id' => [array_replace($receipt, ['approval_id' => 'short']), self::preflight(), self::postState(), $sql],
            'wrong target' => [array_replace($receipt, ['target' => array_replace($receipt['target'], ['port' => '3306'])]), self::preflight(), self::postState(), $sql],
            'shared lock' => [array_replace($receipt, ['lock' => array_replace(self::lock(), ['mode' => 'shared'])]), self::preflight(), self::postState(), $sql],
            'public evidence' => [array_replace($receipt, ['evidence' => ['directory' => '/home/qa-a3/evidence', 'mode' => 0o755, 'uid' => posix_getuid(), 'symlink' => false]]), self::preflight(), self::postState(), $sql],
            'volatile evidence' => [array_replace($receipt, ['evidence' => ['directory' => '/tmp/evidence', 'mode' => 0o700, 'uid' => posix_getuid(), 'symlink' => false]]), self::preflight(), self::postState(), $sql],
            'checkout evidence' => [array_replace($receipt, ['evidence' => ['directory' => dirname(__DIR__, 2).'/storage/qa', 'mode' => 0o700, 'uid' => posix_getuid(), 'symlink' => false]]), self::preflight(), self::postState(), $sql],
            'failed outcome' => [array_replace($receipt, ['outcome' => 'failed']), self::preflight(), self::postState(), $sql],
        ] as $label => $arguments) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertReceipt(...$arguments)), $label);
        }
    }

    public function test_failure_state_is_preserved_without_cleanup_or_replay(): void
    {
        $state = ['outcome' => 'failed', 'cleanup' => false, 'retained' => ['preflight', 'post-state'],
            'reason' => 'preflight-identity-mismatch', 'next_step' => 'owner-review'];
        \Qa3316A3Provision::assertFailurePreserved($state);
        foreach ([
            'cleanup' => ['cleanup' => true],
            'nothing retained' => ['retained' => []],
            'unknown artifact' => ['retained' => ['preflight', 'partial-baseline']],
            'claims complete' => ['outcome' => 'complete'],
            'replay advice' => ['reason' => 'retry-the-step'],
            'automatic next step' => ['next_step' => 'resume'],
        ] as $label => $override) {
            $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertFailurePreserved(array_replace($state, $override))), $label);
        }
    }

    public function test_disposal_is_review_text_and_never_authorized(): void
    {
        $sql = \Qa3316A3Provision::disposalSql();
        $this->assertStringContainsString("DROP USER 'uim_qa3316_audit'@'%', 'uim_qa3316_audit_ro'@'%';", $sql);
        $this->assertStringContainsString('DROP DATABASE `test_uim_qa3316_audit`;', $sql);
        $this->assertStringContainsString('A-8', $sql);
        $this->assertTrue($this->refuses(fn () => \Qa3316A3Provision::assertDisposalAuthorized(['approval_id' => 'A8-SYNTHETIC-01'])));
    }

    public function test_file_has_no_entry_point_and_no_connection_or_environment_access(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/qa3316-a3-provision.php');
        foreach (['new PDO', 'mysqli', 'proc_open', 'shell_exec', 'getenv(', 'file_put_contents', 'unlink('] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        exec(escapeshellarg(PHP_BINARY).' -n '.escapeshellarg(dirname(__DIR__, 2).'/scripts/qa/qa3316-a3-provision.php').' 2>&1', $output, $status);
        $this->assertSame(2, $status);
    }
}
