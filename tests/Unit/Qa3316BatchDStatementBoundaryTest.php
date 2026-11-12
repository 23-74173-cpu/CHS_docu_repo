<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Phase 8.10 R3-03 / R-14: offline review of the case statement boundary against the SQL the
 * 51 protected-action cases actually reach. Static text and pure predicates only: no
 * database, Docker, application boot or case execution.
 *
 * The boundary (`Qa3316BatchDArming::assertCaseQuery`) is the last guard between a case and
 * anything outside its own schema. This test records the shapes it must allow (real Eloquent
 * output), the shapes it must refuse, and the raw-SQL inventory of the exercised paths.
 */
final class Qa3316BatchDStatementBoundaryTest extends TestCase
{
    private const SCHEMA = 'test_uim_qa3316_batchd_c01';

    private const ROOT = __DIR__.'/../..';

    protected function setUp(): void
    {
        require_once self::ROOT.'/scripts/qa/qa3316-batch-d-arming.php';
    }

    public function test_real_eloquent_statement_shapes_reachable_from_the_cases_are_allowed(): void
    {
        foreach ([
            'select * from `users` where `id` = ? limit 1',
            'select * from `users` where `email` = ? limit 1',
            'select * from `users` where lower(trim(`email`)) = ? limit 1',
            'select count(*) as aggregate from `documents` where `owner_id` = ?',
            'select `id`, `name` from `folders` where `parent_id` is null and `archived_at` is null order by `name` asc',
            'select * from `documents` where `id` in (?, ?, ?)',
            'select * from `document_shares` where (`recipient_user_id` = ? or `recipient_email` = ?) and `revoked_at` is null',
            'select * from `users` where `id` = ? for update',
            'select * from `folders` where `id` = ? for update',
            'select exists(select * from `guest_delivery_grants` where `guest_request_id` = ? and `expires_at` > ?) as `exists`',
            'select database() as schema_name, current_user() as account, current_role() as role_name, version() as version, @@server_uuid as uuid, @@global.partial_revokes as partial_revokes, timediff(now(), utc_timestamp()) as utc_offset',
            "select schema_name from information_schema.schemata where schema_name not in ('information_schema','mysql','performance_schema','sys') order by schema_name",
            'show grants for current_user()',
            'insert into `users` (`name`, `email`, `password`, `role`, `updated_at`, `created_at`) values (?, ?, ?, ?, ?, ?)',
            'insert into `documents` (`title`, `folder_id`, `owner_id`, `updated_at`, `created_at`) values (?, ?, ?, ?, ?), (?, ?, ?, ?, ?)',
            'insert into `security_audit_events` (`action`, `actor_id`, `created_at`) values (?, ?, ?)',
            'insert into `council_contacts` (`email`, `name`) values (?, ?) on duplicate key update `name` = values(`name`)',
            'update `users` set `name` = ?, `email` = ?, `updated_at` = ? where `id` = ?',
            'update `folders` set `parent_id` = ?, `updated_at` = ? where `id` = ?',
            'delete from `users` where `id` = ?',
            'delete from `document_shares` where `id` in (?, ?)',
        ] as $sql) {
            \Qa3316BatchDArming::assertCaseQuery($sql, self::SCHEMA);
        }
        $this->addToAssertionCount(1);
    }

