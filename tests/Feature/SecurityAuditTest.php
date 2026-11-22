<?php

namespace Tests\Feature;

use App\Enums\SecurityAuditAction;
use App\Enums\SecurityAuditOutcome;
use App\Models\SecurityAuditEvent;
use App\Models\User;
use App\Services\SecurityAudit;
use App\Services\SecurityAuditContext;
use App\Support\SecurityAuditEventData;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tests\TestCase;

/** GUARDED MYSQL ONLY. Authored in Batch A; execution needs separate exact runner approval. */
class SecurityAuditTest extends TestCase
{
    private const ORIGIN = '019a52bc-0000-7000-8000-000000000001';

    protected function setUp(): void
    {
        parent::setUp();
        config(['security-audit.origin_uuid' => self::ORIGIN]);
    }

    private function event(User $actor, User $target, ?string $eventUuid = null, ?string $operationUuid = null, int $ordinal = 1, ?array $details = null): SecurityAuditEventData
    {
        return new SecurityAuditEventData(
            context: new SecurityAuditContext(self::ORIGIN, $operationUuid ?? (string) Str::uuid7(), (string) Str::uuid7(), 'user', (string) $actor->id, [
                'role' => 'member', 'admin_role' => null, 'admin_position' => null,
            ]),
            eventUuid: $eventUuid ?? (string) Str::uuid7(), eventOrdinal: $ordinal,
            action: SecurityAuditAction::IdentityEmailChanged, outcome: SecurityAuditOutcome::Success,
            resourceType: 'user', resourceKey: (string) $target->id, phase: 'database_commit',
            verification: 'passed', verificationMethod: 'local_password', afterState: ['changed' => true], details: $details,
        );
    }

    public function test_success_and_mutation_commit_on_the_exact_owning_connection(): void
    {
        $actor = $this->auditUser(['role' => 'member', 'admin_role' => null, 'admin_position' => null]);
        $target = $this->auditUser();
        $event = $this->event($actor, $target);
        $connection = $target->getConnection();
        $connection->transaction(function () use ($target, $connection, $event): void {
            $target->name = 'Synthetic audit mutation';
            $target->save();
            self::assertSame($event->eventUuid, app(SecurityAudit::class)->appendRequiredSuccess($connection, $event, $target));
        });

        self::assertSame('Synthetic audit mutation', $target->fresh()->name);
        $stored = SecurityAuditEvent::where('event_uuid', $event->eventUuid)->firstOrFail();
        self::assertSame((string) $actor->id, $stored->actor_key);
        self::assertSame(['changed' => true], $stored->after_state);
        self::assertNull($stored->before_state);
        self::assertSame(SecurityAuditAction::IdentityEmailChanged, $stored->action);
    }

    public function test_outer_rollback_removes_nested_success_and_domain_mutation(): void
    {
        $target = $this->auditUser(['name' => 'Before']);
        $event = $this->event($target, $target);
        $connection = $target->getConnection();
        try {
            $connection->transaction(function () use ($target, $event, $connection): void {
                $connection->transaction(function () use ($target, $event, $connection): void {
                    $target->name = 'Should roll back';
                    $target->save();
                    app(SecurityAudit::class)->appendRequiredSuccess($connection, $event, $target);
                });
                throw new RuntimeException('Synthetic outer failure.');
            });
            self::fail('Expected synthetic rollback.');
        } catch (RuntimeException $exception) {
            self::assertSame('Synthetic outer failure.', $exception->getMessage());
        }
        self::assertSame('Before', $target->fresh()->name);
        self::assertFalse(SecurityAuditEvent::where('event_uuid', $event->eventUuid)->exists());
    }

    public function test_duplicate_insert_failure_rolls_back_the_entire_later_mutation(): void
    {
        $target = $this->auditUser(['name' => 'Before']);
        $event = $this->event($target, $target);
        $connection = $target->getConnection();
        $connection->transaction(fn () => app(SecurityAudit::class)->appendRequiredSuccess($connection, $event, $target));
        try {
            $connection->transaction(function () use ($connection, $target, $event): void {
                $target->name = 'Must not commit';
                $target->save();
                app(SecurityAudit::class)->appendRequiredSuccess($connection, $event, $target);
            });
            self::fail('Expected duplicate ledger insertion to abort.');
        } catch (QueryException $exception) {
            self::assertSame('23000', (string) $exception->getCode());
        }
        self::assertSame('Before', $target->fresh()->name);
        self::assertSame(1, SecurityAuditEvent::where('event_uuid', $event->eventUuid)->count());
    }

