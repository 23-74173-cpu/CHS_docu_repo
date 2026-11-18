<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Offline only: an in-memory fake session and scratch evidence files. No database, Docker or application boot. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Qa3316AuditWitnessTest extends TestCase
{
    private const WITNESS_GRANTS = [
        'GRANT USAGE ON *.* TO `uim_qa3316_audit_ro`@`%`',
        'GRANT SELECT, SHOW VIEW ON `test\_uim\_qa3316\_audit`.* TO `uim_qa3316_audit_ro`@`%`',
    ];

    /** Mixed escapes and non-ASCII, so the PHP and Python encoders must agree byte for byte. */
    private const USERS_DDL = "CREATE TABLE `users` (\n  `id` bigint unsigned NOT NULL AUTO_INCREMENT,\n  `email` varchar(255) NOT NULL COMMENT 'Ünïcødé \"q\" / \\\\ tab\tend ✓',\n  PRIMARY KEY (`id`)\n) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    /** @var list<string> */
    private array $issued = [];

    /** @var array<string, mixed> */
    private array $db;

    private string $directory;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 2).'/vendor/autoload.php';
        require_once dirname(__DIR__, 2).'/scripts/qa/qa3316-audit-witness.php';
        $this->directory = sys_get_temp_dir().'/qa3316-witness-test-'.bin2hex(random_bytes(6));
        mkdir($this->directory, 0700);
        $this->db = [
            'identity' => ['schema_name' => 'test_uim_qa3316_audit', 'account' => 'uim_qa3316_audit_ro@%', 'role_name' => 'NONE', 'version' => '8.0.45',
                'server_uuid' => 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c', 'partial_revokes' => 0, 'utc_offset' => '00:00:00'],
            'schemas' => ['test_uim_qa3316_audit'],
            'grants' => self::WITNESS_GRANTS,
            'tables' => [
                'folders' => ["CREATE TABLE `folders` (\n  `id` bigint unsigned NOT NULL AUTO_INCREMENT\n) ENGINE=InnoDB AUTO_INCREMENT=5", '4'],
                'migrations' => ["CREATE TABLE `migrations` (\n  `id` int unsigned NOT NULL AUTO_INCREMENT\n) ENGINE=InnoDB AUTO_INCREMENT=53", 2],
                'users' => [self::USERS_DDL, 0],
            ],
            'type' => 'BASE TABLE',
            'triggers' => 0,
            'migrations' => [['id' => 1, 'migration' => '0001_01_01_000000_create_users_table', 'batch' => 1], ['id' => '2', 'migration' => '2026_01_01_000000_create_folders_table', 'batch' => '1']],
            'ledger' => [],
        ];
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $path) {
            unlink($path);
        }
        rmdir($this->directory);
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

    /** A fake read-only session answering exactly the collector's statements. @return list<array<string, mixed>> */
    public function query(string $sql): array
    {
        $this->issued[] = $sql;
        $db = $this->db;
        if (str_starts_with($sql, 'SELECT DATABASE() AS schema_name')) {
            return [$db['identity']];
        }
        if (str_contains($sql, 'information_schema.SCHEMATA')) {
            return array_map(fn ($s) => ['SCHEMA_NAME' => $s], $db['schemas']);
        }
        if ($sql === 'SHOW GRANTS FOR CURRENT_USER()') {
            return array_map(fn ($g) => ['Grants for uim_qa3316_audit_ro@%' => $g], $db['grants']);
        }
        if (str_contains($sql, 'FROM information_schema.TABLES')) {
            $names = array_keys($db['tables']);
            sort($names);

            return array_map(fn ($n) => ['TABLE_NAME' => $n, 'TABLE_TYPE' => $n === 'folders' ? $db['type'] : 'BASE TABLE', 'ENGINE' => 'InnoDB'], $names);
        }
        if (preg_match('/\ASHOW CREATE TABLE `([a-z_]+)`\z/', $sql, $m) === 1) {
            return [['Table' => $m[1], 'Create Table' => $db['tables'][$m[1]][0]]];
        }
        if (preg_match('/\ASELECT COUNT\(\*\) AS row_count FROM `([a-z_]+)`\z/', $sql, $m) === 1) {
            return [['row_count' => $db['tables'][$m[1]][1]]];
        }
        if (str_contains($sql, 'information_schema.TRIGGERS')) {
            return [['object_count' => $db['triggers']]];
        }
        if (str_contains($sql, 'information_schema.EVENTS')) {
            return [['object_count' => '0']];
        }
        if ($sql === 'SELECT id, migration, batch FROM migrations ORDER BY id') {
            return $db['migrations'];
        }
        if (str_contains($sql, 'information_schema.COLUMNS')) {
            return array_map(fn ($c) => ['COLUMN_NAME' => $c], ['id', ...array_map(fn ($i) => 'column_'.$i, range(2, 24))]);
        }
        if (str_starts_with($sql, 'SELECT id, SHA2(JSON_ARRAY(`id`, `column_2`')) {
            return array_map(fn ($row) => ['id' => $row[0], 'row_digest' => $row[1]], $db['ledger']);
        }
        throw new \LogicException('unexpected statement: '.$sql);
    }

    private function withLedger(int $rows, string $salt = 'a'): void
    {
        $this->withLedgerIds($rows === 0 ? [] : range(1, $rows), $salt);
    }

    /** A-7 regression: ledger ids need not be contiguous, so max_id is the last id, not the row count. @param list<int> $ids */
    private function withLedgerIds(array $ids, string $salt = 'a'): void
    {
        $this->db['tables']['security_audit_events'] = ["CREATE TABLE `security_audit_events` (\n  `id` bigint unsigned NOT NULL AUTO_INCREMENT\n) ENGINE=InnoDB AUTO_INCREMENT=".($ids === [] ? 1 : max($ids) + 1), count($ids)];
        $this->db['ledger'] = array_map(fn (int $id) => [$id, hash('sha256', $salt.$id)], $ids);
        $this->db['tables']['migrations'][1] = 3;
        $this->db['migrations'][] = ['id' => 3, 'migration' => '2026_11_05_230000_create_security_audit_events_table', 'batch' => 2];
    }

    /** @return array<string, mixed> */
    private function collect(string $phase): array
    {
        return \Qa3316AuditWitness::collect([$this, 'query'], $phase, '2026-11-12T10:00:00Z');
    }

    private function save(array $evidence, string $name): string
    {
        $path = $this->directory.'/'.$name.'.json';
        file_put_contents($path, \Qa3316AuditWitness::encode($evidence));

        return $path;
    }

    /** @return array{int, string} */
    private function recompute(string ...$arguments): array
    {
        $command = '/usr/bin/python3 -I '.escapeshellarg(dirname(__DIR__, 2).'/scripts/qa/qa3316-witness-recompute.py').' '.implode(' ', array_map('escapeshellarg', $arguments)).' 2>/dev/null';
        exec($command, $output, $status);

        return [$status, implode("\n", $output)];
    }

    public function test_pre_run_evidence_matches_the_runner_fingerprint_and_contains_no_row_data(): void
    {
        $evidence = $this->collect('pre-run');
        $this->assertSame(['pre-run', 'apply-and-test', null], [$evidence['phase'], $evidence['for_mode'], $evidence['ledger']]);
        $this->assertSame(\Qa3316AuditWitness::NOT_APPROVED, $evidence['approval']);
        // Exactly the runner's snapshot shape: AUTO_INCREMENT stripped, ints, table order.
        $runnerShape = [
            'schema' => ['folders' => "CREATE TABLE `folders` (\n  `id` bigint unsigned NOT NULL AUTO_INCREMENT\n) ENGINE=InnoDB",
                'migrations' => "CREATE TABLE `migrations` (\n  `id` int unsigned NOT NULL AUTO_INCREMENT\n) ENGINE=InnoDB",
                'users' => str_replace(' AUTO_INCREMENT=42', '', self::USERS_DDL)],
            'counts' => ['folders' => 4, 'migrations' => 2, 'users' => 0],
            'migrations' => [['id' => 1, 'migration' => '0001_01_01_000000_create_users_table', 'batch' => 1], ['id' => 2, 'migration' => '2026_01_01_000000_create_folders_table', 'batch' => 1]],
        ];
        $this->assertSame($runnerShape, $evidence['snapshot']);
        $this->assertSame(\SecurityAuditQa::baselineFingerprint($runnerShape), $evidence['baseline_fingerprint']);
        $this->assertSame('uim_qa3316_audit_ro@%', $evidence['identity']['account']);
        foreach ($this->issued as $sql) {
            \Qa3316AuditWitness::assertReadOnly($sql);
            $this->assertMatchesRegularExpression('/\A(?:SELECT|SHOW) /', $sql);
            $this->assertDoesNotMatchRegularExpression('/FROM `users`(?! *\z)|SELECT \* /', $sql);
        }
        $this->assertContains('SELECT COUNT(*) AS row_count FROM `users`', $this->issued);
        [$status, $output] = $this->recompute($this->save($evidence, 'pre'));
        $this->assertSame(0, $status);
        $report = json_decode($output, true);
        $this->assertSame($evidence['baseline_fingerprint'], $report['recomputed_baseline_fingerprint']);
        $this->assertSame('apply-and-test', $report['for_mode']);
        $this->assertStringStartsWith('NONE', $report['approval']);
    }

    public function test_post_run_evidence_carries_only_ledger_row_digests_and_a_separate_fingerprint(): void
    {
        $pre = $this->collect('pre-run');
        $this->withLedger(3);
        $post = $this->collect('post-run');
        $this->assertSame('verify-existing', $post['for_mode']);
        $this->assertNotSame($pre['baseline_fingerprint'], $post['baseline_fingerprint']);
        $this->assertSame(3, $post['ledger']['count']);
        $this->assertSame([1, 3], [$post['ledger']['min_id'], $post['ledger']['max_id']]);
        $this->assertSame(\Qa3316AuditWitness::ledgerDigest($post['ledger']['row_digests']), $post['ledger']['digest']);
        [$status, $output] = $this->recompute($this->save($post, 'post'));
        $this->assertSame(0, $status);
        $this->assertSame($post['baseline_fingerprint'], json_decode($output, true)['recomputed_baseline_fingerprint']);
        $this->assertSame($post['ledger']['digest'], json_decode($output, true)['ledger']['digest']);
    }

    public function test_non_contiguous_ledger_ids_use_the_last_id_as_max_not_the_row_count(): void
    {
        // The A-7 post-run witness had 8 rows with ids 1,3,5,7,8,9,10,14. A guard that
        // compared max_id with the row count (8) wrongly refused that valid evidence.
        $this->withLedgerIds([1, 3, 5, 7, 8, 9, 10, 14]);
        $post = $this->collect('post-run');
        $this->assertSame(8, $post['ledger']['count']);
        $this->assertSame([1, 14], [$post['ledger']['min_id'], $post['ledger']['max_id']]);
        $this->assertNotSame($post['ledger']['count'], $post['ledger']['max_id']);
        [$status, $output] = $this->recompute($this->save($post, 'sparse'));
        $this->assertSame(0, $status);
        $ledger = json_decode($output, true)['ledger'];
        $this->assertSame(8, $ledger['count']);
        $this->assertSame(1, $ledger['min_id']);
        $this->assertSame(14, $ledger['max_id']);

        // A forged max_id equal to the row count must still be refused.
        $forged = json_decode(\Qa3316AuditWitness::encode($post), true);
        $forged['ledger']['max_id'] = $forged['ledger']['count'];
        $path = $this->directory.'/max-id-equals-count.json';
        file_put_contents($path, json_encode($forged, JSON_UNESCAPED_SLASHES)."\n");
        $this->assertSame(2, $this->recompute($path)[0]);
    }

    public function test_later_evidence_proves_earlier_ledger_rows_unchanged_and_refuses_any_change(): void
    {
        $this->withLedger(3);
        $first = $this->save($this->collect('post-run'), 'first');
        $this->db['tables']['security_audit_events'][1] = 5;
        $this->db['ledger'] = [...$this->db['ledger'], [4, hash('sha256', 'a4')], [5, hash('sha256', 'a5')]];
        [$status, $output] = $this->recompute($this->save($this->collect('post-run'), 'grown'), '--previous', $first);
        $this->assertSame(0, $status);
        $this->assertSame(['count' => 3, 'max_id' => 3], json_decode($output, true)['earlier_rows_unchanged']);
        // A changed, removed or reordered earlier row, or a shrink, refuses.
        foreach ([
            'changed' => [[1, hash('sha256', 'a1')], [2, hash('sha256', 'CHANGED')], [3, hash('sha256', 'a3')], [4, hash('sha256', 'a4')]],
            'removed' => [[1, hash('sha256', 'a1')], [3, hash('sha256', 'a3')], [4, hash('sha256', 'a4')]],
            'shrunk' => [[1, hash('sha256', 'a1')], [2, hash('sha256', 'a2')]],
        ] as $label => $rows) {
            $this->db['tables']['security_audit_events'][1] = count($rows);
            $this->db['ledger'] = $rows;
            [$status] = $this->recompute($this->save($this->collect('post-run'), $label), '--previous', $first);
            $this->assertSame(2, $status, $label);
        }
    }

    public function test_tampered_or_reformatted_evidence_refuses_recomputation(): void
    {
        $this->withLedger(2);
        $bytes = \Qa3316AuditWitness::encode($this->collect('post-run'));
        $evidence = json_decode($bytes, true);
        $forged = [
            'fingerprint' => json_encode(array_replace($evidence, ['baseline_fingerprint' => str_repeat('0', 64)]), JSON_UNESCAPED_SLASHES)."\n",
            'approved' => json_encode(array_replace($evidence, ['approval' => 'APPROVED']), JSON_UNESCAPED_SLASHES)."\n",
            'count' => str_replace('"users":0', '"users":1', $bytes),
            'ledger digest' => json_encode(array_replace_recursive($evidence, ['ledger' => ['digest' => str_repeat('1', 64)]]), JSON_UNESCAPED_SLASHES)."\n",
            'phase' => json_encode(array_replace($evidence, ['phase' => 'pre-run']), JSON_UNESCAPED_SLASHES)."\n",
            'pretty' => json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n",
            'unicode unescaped' => json_encode($evidence, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n",
            'no newline' => rtrim($bytes, "\n"),
            'runner account' => str_replace('uim_qa3316_audit_ro@%', 'uim_qa3316_audit@%', $bytes),
        ];
        foreach ($forged as $label => $content) {
            $path = $this->directory.'/forged.json';
            file_put_contents($path, $content);
            [$status] = $this->recompute($path);
            $this->assertSame(2, $status, $label);
        }
        $this->assertSame(2, $this->recompute($this->directory.'/absent.json')[0]);
    }

    public function test_phase_must_match_the_ledger_presence(): void
    {
        $this->assertTrue($this->refuses(fn () => $this->collect('post-run')));
        $this->withLedger(1);
        $this->assertTrue($this->refuses(fn () => $this->collect('pre-run')));
        $this->assertTrue($this->refuses(fn () => $this->collect('during')));
        $this->assertTrue($this->refuses(fn () => \Qa3316AuditWitness::collect([$this, 'query'], 'post-run', '2026-11-12 10:00:00')));
    }

    public function test_only_the_read_only_witness_identity_on_the_audit_schema_is_accepted(): void
    {
        $runnerGrants = ['GRANT USAGE ON *.* TO `uim_qa3316_audit`@`%`', 'GRANT SELECT, INSERT, UPDATE, DELETE ON `test\_uim\_qa3316\_audit`.* TO `uim_qa3316_audit`@`%`'];
        foreach ([
            'runner account' => ['identity', 'account', 'uim_qa3316_audit@%'],
            'gateway host' => ['identity', 'account', 'uim_qa3316_audit_ro@172.19.0.1'],
            'other schema' => ['identity', 'schema_name', 'test_uim_qa3316_phpunit'],
            'role' => ['identity', 'role_name', '`r`@`%`'],
            'server' => ['identity', 'server_uuid', '00000000-0000-0000-0000-000000000000'],
            'version' => ['identity', 'version', '8.0.44'],
            'not utc' => ['identity', 'utc_offset', '01:00:00'],
            'partial revokes' => ['identity', 'partial_revokes', 1],
        ] as $label => [$section, $key, $value]) {
            $saved = $this->db;
            $this->db[$section][$key] = $value;
            $this->assertTrue($this->refuses(fn () => $this->collect('pre-run')), $label);
            $this->db = $saved;
        }
        foreach ([
            'two schemas' => ['schemas', ['test_uim_qa3316_audit', 'test_uim_qa3316_browser']],
            'write grant' => ['grants', [self::WITNESS_GRANTS[0], 'GRANT SELECT, INSERT, SHOW VIEW ON `test\_uim\_qa3316\_audit`.* TO `uim_qa3316_audit_ro`@`%`']],
            'runner grants' => ['grants', $runnerGrants],
            'wildcard grant' => ['grants', [self::WITNESS_GRANTS[0], 'GRANT SELECT, SHOW VIEW ON `test_uim_qa3316_audit`.* TO `uim_qa3316_audit_ro`@`%`']],
            'global grant' => ['grants', [...self::WITNESS_GRANTS, 'GRANT SELECT ON *.* TO `uim_qa3316_audit_ro`@`%`']],
            'trigger present' => ['triggers', 1],
            'view instead of table' => ['type', 'VIEW'],
        ] as $label => [$key, $value]) {
            $saved = $this->db;
            $this->db[$key] = $value;
            $this->assertTrue($this->refuses(fn () => $this->collect('pre-run')), $label);
            $this->db = $saved;
        }
        $this->db['tables']['users` (id int); DROP TABLE `x'] = ['x', 0];
        $this->assertTrue($this->refuses(fn () => $this->collect('pre-run')));
    }

    public function test_the_read_only_allowlist_refuses_writes_locks_files_and_secrets(): void
    {
        foreach ([
            'INSERT INTO users VALUES (1)', 'UPDATE users SET name = 1', 'DELETE FROM security_audit_events', 'DROP TABLE users',
            'TRUNCATE security_audit_events', 'select 1', ' SELECT 1', 'SELECT 1; DROP TABLE users', 'SELECT 1 -- x', 'SELECT 1 /* x */', 'SELECT 1 # x',
            'SELECT * FROM users INTO OUTFILE \'/tmp/x\'', 'SELECT id FROM users FOR UPDATE', 'SELECT id FROM users FOR SHARE', 'SELECT GET_LOCK(\'x\', 1)',
            'SELECT SLEEP(1)', 'SELECT BENCHMARK(1, 1)', 'SELECT LOAD_FILE(\'/etc/passwd\')', 'SHOW GRANTS FOR root; SET PASSWORD = \'x\'',
            'SELECT authentication_string FROM mysql.user', 'SELECT @@GLOBAL.x LOCK IN SHARE MODE', 'SET SESSION sql_mode = \'\'', 'SELECT '.str_repeat('1', 4100),
        ] as $sql) {
            $this->assertTrue($this->refuses(fn () => \Qa3316AuditWitness::assertReadOnly($sql)), $sql);
        }
    }

    public function test_collection_is_disabled_and_never_runs_inside_an_approved_runner_context(): void
    {
        $this->assertTrue($this->refuses(fn () => \Qa3316AuditWitness::connect()));
        foreach (['UIM_QA_APPROVED_BASELINE_SHA256', 'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET', 'UIM_QA_ALLOW_MIGRATIONS', 'UIM_QA_LOCK_FD'] as $key) {
            putenv($key.'=1');
            $this->assertTrue($this->refuses(fn () => $this->collect('pre-run')), $key);
            putenv($key);
        }
        $this->collect('pre-run');
        exec(escapeshellarg(PHP_BINARY).' -n '.escapeshellarg(dirname(__DIR__, 2).'/scripts/qa/qa3316-audit-witness.php').' 2>&1', $output, $status);
        $this->assertSame(2, $status);
        // The runner never loads the witness or the recomputation tool.
        foreach (['security-audit-console.php', 'security-audit-bootstrap.php', 'test-security-audit.sh', 'qa3316-audit-profile.php'] as $file) {
            $source = file_get_contents(dirname(__DIR__, 2).'/scripts/qa/'.$file);
            $this->assertStringNotContainsString('qa3316-audit-witness', $source, $file);
            $this->assertStringNotContainsString('witness-recompute', $source, $file);
        }
    }
}