    public function test_schema_qualified_and_complex_ledger_mutations_are_refused_while_reads_and_appends_stay_allowed(): void
    {
        // The append-only ledger may be read and appended, never mutated. Qualification,
        // joins, CTEs and upserts must not hide the mutation from the boundary.
        foreach ([
            'select * from `security_audit_events` where `actor_id` = ?',
            'select count(*) as aggregate from `test_uim_qa3316_batchd_c01`.`security_audit_events` where `action` = ?',
            'insert into `security_audit_events` (`action`, `actor_id`, `created_at`) values (?, ?, ?)',
            'insert into `test_uim_qa3316_batchd_c01`.`security_audit_events` (`action`) select `action` from `users`',
        ] as $sql) {
            \Qa3316BatchDArming::assertCaseQuery($sql, self::SCHEMA);
        }
        $this->addToAssertionCount(1);

        foreach ([
            'update `test_uim_qa3316_batchd_c01`.`security_audit_events` set `actor_id` = ? where `id` = ?',
            'update `chs_uim`.`security_audit_events` set `actor_id` = ? where `id` = ?',
            'delete from `test_uim_qa3316_batchd_c01`.`security_audit_events` where `id` = ?',
            'replace into `test_uim_qa3316_batchd_c01`.`security_audit_events` (`action`) values (?)',
            'alter table `test_uim_qa3316_batchd_c01`.`security_audit_events` add column `x` int',
            'insert into `security_audit_events` (`action`) values (?) on duplicate key update `action` = ?',
            'with `x` as (select 1) update `security_audit_events` set `actor_id` = 1',
            'update `users` `u` join `security_audit_events` `s` on `s`.`actor_id` = `u`.`id` set `s`.`actor_id` = ?',
            'delete `u` from `users` `u` join `security_audit_events` `s` on `s`.`actor_id` = `u`.`id`',
            'rename table `security_audit_events` to `audit_old`',
            'lock tables `security_audit_events` write',
            'prepare `s` from `update security_audit_events set actor_id = 1`',
            'execute `s`',
            'call `p`()',
        ] as $sql) {
            $this->assertTrue($this->refuses($sql), $sql);
        }
    }

    public function test_statements_outside_the_case_schema_or_boundary_are_refused(): void
    {
        foreach ([
            'use mysql',
            'select * from mysql.user',
            'select * from sys.session',
            'select * from performance_schema.threads',
            'select * from test_uim_qa3316_batchd_c02.users',
            'grant all on *.* to `evil`@`%`',
            'revoke all on *.* from `uim_qa3316_batchd`@`%`',
            'create database test_uim_qa3316_batchd_c02',
            'drop schema test_uim_qa3316_batchd_c01',
            'alter user `uim_qa3316_batchd`@`%` identified by ?',
            'create trigger tr before insert on users for each row set @x = 1',
            'create procedure p() select 1',
            'drop table users',
            'truncate table security_audit_events',
            'update security_audit_events set actor_id = ? where id = ?',
            'delete from security_audit_events where id = ?',
            'select get_lock(?, 5)',
            'select sleep(10)',
            'select benchmark(1000000, md5(?))',
            'select * from users into outfile ?',
            'load data infile ? into table users',
            'select load_file(?)',
            'set global max_connections = 1',
            'flush privileges',
            'kill 1',
            'shutdown server',
            'handler users open',
            'select 1; drop table users',
            'select 1 /* comment */',
            'select 1 -- comment',
            '',
        ] as $sql) {
            $this->assertTrue($this->refuses($sql), $sql);
        }
    }

    public function test_the_exercised_feature_class_has_no_reset_trait_raw_sql_or_schema_builder(): void
    {
        $source = (string) file_get_contents(self::ROOT.'/tests/Feature/BatchDProtectedActionsTest.php');
        foreach (['RefreshDatabase', 'LazilyRefreshDatabase', 'DatabaseMigrations', 'DatabaseTruncation', 'DatabaseTransactions',
            'Schema::', 'DB::statement', 'DB::unprepared', '->statement(', '->unprepared(', 'truncate(', 'LOCK TABLES', 'GET_LOCK'] as $needle) {
            $this->assertStringNotContainsString($needle, $source, $needle);
        }
        $this->assertStringContainsString('createApplication()', $source);
        $this->assertStringContainsString('throw new RuntimeException', $source);
    }

