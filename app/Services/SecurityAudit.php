<?php

namespace App\Services;

use App\Enums\SecurityAuditOutcome;
use App\Support\DatabaseCompatibility;
use App\Support\SecurityAuditEventData;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use RuntimeException;

final class SecurityAudit
{
    public function __construct(private readonly Repository $config) {}

    /** The outer service must roll back on any exception; this method never commits. */
    public function appendRequiredSuccess(Connection $connection, SecurityAuditEventData $event, Model $resource): string
    {
        if (! $event->action->isMutation() || $event->outcome !== SecurityAuditOutcome::Success || $event->phase !== 'database_commit'
            || ! DatabaseCompatibility::isTransactionalDriver($connection->getDriverName()) || $connection->transactionLevel() < 1) {
            throw new LogicException('Required security audit needs the owning database transaction.');
        }
        if ($resource->getConnection() !== $connection) {
            throw new LogicException('Security audit resource connection does not match.');
        }
        $table = match ($event->resourceType) {
            'user' => 'users', 'document' => 'documents', 'folder' => 'folders',
            'share' => 'document_shares', 'folder_grant' => 'folder_grants',
            'guest_grant' => 'guest_delivery_grants', 'authority_set' => 'committee_workflow_authorities',
            'roster_entry' => 'council_roster_entries',
            default => null,
        };
        $key = $event->resourceType === 'authority_set' ? $resource->getAttribute('committee_key') : $resource->getKey();
        if ($resource->getTable() !== $table || (string) $key !== $event->resourceKey) {
            throw new LogicException('Security audit resource attribution does not match.');
        }
        if (! $connection->getPdo()->inTransaction()) {
            throw new LogicException('Required security audit needs the owning MySQL transaction.');
        }

        return $this->insert($connection, $event);
    }

    /** Only after the owning mutation rolled back; no nested doomed-to-rollback observation. */
    public function appendObservation(Connection $connection, SecurityAuditEventData $event): string
    {
        if ($event->phase === 'database_commit' || ! DatabaseCompatibility::isTransactionalDriver($connection->getDriverName()) || $connection->transactionLevel() !== 0) {
            throw new LogicException('Security audit observation needs an independent MySQL transaction.');
        }
        if ($connection->getPdo()->inTransaction()) {
            throw new LogicException('Security audit observation needs an independent MySQL transaction.');
        }

        return $connection->transaction(fn (): string => $this->insert($connection, $event), 1);
    }

    private function insert(Connection $connection, SecurityAuditEventData $event): string
    {
        $origin = $this->config->get('security-audit.origin_uuid');
        if (! SecurityAuditContext::isUuid($origin) || $event->context->originUuid !== $origin) {
            throw new LogicException('Security audit origin is missing or does not match.');
        }
        $event->assertCommitteeKeys(CommitteeRegistry::keys());
        $row = $event->toRow(new DateTimeImmutable('now', new DateTimeZone('UTC')));
        if (! $connection->table('security_audit_events')->insert($row)) {
            throw new RuntimeException('Required security audit insert failed.');
        }

        return $event->eventUuid;
    }
}