    public function test_event_ordinal_is_unique_independently_of_event_uuid(): void
    {
        $target = $this->auditUser();
        $operation = (string) Str::uuid7();
        $connection = $target->getConnection();
        $first = $this->event($target, $target, operationUuid: $operation);
        $second = $this->event($target, $target, operationUuid: $operation);
        $connection->transaction(fn () => app(SecurityAudit::class)->appendRequiredSuccess($connection, $first, $target));
        $this->expectException(QueryException::class);
        $connection->transaction(fn () => app(SecurityAudit::class)->appendRequiredSuccess($connection, $second, $target));
    }

    public function test_denial_is_committed_only_in_a_separate_observation_transaction(): void
    {
        $context = new SecurityAuditContext(self::ORIGIN, (string) Str::uuid7(), (string) Str::uuid7(), 'anonymous', null, null);
        $event = new SecurityAuditEventData(
            context: $context, eventUuid: (string) Str::uuid7(), eventOrdinal: 1,
            action: SecurityAuditAction::AccountDeleted, outcome: SecurityAuditOutcome::Denied,
            resourceType: 'user', resourceKey: null, phase: 'admission',
            verification: 'not_attempted', verificationMethod: 'none', reasonCode: 'unauthenticated',
        );
        $connection = DB::connection();
        $connection->beginTransaction();
        try {
            app(SecurityAudit::class)->appendObservation($connection, $event);
            self::fail('Nested denial must be refused.');
        } catch (LogicException) {
            self::assertFalse(SecurityAuditEvent::where('event_uuid', $event->eventUuid)->exists());
        } finally {
            $connection->rollBack();
        }
        app(SecurityAudit::class)->appendObservation($connection, $event);
        self::assertTrue(SecurityAuditEvent::where('event_uuid', $event->eventUuid)->exists());
    }

    public function test_historical_attribution_survives_account_deletion_without_fk_rewrite(): void
    {
        $target = $this->auditUser(['role' => 'member', 'committee_key' => null]);
        $event = $this->event($target, $target);
        $connection = $target->getConnection();
        $connection->transaction(fn () => app(SecurityAudit::class)->appendRequiredSuccess($connection, $event, $target));
        $before = (array) $connection->table('security_audit_events')->where('event_uuid', $event->eventUuid)->first();
        $target->delete();
        self::assertSame($before, (array) $connection->table('security_audit_events')->where('event_uuid', $event->eventUuid)->first());
    }

    public function test_mysql_check_rejects_non_object_and_oversize_json(): void
    {
        $expectedCheckCode = match (DB::connection()->getDriverName()) {
            'mysql' => 3819,
            'mariadb' => 4025,
            default => throw new LogicException('JSON constraint test requires MySQL or MariaDB.'),
        };
        $target = $this->auditUser();
        $row = $this->event($target, $target)->toRow(new DateTimeImmutable);
        foreach (['[]', json_encode(['synthetic_padding' => str_repeat('x', 16385)], JSON_THROW_ON_ERROR)] as $badJson) {
            $row['event_uuid'] = (string) Str::uuid7();
            $row['operation_uuid'] = (string) Str::uuid7();
            $row['context'] = $badJson;
            try {
                DB::table('security_audit_events')->insert($row);
                self::fail('Expected enforced database JSON constraint.');
            } catch (QueryException $exception) {
                self::assertSame($expectedCheckCode, $exception->errorInfo[1]);
            }
        }
    }

    public function test_schema_has_no_foreign_keys_and_uses_innodb(): void
    {
        $connection = DB::connection();
        $table = $connection->selectOne('SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', ['security_audit_events']);
        self::assertSame('InnoDB', $table->engine);
        $foreignKeys = $connection->select('SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ?', ['security_audit_events']);
        self::assertSame([], $foreignKeys);
    }

    public function test_two_events_in_one_operation_commit_together_and_jointly_roll_back(): void
    {
        $target = $this->auditUser();
        $connection = $target->getConnection();
        foreach ([false, true] as $rollback) {
            $operation = (string) Str::uuid7();
            $first = $this->event($target, $target, operationUuid: $operation);
            $second = $this->event($target, $target, operationUuid: $operation, ordinal: 2);
            try {
                $connection->transaction(function () use ($connection, $target, $first, $second, $rollback): void {
                    foreach ([$first, $second] as $event) {
                        app(SecurityAudit::class)->appendRequiredSuccess($connection, $event, $target);
                    }
                    if ($rollback) {
                        throw new RuntimeException('Synthetic joint rollback.');
                    }
                });
            } catch (RuntimeException $exception) {
                self::assertTrue($rollback);
                self::assertSame('Synthetic joint rollback.', $exception->getMessage());
            }
            self::assertSame($rollback ? 0 : 2, SecurityAuditEvent::where('operation_uuid', $operation)->count());
        }
    }