    public function test_every_imported_application_class_is_free_of_raw_sql_outside_the_boundary(): void
    {
        // Raw SQL shaped like DDL, file access, server state or account changes would be
        // refused by the boundary at runtime; none may appear in the exercised paths.
        $source = (string) file_get_contents(self::ROOT.'/tests/Feature/BatchDProtectedActionsTest.php');
        preg_match_all('/^use (App\\\\[A-Za-z0-9_\\\\]+);$/m', $source, $matches);
        $this->assertNotEmpty($matches[1]);
        $unsupported = [];
        foreach ($matches[1] as $class) {
            $file = self::ROOT.'/app/'.str_replace('\\', '/', substr($class, 4)).'.php';
            $this->assertFileExists($file, $class);
            $body = (string) file_get_contents($file);
            foreach (['DB::statement', 'DB::unprepared', '->unprepared(', '->statement(', 'Schema::', 'LOCK TABLES',
                'INTO OUTFILE', 'LOAD DATA', 'GET_LOCK', 'FLUSH PRIVILEGES'] as $needle) {
                if (str_contains($body, $needle)) {
                    $unsupported[$class][] = $needle;
                }
            }
        }
        $this->assertSame([], $unsupported, 'Unsupported SQL pattern reachable from a protected-action import: '.json_encode($unsupported));
    }

    public function test_a_cross_schema_read_is_left_to_the_grant_model_not_the_regex(): void
    {
        // The statement regex is not a schema allowlist: 'chs_uim.users' passes it. The final
        // control is the runner grant, which is exactly USAGE plus the one case schema, so
        // any other schema is unreadable. Record both facts; do not claim regex enforcement.
        \Qa3316BatchDArming::assertCaseQuery('select * from chs_uim.users', self::SCHEMA);
        $usage = 'GRANT USAGE ON *.* TO `uim_qa3316_batchd`@`%`';
        $grant = 'GRANT '.implode(', ', \Qa3316BatchD::RUNNER_PRIVILEGES).' ON `test\\_uim\\_qa3316\\_batchd\\_c01`.* TO `uim_qa3316_batchd`@`%`';
        \Qa3316BatchD::assertRunnerGrants([$usage, $grant], self::SCHEMA);
        $this->addToAssertionCount(1);
    }

    public function test_known_out_of_scope_raw_sql_is_documented_and_not_reachable(): void
    {
        // These two are the only raw-SQL call sites in app/. Neither is imported by the
        // prepared cases: FolderService (GET_LOCK) is reached from folder controllers, and
        // UatEnvironment (Schema::) is a local UAT console command. If a future case reaches
        // either, the boundary refuses and the case stays blocked until it is reviewed.
        $folder = (string) file_get_contents(self::ROOT.'/app/Services/FolderService.php');
        $this->assertStringContainsString('GET_LOCK', $folder);
        $uat = (string) file_get_contents(self::ROOT.'/app/Console/Commands/UatEnvironment.php');
        $this->assertStringContainsString('Schema::', $uat);
        $feature = (string) file_get_contents(self::ROOT.'/tests/Feature/BatchDProtectedActionsTest.php');
        $this->assertStringNotContainsString('FolderService', $feature);
        $this->assertStringNotContainsString('UatEnvironment', $feature);
        $this->assertTrue($this->refuses('select get_lock(?, 5)'));
    }

    public function test_the_inventory_is_exactly_fifty_one_unique_single_case_selections(): void
    {
        $cases = \Qa3316BatchD::cases();
        $this->assertCount(51, $cases);
        $this->assertCount(51, array_unique(array_column($cases, 'schema')));
        $this->assertCount(27, array_unique(array_column($cases, 'method')));
        $this->assertCount(51, array_unique(array_map(fn (array $case): string => \Qa3316BatchD::selector($case['case']), $cases)));
        foreach ($cases as $case) {
            \Qa3316BatchD::assertSelection([\Qa3316BatchD::SELECTION, '--filter', \Qa3316BatchD::selector($case['case'])], $case['case']);
            $this->assertTrue($this->refusesSelection([\Qa3316BatchD::SELECTION, '--filter', '/.*/'], $case['case']));
            $this->assertTrue($this->refusesSelection([\Qa3316BatchD::SELECTION], $case['case']));
        }
    }

    private function refuses(string $sql): bool
    {
        try {
            \Qa3316BatchDArming::assertCaseQuery($sql, self::SCHEMA);
        } catch (RuntimeException) {
            return true;
        }

        return false;
    }

    private function refusesSelection(array $arguments, int $case): bool
    {
        try {
            \Qa3316BatchD::assertSelection($arguments, $case);
        } catch (RuntimeException) {
            return true;
        }

        return false;
    }
}
