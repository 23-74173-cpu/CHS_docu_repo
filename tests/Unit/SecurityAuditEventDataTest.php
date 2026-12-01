<?php

namespace Tests\Unit;

use App\Enums\SecurityAuditAction;
use App\Enums\SecurityAuditOutcome;
use App\Models\SecurityAuditEvent;
use App\Models\User;
use App\Policies\SecurityAuditPolicy;
use App\Services\SecurityAudit;
use App\Services\SecurityAuditContext;
use App\Support\SecurityAuditEventData;
use DateTimeImmutable;
use Illuminate\Auth\Access\Gate;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** No Laravel bootstrap, environment loading, PDO or database resolver. */
class SecurityAuditEventDataTest extends TestCase
{
    private const ORIGIN = '019a52bc-0000-7000-8000-000000000001';

    private const OPERATION = '019a52bc-0000-7000-8000-000000000002';

    private const REQUEST = '019a52bc-0000-7000-8000-000000000003';

    private const EVENT = '019a52bc-0000-7000-8000-000000000004';

    private function context(): SecurityAuditContext
    {
        return new SecurityAuditContext(self::ORIGIN, self::OPERATION, self::REQUEST, 'user', '7', [
            'role' => 'admin', 'admin_role' => 'adviser', 'admin_position' => null,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function event(array $overrides = []): SecurityAuditEventData
    {
        return new SecurityAuditEventData(...array_replace([
            'context' => $this->context(), 'eventUuid' => self::EVENT, 'eventOrdinal' => 1,
            'action' => SecurityAuditAction::IdentityEmailChanged,
            'outcome' => SecurityAuditOutcome::Success, 'resourceType' => 'user', 'resourceKey' => '9',
            'phase' => 'database_commit', 'verification' => 'passed', 'verificationMethod' => 'local_password',
            'afterState' => ['changed' => true],
        ], $overrides));
    }

    public function test_foundation_classes_exist(): void
    {
        self::assertTrue(class_exists(SecurityAuditEventData::class));
        self::assertTrue(method_exists(SecurityAuditEventData::class, 'toRow'));
    }

    public function test_projects_immutable_attribution_and_explicit_utc_timestamps(): void
    {
        $event = $this->event();
        $time = new DateTimeImmutable('2026-11-05T12:34:56.123456+08:00');
        $row = $event->toRow($time);
        self::assertSame(self::EVENT, $row['event_uuid']);
        self::assertSame(self::OPERATION, $row['operation_uuid']);
        self::assertSame('7', $row['actor_key']);
        self::assertSame('9', $row['resource_key']);
        self::assertSame('2026-11-05 04:34:56.123456', $row['recorded_at']);
        self::assertSame('database_commit', $row['phase']);
        self::assertSame('{"changed":true}', $row['after_state']);
        self::assertSame(1, $row['schema_version']);
        self::assertCount(23, $row);
        self::assertSame($row, $event->toRow($time));
    }

    public function test_password_reset_has_a_distinct_audit_action(): void
    {
        self::assertTrue(defined(SecurityAuditAction::class.'::CredentialPasswordReset'));

        $event = $this->event([
            'action' => SecurityAuditAction::CredentialPasswordReset,
            'verificationMethod' => 'email_reset_token',
            'afterState' => ['changed' => true, 'credential_kind' => 'local'],
        ]);

        self::assertSame('credential.password_reset', $event->toRow(new DateTimeImmutable)['action']);
        self::assertSame('email_reset_token', $event->toRow(new DateTimeImmutable)['verification_method']);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidEvents(): iterable
    {
        yield 'non-v7 event' => [['eventUuid' => '550e8400-e29b-41d4-a716-446655440000']];
        yield 'zero ordinal' => [['eventOrdinal' => 0]];
        yield 'large ordinal' => [['eventOrdinal' => 65536]];
        yield 'wrong resource' => [['resourceType' => 'folder']];
        yield 'float-like identifier' => [['resourceKey' => '9.0']];
        yield 'float identifier without string coercion' => [['resourceKey' => 9.0]];
        yield 'integer identifier without string coercion' => [['resourceKey' => 9]];
        yield 'fractional ordinal' => [['eventOrdinal' => 1.5]];
        yield 'string ordinal' => [['eventOrdinal' => '1']];
        yield 'leading zero identifier' => [['resourceKey' => '09']];
        yield 'identifier overflow' => [['resourceKey' => '18446744073709551616']];
        yield 'missing success target' => [['resourceKey' => null]];
        yield 'unknown phase' => [['phase' => 'after_commit']];
        yield 'relabelled mutation' => [['phase' => 'external_effect']];
        yield 'no proof on success' => [['verification' => 'not_required', 'verificationMethod' => 'none']];
        yield 'google not proof' => [['verificationMethod' => 'google']];
        yield 'email token cannot prove ordinary password change' => [[
            'action' => SecurityAuditAction::CredentialPasswordChanged,
            'verificationMethod' => 'email_reset_token',
            'afterState' => ['changed' => true, 'credential_kind' => 'local'],
        ]];
        yield 'unknown schema' => [['schemaVersion' => 2]];
        yield 'secret field' => [['afterState' => ['changed' => true, 'actor_password' => 'DO_NOT_LOG']]];
        yield 'raw email' => [['afterState' => ['changed' => true, 'email' => 'DO_NOT_LOG']]];
        yield 'false changed' => [['afterState' => ['changed' => false]]];
        yield 'wrong boolean' => [['afterState' => ['changed' => 1]]];
        yield 'unknown context' => [['details' => ['headers' => ['DO_NOT_LOG']]]];
        yield 'arbitrary object' => [['details' => ['related_operation_uuid' => new \stdClass]]];
        yield 'malformed utf8' => [['details' => ["\xB1" => true]]];
        yield 'denied with snapshot' => [['outcome' => SecurityAuditOutcome::Denied, 'phase' => 'admission', 'reasonCode' => 'proof_invalid', 'verification' => 'failed']];
        yield 'success reason mismatch' => [['reasonCode' => 'proof_invalid']];
        yield 'invalid cause' => [['causationEventUuid' => 'DO_NOT_LOG']];
        yield 'self cause' => [['causationEventUuid' => self::EVENT]];
        yield 'no snapshots' => [['afterState' => null]];
    }

    #[DataProvider('invalidEvents')]
    public function test_rejects_invalid_or_sensitive_events_without_echoing_input(array $overrides): void
    {
        try {
            $this->event($overrides);
            self::fail('Expected bounded event validation failure.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Invalid security audit event.', $exception->getMessage());
            self::assertNull($exception->getPrevious());
        }
    }

    public function test_denials_have_no_state_or_inaccessible_resource_attribution(): void
    {
        $row = $this->event([
            'outcome' => SecurityAuditOutcome::Denied, 'phase' => 'admission',
            'verification' => 'not_attempted', 'verificationMethod' => 'none',
            'reasonCode' => 'policy_denied', 'resourceKey' => null, 'afterState' => null,
        ])->toRow(new DateTimeImmutable);
        self::assertNull($row['before_state']);
        self::assertNull($row['after_state']);
        self::assertNull($row['resource_key']);
        $this->expectException(InvalidArgumentException::class);
        $this->event([
            'outcome' => SecurityAuditOutcome::Denied, 'phase' => 'admission',
            'verification' => 'not_attempted', 'verificationMethod' => 'none',
            'reasonCode' => 'policy_denied', 'afterState' => null,
        ]);
    }

    public function test_assignment_bounds_codes_and_nested_keys_fail_closed(): void
    {
        $tuple = ['committee_key' => 'cfim', 'position' => 'member', 'active' => true, 'expires_at' => null];
        $event = $this->event([
            'action' => SecurityAuditAction::MembershipChanged,
            'beforeState' => ['assignments' => []],
            'afterState' => ['assignments' => array_fill(0, 20, $tuple)],
            'committeeKeys' => ['cfim'],
        ]);
        self::assertCount(20, json_decode($event->toRow(new DateTimeImmutable)['after_state'], true)['assignments']);
        foreach ([array_fill(0, 21, $tuple), [array_replace($tuple, ['position' => 'DO_NOT_LOG'])], [array_replace($tuple, ['committee_key' => 'unknown'])], [$tuple + ['password' => 'DO_NOT_LOG']]] as $assignments) {
            try {
                $this->event(['action' => SecurityAuditAction::MembershipChanged, 'afterState' => ['assignments' => $assignments], 'committeeKeys' => ['cfim']]);
                self::fail('Unsafe assignment accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid security audit event.', $exception->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $event->assertCommitteeKeys([]);
    }

    public function test_reference_arrays_and_total_encoded_json_are_bounded(): void
    {
        $reference = ['store' => 'document_activity', 'id' => '18446744073709551615'];
        $this->event(['details' => ['domain_events' => array_fill(0, 32, $reference)]]);
        $this->expectException(InvalidArgumentException::class);
        $this->event(['details' => ['domain_events' => array_fill(0, 33, $reference)]]);
    }

    public function test_event_registry_covers_every_approved_taxonomy_with_no_mutation_phase_escape(): void
    {
        self::assertCount(24, SecurityAuditAction::cases());
        foreach (SecurityAuditAction::cases() as $action) {
            self::assertNotEmpty($action->resourceTypes());
            self::assertNotEmpty($action->stateFields());
            self::assertSame(str_starts_with($action->value, 'effect.') || str_starts_with($action->value, 'audit.'), ! $action->isMutation());
        }
    }

    public function test_context_rejects_unknown_actor_codes_and_untrusted_values(): void
    {
        foreach ([['user', '0', null], ['user', 7.0, ['role' => 'admin', 'admin_role' => 'adviser', 'admin_position' => null]], ['user', '7', ['role' => 'admin', 'admin_role' => null, 'admin_position' => 'Adviser']], ['anonymous', '7', null], ['system', 'DO_NOT_LOG', null]] as [$kind, $key, $scope]) {
            try {
                new SecurityAuditContext(self::ORIGIN, self::OPERATION, self::REQUEST, $kind, $key, $scope);
                self::fail('Unsafe context accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid security audit context.', $exception->getMessage());
            }
        }
    }

    public function test_attribution_snapshot_does_not_retain_caller_array_references(): void
    {
        $role = 'admin';
        $scope = ['role' => &$role, 'admin_role' => 'adviser', 'admin_position' => null];
        $context = new SecurityAuditContext(self::ORIGIN, self::OPERATION, self::REQUEST, 'user', '7', $scope);
        $role = 'DO_NOT_LOG';
        self::assertSame('admin', $context->actorScope['role']);
        self::assertStringNotContainsString('DO_NOT_LOG', $this->event(['context' => $context])->toRow(new DateTimeImmutable)['actor_scope']);
    }

    public function test_workflow_stage_and_guest_identifiers_match_domain_storage(): void
    {
        $tuple = ['committee_key' => 'cfim', 'stage' => 'review', 'user_id' => '9', 'active' => true];
        $row = $this->event([
            'action' => SecurityAuditAction::WorkflowAuthorityChanged,
            'resourceType' => 'authority_set', 'resourceKey' => 'cfim', 'committeeKeys' => ['cfim'],
            'beforeState' => ['authorities' => []], 'afterState' => ['authorities' => [$tuple]],
        ])->toRow(new DateTimeImmutable);
        self::assertStringContainsString('"stage":"review"', $row['after_state']);
        $this->event([
            'action' => SecurityAuditAction::GuestDeliveryRevoked, 'resourceType' => 'guest_grant', 'resourceKey' => self::EVENT,
            'afterState' => ['revoked' => true, 'receipt_invalidated' => true],
            'details' => ['request_id' => '7', 'grant_ids' => [self::EVENT]],
        ]);
        self::assertTrue(true);
    }

    public function test_recipient_identity_cannot_be_retyped_as_a_different_subject(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->event([
            'action' => SecurityAuditAction::DocumentGrantCreated, 'resourceType' => 'share', 'committeeKeys' => ['cfim'],
            'afterState' => ['document_id' => '1', 'version_id' => '2', 'recipient_type' => 'user', 'recipient_key' => 'cfim', 'active' => true, 'expires_at' => null],
        ]);
    }

    public function test_nonmutation_observation_cannot_carry_success_proof_or_fabricate_causation(): void
    {
        $row = $this->event([
            'action' => SecurityAuditAction::EffectObserved, 'resourceType' => 'user',
            'phase' => 'external_effect', 'reasonCode' => 'reconciled',
            'verification' => 'not_required', 'verificationMethod' => 'none',
            'causationEventUuid' => self::REQUEST,
            'afterState' => ['effect_code' => 'profile_media_cleanup', 'absent' => true],
        ])->toRow(new DateTimeImmutable);
        self::assertSame('not_required', $row['verification']);
        $this->expectException(InvalidArgumentException::class);
        $this->event(['action' => SecurityAuditAction::EffectObserved, 'phase' => 'external_effect']);
    }

    public function test_oversize_and_recursive_payloads_are_rejected_before_serialization(): void
    {
        $cycle = [];
        $cycle['related_operation_uuid'] = &$cycle;
        foreach ([['related_operation_uuid' => str_repeat('x', 16385)], $cycle] as $details) {
            try {
                $this->event(['details' => $details]);
                self::fail('Unbounded payload accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid security audit event.', $exception->getMessage());
            }
        }
    }

    public function test_model_cannot_save_delete_touch_or_increment_even_quietly(): void
    {
        foreach (['save', 'saveQuietly', 'delete', 'deleteQuietly', 'forceDelete', 'touch', 'increment', 'decrement', 'incrementQuietly', 'decrementQuietly'] as $method) {
            $model = new SecurityAuditEvent;
            $model->exists = true;
            try {
                in_array($method, ['increment', 'decrement', 'incrementQuietly', 'decrementQuietly'], true) ? $model->$method('id') : $model->$method();
                self::fail('Immutable model write accepted.');
            } catch (LogicException $exception) {
                self::assertSame('Security audit events are read-only models; use the audit writer.', $exception->getMessage());
            }
        }
        self::assertFalse((new SecurityAuditEvent)->usesTimestamps());
    }

    public function test_policy_discovery_is_explicit_without_booting_laravel(): void
    {
        $gate = new Gate(new Container, fn () => null);
        self::assertInstanceOf(SecurityAuditPolicy::class, $gate->getPolicyFor(SecurityAuditEvent::class));
        $policy = new SecurityAuditPolicy;
        self::assertFalse($policy->viewAny(null));
        foreach (['create', 'update', 'delete', 'forceDelete', 'restore', 'deleteAny', 'forceDeleteAny'] as $ability) {
            self::assertFalse($policy->$ability(null, new SecurityAuditEvent));
        }
    }

    public function test_required_writer_rejects_missing_transaction_without_database_access(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('getDriverName')->willReturn('mysql');
        $connection->method('transactionLevel')->willReturn(0);
        $connection->expects(self::never())->method('table');
        $this->expectException(LogicException::class);
        (new SecurityAudit(new Repository(['security-audit' => ['origin_uuid' => self::ORIGIN]])))
            ->appendRequiredSuccess($connection, $this->event(), $this->createMock(Model::class));
    }

    public function test_observation_writer_rejects_mutation_success_or_active_transaction(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('getDriverName')->willReturn('mysql');
        $connection->method('transactionLevel')->willReturn(1);
        $connection->expects(self::never())->method('table');
        $connection->expects(self::never())->method('transaction');
        $this->expectException(LogicException::class);
        (new SecurityAudit(new Repository))->appendObservation($connection, $this->event());
    }

    public function test_writer_refuses_a_different_resource_connection_before_insert(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('getDriverName')->willReturn('mysql');
        $connection->method('transactionLevel')->willReturn(1);
        $connection->expects(self::never())->method('table');
        $resource = $this->createMock(Model::class);
        $resource->method('getConnection')->willReturn($this->createMock(Connection::class));
        $this->expectException(LogicException::class);
        (new SecurityAudit(new Repository(['security-audit' => ['origin_uuid' => self::ORIGIN]])))
            ->appendRequiredSuccess($connection, $this->event(), $resource);
    }

    /** @return iterable<string, array{string, ?string, bool}> */
    public static function readerIdentities(): iterable
    {
        yield 'canonical Super Admin/Adviser' => ['admin', 'adviser', true];
        yield 'Legacy Admin' => ['admin', null, false];
        yield 'executive' => ['admin', 'executive', false];
        yield 'titled member' => ['member', null, false];
        yield 'unknown admin scope' => ['admin', 'unknown', false];
        yield 'missing role' => ['', 'adviser', false];
    }

    #[DataProvider('readerIdentities')]
    public function test_policy_uses_requeried_canonical_identity_not_dirty_actor_fields(string $role, ?string $adminRole, bool $allowed): void
    {
        $persisted = new User;
        $persisted->setRawAttributes(['id' => 7, 'role' => $role, 'admin_role' => $adminRole, 'position' => 'Adviser']);
        $query = $this->createMock(\Illuminate\Database\Eloquent\Builder::class);
        $query->expects(self::once())->method('whereKey')->with(7)->willReturnSelf();
        $query->expects(self::once())->method('first')->with(['id', 'role', 'admin_role'])->willReturn($persisted);
        $actor = $this->createMock(User::class);
        $actor->exists = true;
        $actor->method('getKey')->willReturn(7);
        $actor->method('newQuery')->willReturn($query);
        self::assertSame($allowed, (new SecurityAuditPolicy)->viewAny($actor));
        foreach (['create', 'update', 'delete', 'forceDelete', 'restore', 'deleteAny', 'forceDeleteAny'] as $ability) {
            self::assertFalse((new SecurityAuditPolicy)->$ability($actor, new SecurityAuditEvent));
        }
    }

    public function test_bulk_eloquent_mutators_are_denied_without_database_resolution(): void
    {
        $connection = $this->createMock(Connection::class);
        $base = new Builder($connection);
        $query = (new SecurityAuditEvent)->newEloquentBuilder($base);
        foreach (['update' => [[]], 'upsert' => [[], ['id']], 'delete' => [], 'forceDelete' => [], 'touch' => [], 'increment' => ['id'], 'decrement' => ['id']] as $method => $args) {
            try {
                $query->$method(...$args);
                self::fail('Bulk immutable write accepted.');
            } catch (LogicException $exception) {
                self::assertSame('Security audit events are read-only models; use the audit writer.', $exception->getMessage());
            }
        }
    }

    /** @return iterable<string, array{bool}> */
    public static function insertResults(): iterable
    {
        yield 'insert succeeds' => [true];
        yield 'driver returns false' => [false];
    }

    #[DataProvider('insertResults')]
    public function test_required_writer_uses_one_insert_and_never_commits_or_swallows_failure(bool $inserted): void
    {
        $config = new Repository(['security-audit' => ['origin_uuid' => self::ORIGIN], 'committees' => ['operational' => [], 'allow_demo' => false]]);
        $previous = Container::getInstance();
        $container = new Container;
        $container->instance('config', $config);
        Container::setInstance($container);
        try {
            $pdo = $this->createMock(\PDO::class);
            $pdo->method('inTransaction')->willReturn(true);
            $connection = $this->createMock(Connection::class);
            $connection->method('getDriverName')->willReturn('mysql');
            $connection->method('transactionLevel')->willReturn(2);
            $connection->method('getPdo')->willReturn($pdo);
            $connection->expects(self::never())->method('transaction');
            $connection->expects(self::never())->method('commit');
            $builder = $this->createMock(Builder::class);
            $builder->expects(self::once())->method('insert')->with(self::callback(fn (array $row): bool => $row['event_uuid'] === self::EVENT && $row['actor_key'] === '7'))->willReturn($inserted);
            $connection->expects(self::once())->method('table')->with('security_audit_events')->willReturn($builder);
            $resource = $this->createMock(Model::class);
            $resource->method('getConnection')->willReturn($connection);
            $resource->method('getTable')->willReturn('users');
            $resource->method('getKey')->willReturn(9);
            if (! $inserted) {
                $this->expectException(RuntimeException::class);
            }
            self::assertSame(self::EVENT, (new SecurityAudit($config))->appendRequiredSuccess($connection, $this->event(), $resource));
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_writer_refuses_missing_origin_before_any_insert(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('getDriverName')->willReturn('mysql');
        $connection->method('transactionLevel')->willReturn(1);
        $pdo = $this->createMock(\PDO::class);
        $pdo->method('inTransaction')->willReturn(true);
        $connection->method('getPdo')->willReturn($pdo);
        $connection->expects(self::never())->method('table');
        $resource = $this->createMock(Model::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTable')->willReturn('users');
        $resource->method('getKey')->willReturn(9);
        $this->expectException(LogicException::class);
        (new SecurityAudit(new Repository))->appendRequiredSuccess($connection, $this->event(), $resource);
    }

    public function test_observation_insert_owns_only_its_short_transaction_and_propagates_driver_errors(): void
    {
        $config = new Repository(['security-audit' => ['origin_uuid' => self::ORIGIN], 'committees' => ['operational' => []]]);
        $previous = Container::getInstance();
        $container = new Container;
        $container->instance('config', $config);
        Container::setInstance($container);
        try {
            $event = $this->event([
                'outcome' => SecurityAuditOutcome::Failure, 'phase' => 'observation',
                'reasonCode' => 'result_unknown', 'afterState' => null,
            ]);
            $connection = $this->createMock(Connection::class);
            $connection->method('getDriverName')->willReturn('mysql');
            $connection->method('transactionLevel')->willReturn(0);
            $pdo = $this->createMock(\PDO::class);
            $pdo->method('inTransaction')->willReturn(false);
            $connection->method('getPdo')->willReturn($pdo);
            $builder = $this->createMock(Builder::class);
            $failure = new RuntimeException('Synthetic driver failure.');
            $builder->expects(self::once())->method('insert')->willThrowException($failure);
            $connection->method('table')->willReturn($builder);
            $connection->expects(self::once())->method('transaction')->with(self::isInstanceOf(\Closure::class), 1)
                ->willReturnCallback(fn (\Closure $callback) => $callback());
            $this->expectExceptionObject($failure);
            (new SecurityAudit($config))->appendObservation($connection, $event);
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_expiry_is_strict_utc_and_authority_chunks_are_bounded(): void
    {
        $tuple = ['committee_key' => 'cfim', 'position' => 'member', 'active' => true, 'expires_at' => '2026-11-05T12:34:56.123456Z'];
        $this->event(['action' => SecurityAuditAction::MembershipChanged, 'beforeState' => ['assignments' => []], 'afterState' => ['assignments' => [$tuple]], 'committeeKeys' => ['cfim']]);
        foreach (['2026-02-30T12:34:56.123456Z', '2026-11-05T12:34:56.123456+08:00', 'DO_NOT_LOG'] as $expiry) {
            try {
                $this->event(['action' => SecurityAuditAction::MembershipChanged, 'beforeState' => ['assignments' => []], 'afterState' => ['assignments' => [array_replace($tuple, ['expires_at' => $expiry])]], 'committeeKeys' => ['cfim']]);
                self::fail('Invalid expiry accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid security audit event.', $exception->getMessage());
            }
        }
        $authority = ['committee_key' => 'cfim', 'stage' => 'approval', 'user_id' => '9', 'active' => true];
        $this->expectException(InvalidArgumentException::class);
        $this->event(['action' => SecurityAuditAction::WorkflowAuthorityChanged, 'resourceType' => 'authority_set', 'resourceKey' => 'cfim', 'committeeKeys' => ['cfim'], 'beforeState' => ['authorities' => []], 'afterState' => ['authorities' => array_fill(0, 33, $authority)]]);
    }

    public function test_unpinned_document_grant_is_auditable_but_an_empty_version_is_not(): void
    {
        // QA-8.10-17: shares without a pinned version (nullable FK) must still be revocable and audited.
        $unpinned = ['document_id' => '1', 'version_id' => null, 'recipient_type' => 'committee', 'recipient_key' => 'cfim', 'active' => true, 'expires_at' => null];
        $event = $this->event(['action' => SecurityAuditAction::DocumentGrantRevoked, 'resourceType' => 'share', 'resourceKey' => '5', 'committeeKeys' => ['cfim'], 'beforeState' => $unpinned, 'afterState' => ['revoked' => true]]);
        $this->assertInstanceOf(SecurityAuditEventData::class, $event);
        foreach (['', 'not-an-id'] as $invalid) {
            try {
                $this->event(['action' => SecurityAuditAction::DocumentGrantRevoked, 'resourceType' => 'share', 'resourceKey' => '5', 'committeeKeys' => ['cfim'], 'beforeState' => array_replace($unpinned, ['version_id' => $invalid]), 'afterState' => ['revoked' => true]]);
                $this->fail('An invalid version id must be rejected: '.var_export($invalid, true));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        // The revocation itself is still required.
        $this->expectException(InvalidArgumentException::class);
        $this->event(['action' => SecurityAuditAction::DocumentGrantRevoked, 'resourceType' => 'share', 'resourceKey' => '5', 'committeeKeys' => ['cfim'], 'beforeState' => $unpinned, 'afterState' => []]);
    }

    public function test_every_taxonomy_accepts_its_minimized_success_or_effect_shape(): void
    {
        $share = ['document_id' => '1', 'version_id' => '2', 'recipient_type' => 'committee', 'recipient_key' => 'cfim', 'active' => true, 'expires_at' => null];
        $folderGrant = ['folder_id' => '1', 'subject_type' => 'user', 'subject_key' => '7', 'can_view' => true, 'can_manage' => false, 'expires_at' => null];
        foreach (SecurityAuditAction::cases() as $action) {
            [$before, $after] = match ($action) {
                SecurityAuditAction::AccountCreated => [null, ['role' => 'member']],
                SecurityAuditAction::AccountDeleted => [['role' => 'member'], ['deleted' => true]],
                SecurityAuditAction::MembershipChanged => [['assignments' => []], ['assignments' => [['committee_key' => 'cfim', 'position' => 'member', 'active' => true, 'expires_at' => null]]]],
                SecurityAuditAction::AdministratorScopeChanged => [['admin_role' => null, 'admin_position' => null], ['admin_role' => 'adviser', 'admin_position' => null]],
                SecurityAuditAction::WorkflowAuthorityChanged => [['authorities' => []], ['authorities' => [['committee_key' => 'cfim', 'stage' => 'review', 'user_id' => '7', 'active' => true]]]],
                SecurityAuditAction::RosterDeactivated => [['active' => true], ['active' => false]],
                SecurityAuditAction::FolderDeleted => [['scope' => 'personal'], ['deleted' => true]],
                SecurityAuditAction::FolderArchived, SecurityAuditAction::DocumentArchived => [['archived' => false], ['archived' => true]],
                SecurityAuditAction::DocumentGrantCreated => [null, $share],
                SecurityAuditAction::DocumentGrantChanged => [$share, array_replace($share, ['expires_at' => '2027-01-01T00:00:00.000000Z'])],
                SecurityAuditAction::DocumentGrantRevoked => [$share, ['revoked' => true]],
                SecurityAuditAction::FolderGrantChanged => [null, $folderGrant],
                SecurityAuditAction::FolderGrantRevoked => [$folderGrant, ['revoked' => true]],
                SecurityAuditAction::GuestDeliveryRevoked => [null, ['revoked' => true, 'receipt_invalidated' => false]],
                SecurityAuditAction::IdentityEmailChanged => [null, ['changed' => true]],
                SecurityAuditAction::CredentialPasswordChanged, SecurityAuditAction::CredentialPasswordReset => [null, ['changed' => true, 'credential_kind' => 'local']],
                SecurityAuditAction::ProfileMediaChanged => [null, ['removed' => true, 'replaced' => false, 'cleanup_pending' => true]],
                SecurityAuditAction::EffectCompleted, SecurityAuditAction::EffectFailed, SecurityAuditAction::EffectObserved => [null, ['effect_code' => 'profile_media_cleanup']],
                SecurityAuditAction::AuditAnnotation => [null, ['annotation_code' => 'result_reconciled']],
                SecurityAuditAction::AuditRead => [null, ['access_kind' => 'list']],
            };
            $type = $action->resourceTypes()[0];
            $key = match ($type) {
                'authority_set' => 'cfim', 'audit', 'guest_grant' => self::REQUEST, default => '9'
            };
            $nonmutation = ! $action->isMutation();
            $event = $this->event([
                'action' => $action, 'resourceType' => $type, 'resourceKey' => $key,
                'beforeState' => $before, 'afterState' => $after, 'committeeKeys' => ['cfim'],
                'outcome' => $action === SecurityAuditAction::EffectFailed ? SecurityAuditOutcome::Failure : SecurityAuditOutcome::Success,
                'phase' => $action->isMutation() ? 'database_commit' : match ($action) {
                    SecurityAuditAction::AuditRead => 'audit_access', SecurityAuditAction::AuditAnnotation => 'observation', default => 'external_effect'
                },
                'reasonCode' => match ($action) {
                    SecurityAuditAction::EffectFailed => 'effect_failed', SecurityAuditAction::EffectObserved, SecurityAuditAction::AuditAnnotation => 'reconciled', default => null
                },
                'verification' => $nonmutation ? 'not_required' : 'passed', 'verificationMethod' => $nonmutation ? 'none' : 'local_password',
                'causationEventUuid' => $nonmutation ? self::REQUEST : null,
            ]);
            self::assertSame($action->value, $event->toRow(new DateTimeImmutable)['action']);
        }
    }
}