    public function test_required_success_outside_real_transaction_is_refused(): void
    {
        $target = $this->auditUser();
        $event = $this->event($target, $target);
        self::assertSame(0, $target->getConnection()->transactionLevel());
        try {
            app(SecurityAudit::class)->appendRequiredSuccess($target->getConnection(), $event, $target);
            self::fail('Expected transaction guard.');
        } catch (LogicException) {
            self::assertFalse(SecurityAuditEvent::where('event_uuid', $event->eventUuid)->exists());
        }
    }

    public function test_failed_domain_write_rolls_back_already_appended_success(): void
    {
        $target = $this->auditUser(['name' => 'Before']);
        $other = $this->auditUser();
        $event = $this->event($target, $target);
        $connection = $target->getConnection();
        try {
            $connection->transaction(function () use ($connection, $target, $other, $event): void {
                app(SecurityAudit::class)->appendRequiredSuccess($connection, $event, $target);
                $target->email = $other->email;
                $target->save();
            });
            self::fail('Expected unique email violation.');
        } catch (QueryException $exception) {
            self::assertSame('23000', (string) $exception->getCode());
        }
        self::assertSame('Before', $target->fresh()->name);
        self::assertFalse(SecurityAuditEvent::where('event_uuid', $event->eventUuid)->exists());
    }

    public function test_prohibited_payload_aborts_mutation_without_audit_insert(): void
    {
        $target = $this->auditUser(['name' => 'Before']);
        $connection = $target->getConnection();
        $before = SecurityAuditEvent::count();
        try {
            $connection->transaction(function () use ($target): void {
                $target->name = 'Should roll back';
                $target->save();
                $this->event($target, $target, details: ['password' => 'synthetic-prohibited-value']);
            });
            self::fail('Expected closed payload rejection.');
        } catch (InvalidArgumentException) {
            self::assertSame('Before', $target->fresh()->name);
        }
        self::assertSame($before, SecurityAuditEvent::count());
    }

    public function test_json_and_utc_microseconds_round_trip_with_bounded_explain(): void
    {
        $target = $this->auditUser();
        $row = $this->event($target, $target)->toRow(new DateTimeImmutable('2026-11-05T01:02:03.456789+00:00'));
        // Controlled synthetic raw insert tests the DDL boundary, not the DTO allowlist.
        $row['context'] = json_encode(['synthetic_padding' => str_repeat('x', 15000)], JSON_THROW_ON_ERROR);
        $connection = $target->getConnection();
        $connection->table('security_audit_events')->insert($row);
        $stored = $connection->table('security_audit_events')->where('event_uuid', $row['event_uuid'])->first();
        self::assertSame(json_decode($row['context'], true), json_decode($stored->context, true));
        self::assertSame($row['occurred_at'], $stored->occurred_at);
        self::assertSame('2026-11-05 01:02:03.456789', $stored->recorded_at);
        $plan = $connection->select('EXPLAIN SELECT id FROM security_audit_events WHERE event_uuid = ? LIMIT 1', [$row['event_uuid']]);
        self::assertCount(1, $plan);
        self::assertSame('sae_event_uq', $plan[0]->key);
        self::assertLessThanOrEqual(1, (int) $plan[0]->rows);
    }

    public function test_schema_down_refuses_without_sql_or_bookkeeping_changes(): void
    {
        $connection = DB::connection();
        $before = $connection->select('SHOW CREATE TABLE security_audit_events');
        $markers = $connection->table('migrations')->orderBy('id')->get()->toArray();
        $count = SecurityAuditEvent::count();
        $migration = require database_path('migrations/2026_11_05_230000_create_security_audit_events_table.php');
        $connection->enableQueryLog();
        $connection->flushQueryLog();
        try {
            $migration->down();
            self::fail('Expected controlled disposal refusal.');
        } catch (LogicException $exception) {
            self::assertSame('Security audit removal requires separately approved controlled disposal.', $exception->getMessage());
            self::assertSame([], $connection->getQueryLog());
        } finally {
            $connection->disableQueryLog();
        }
        self::assertEquals($before, $connection->select('SHOW CREATE TABLE security_audit_events'));
        self::assertEquals($markers, $connection->table('migrations')->orderBy('id')->get()->toArray());
        self::assertSame($count, SecurityAuditEvent::count());
    }
}
