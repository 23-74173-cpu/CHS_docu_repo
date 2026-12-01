<?php

namespace App\Support;

use App\Enums\SecurityAuditAction;
use App\Enums\SecurityAuditOutcome;
use App\Services\SecurityAuditContext;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use JsonException;

/** Trusted internal facts only. This DTO does not verify credentials or authorize a command. */
final readonly class SecurityAuditEventData
{
    public const JSON_BYTE_LIMIT = 16384;

    public int $eventOrdinal;

    public ?string $resourceKey;

    public int $schemaVersion;

    private DateTimeImmutable $occurredAt;

    /** @var array<string, ?string> */
    private array $json;

    /** @var list<string> */
    private array $committees;

    /**
     * @param  array<string, mixed>|null  $beforeState
     * @param  array<string, mixed>|null  $afterState
     * @param  array<string, mixed>|null  $details
     * @param  list<string>  $committeeKeys  Server-supplied CommitteeRegistry::keys(); rechecked by writer.
     */
    public function __construct(
        public SecurityAuditContext $context,
        public string $eventUuid,
        mixed $eventOrdinal,
        public SecurityAuditAction $action,
        public SecurityAuditOutcome $outcome,
        public string $resourceType,
        mixed $resourceKey,
        public string $phase,
        public string $verification,
        public string $verificationMethod,
        public ?string $reasonCode = null,
        public ?string $causationEventUuid = null,
        ?array $beforeState = null,
        ?array $afterState = null,
        ?array $details = null,
        array $committeeKeys = [],
        mixed $schemaVersion = 1,
    ) {
        $this->occurredAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        if (! SecurityAuditContext::isUuid($eventUuid, true) || ! is_int($eventOrdinal) || $eventOrdinal < 1 || $eventOrdinal > 65535 || $schemaVersion !== 1
            || ($resourceKey !== null && ! is_string($resourceKey))
            || ! in_array($resourceType, $action->resourceTypes(), true)
            || ($causationEventUuid !== null && (! SecurityAuditContext::isUuid($causationEventUuid) || $causationEventUuid === $eventUuid))) {
            self::invalid();
        }
        $this->eventOrdinal = $eventOrdinal;
        $this->resourceKey = $resourceKey;
        $this->schemaVersion = $schemaVersion;
        foreach ($committeeKeys as $key) {
            if (! is_string($key) || preg_match('/\A[a-z][a-z0-9-]{0,59}\z/D', $key) !== 1) {
                self::invalid();
            }
        }
        if ($resourceKey !== null) {
            $valid = match ($resourceType) {
                'authority_set' => in_array($resourceKey, $committeeKeys, true),
                'audit' => SecurityAuditContext::isUuid($resourceKey),
                'guest_grant' => SecurityAuditContext::isUuid($resourceKey),
                default => SecurityAuditContext::isId($resourceKey),
            };
            if (! $valid) {
                self::invalid();
            }
        }

        $this->validateResult($beforeState, $afterState, $details);
        $before = $this->object($beforeState, $action->stateFields(), $committeeKeys);
        $after = $this->object($afterState, $action->stateFields(), $committeeKeys);
        $extra = $this->object($details, $action->contextFields(), $committeeKeys);
        $this->validateState($before, $after);

        $this->committees = array_values(array_unique([
            ...$this->committeeReferences($before), ...$this->committeeReferences($after),
            ...$this->committeeReferences($extra),
            ...($resourceType === 'authority_set' && $resourceKey !== null ? [$resourceKey] : []),
        ]));
        try {
            $json = [];
            foreach (['actor_scope' => $context->actorScope, 'before_state' => $before, 'after_state' => $after, 'context' => $extra] as $column => $value) {
                $json[$column] = $value === null ? null : json_encode((object) $value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE, 6);
            }
        } catch (JsonException) {
            self::invalid();
        }
        if (array_sum(array_map(fn (?string $value): int => strlen($value ?? ''), $json)) > self::JSON_BYTE_LIMIT) {
            self::invalid();
        }
        $this->json = $json;
    }

    /** @param list<string> $knownKeys */
    public function assertCommitteeKeys(array $knownKeys): void
    {
        if (array_diff($this->committees, $knownKeys) !== []) {
            self::invalid();
        }
    }

    /** @return array<string, int|string|null> */
    public function toRow(DateTimeImmutable $recordedAt): array
    {
        return [
            'event_uuid' => $this->eventUuid, 'origin_uuid' => $this->context->originUuid,
            'operation_uuid' => $this->context->operationUuid, 'event_ordinal' => $this->eventOrdinal,
            'request_uuid' => $this->context->requestUuid, 'causation_event_uuid' => $this->causationEventUuid,
            'actor_kind' => $this->context->actorKind, 'actor_key' => $this->context->actorKey,
            'action' => $this->action->value, 'resource_type' => $this->resourceType,
            'resource_key' => $this->resourceKey, 'outcome' => $this->outcome->value,
            'phase' => $this->phase, 'reason_code' => $this->reasonCode,
            'verification' => $this->verification, 'verification_method' => $this->verificationMethod,
            'occurred_at' => $this->occurredAt->format('Y-m-d H:i:s.u'),
            'recorded_at' => $recordedAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u'),
            'schema_version' => $this->schemaVersion,
            ...$this->json,
        ];
    }

    /** @param array<string, mixed>|null $before @param array<string, mixed>|null $after @param array<string, mixed>|null $details */
    private function validateResult(?array $before, ?array $after, ?array $details): void
    {
        if (! in_array($this->verification, ['passed', 'failed', 'unavailable', 'not_attempted', 'not_required'], true)
            || ! in_array($this->verificationMethod, ['local_password', 'email_reset_token', 'none'], true)
            || ($this->verificationMethod === 'email_reset_token' && $this->action !== SecurityAuditAction::CredentialPasswordReset)
            || (in_array($this->verification, ['passed', 'failed', 'unavailable'], true)
                && $this->verificationMethod !== 'local_password'
                && ! ($this->action === SecurityAuditAction::CredentialPasswordReset && $this->verificationMethod === 'email_reset_token' && $this->verification === 'passed'))
            || (in_array($this->verification, ['not_attempted', 'not_required'], true) && $this->verificationMethod !== 'none')) {
            self::invalid();
        }

        if ($this->outcome === SecurityAuditOutcome::Denied) {
            $expected = match ($this->reasonCode) {
                'proof_invalid', 'proof_missing' => ['failed', 'local_password'],
                'local_proof_unavailable' => ['unavailable', 'local_password'],
                'policy_denied', 'throttled', 'validation_failed', 'unauthenticated', 'session_invalid' => ['not_attempted', 'none'],
                default => null,
            };
            if ($this->phase !== 'admission' || $expected !== [$this->verification, $this->verificationMethod]
                || $this->context->actorKind === 'system' || $before !== null || $after !== null
                || ($details !== null && array_diff(array_keys($details), ['related_operation_uuid']) !== [])
                || (in_array($this->reasonCode, ['policy_denied', 'unauthenticated', 'session_invalid'], true) && $this->resourceKey !== null)) {
                self::invalid();
            }
            if (($this->reasonCode === 'unauthenticated') !== ($this->context->actorKind === 'anonymous')) {
                self::invalid();
            }

            return;
        }

        if ($this->action->isMutation()) {
            if ($this->outcome === SecurityAuditOutcome::Success) {
                $verified = $this->verification === 'passed'
                    && ($this->verificationMethod === 'local_password'
                        || ($this->action === SecurityAuditAction::CredentialPasswordReset && $this->verificationMethod === 'email_reset_token'));
                if ($this->phase !== 'database_commit' || $this->reasonCode !== null || $this->resourceKey === null
                    || $this->context->actorKind !== 'user' || ! $verified) {
                    self::invalid();
                }
            } elseif ($this->phase !== 'observation' || ! in_array($this->reasonCode, ['conflict', 'mutation_failed', 'result_unknown', 'no_change', 'audit_unavailable', 'payload_invalid', 'validation_failed'], true)
                || $before !== null || $after !== null
                || ($details !== null && array_diff(array_keys($details), ['related_operation_uuid']) !== [])) {
                self::invalid();
            }

            return;
        }

        $phase = match ($this->action) {
            SecurityAuditAction::AuditRead => 'audit_access',
            SecurityAuditAction::AuditAnnotation => 'observation',
            default => 'external_effect',
        };
        $outcome = $this->action === SecurityAuditAction::EffectFailed ? SecurityAuditOutcome::Failure : SecurityAuditOutcome::Success;
        $reason = match ($this->action) {
            SecurityAuditAction::EffectFailed => 'effect_failed',
            SecurityAuditAction::EffectObserved, SecurityAuditAction::AuditAnnotation => 'reconciled',
            default => null,
        };
        if ($this->phase !== $phase || $this->outcome !== $outcome || $this->reasonCode !== $reason
            || $this->verification !== 'not_required' || $this->verificationMethod !== 'none'
            || $this->context->actorKind === 'anonymous' || $before !== null
            || ($this->action !== SecurityAuditAction::AuditRead && $this->causationEventUuid === null && ! isset($details['related_operation_uuid']))) {
            self::invalid();
        }
        if (in_array($this->action, [SecurityAuditAction::AuditRead, SecurityAuditAction::AuditAnnotation], true) && $this->context->actorKind !== 'user') {
            self::invalid();
        }
    }

    /** @param array<string, mixed>|null $before @param array<string, mixed>|null $after */
    private function validateState(?array $before, ?array $after): void
    {
        if ($this->outcome === SecurityAuditOutcome::Denied || ($this->action->isMutation() && $this->outcome === SecurityAuditOutcome::Failure)) {
            return;
        }
        $requiredAfter = match ($this->action) {
            SecurityAuditAction::AccountCreated => ['role'],
            SecurityAuditAction::AccountDeleted, SecurityAuditAction::FolderDeleted => ['deleted'],
            SecurityAuditAction::MembershipChanged => ['assignments'],
            SecurityAuditAction::AdministratorScopeChanged => ['admin_role', 'admin_position'],
            SecurityAuditAction::WorkflowAuthorityChanged => ['authorities'],
            SecurityAuditAction::RosterDeactivated => ['active'],
            SecurityAuditAction::FolderArchived, SecurityAuditAction::DocumentArchived => ['archived'],
            SecurityAuditAction::DocumentGrantCreated, SecurityAuditAction::DocumentGrantChanged => ['document_id', 'version_id', 'recipient_type', 'recipient_key', 'active', 'expires_at'],
            SecurityAuditAction::DocumentGrantRevoked, SecurityAuditAction::FolderGrantRevoked => ['revoked'],
            SecurityAuditAction::FolderGrantChanged => ['folder_id', 'subject_type', 'subject_key', 'can_view', 'can_manage', 'expires_at'],
            SecurityAuditAction::GuestDeliveryRevoked => ['revoked', 'receipt_invalidated'],
            SecurityAuditAction::IdentityEmailChanged => ['changed'],
            SecurityAuditAction::CredentialPasswordChanged, SecurityAuditAction::CredentialPasswordReset => ['changed', 'credential_kind'],
            SecurityAuditAction::ProfileMediaChanged => ['removed', 'replaced', 'cleanup_pending'],
            SecurityAuditAction::EffectCompleted, SecurityAuditAction::EffectFailed, SecurityAuditAction::EffectObserved => ['effect_code'],
            SecurityAuditAction::AuditRead => ['access_kind'],
            SecurityAuditAction::AuditAnnotation => ['annotation_code'],
        };
        if ($after === null || array_diff($requiredAfter, array_keys($after)) !== []) {
            self::invalid();
        }
        $requiredBefore = match ($this->action) {
            SecurityAuditAction::AccountDeleted => ['role'],
            SecurityAuditAction::MembershipChanged => ['assignments'],
            SecurityAuditAction::AdministratorScopeChanged => ['admin_role', 'admin_position'],
            SecurityAuditAction::WorkflowAuthorityChanged => ['authorities'],
            SecurityAuditAction::RosterDeactivated => ['active'],
            SecurityAuditAction::FolderDeleted => ['scope'],
            SecurityAuditAction::FolderArchived, SecurityAuditAction::DocumentArchived => ['archived'],
            SecurityAuditAction::DocumentGrantChanged, SecurityAuditAction::DocumentGrantRevoked => ['document_id', 'version_id', 'recipient_type', 'recipient_key', 'active', 'expires_at'],
            SecurityAuditAction::FolderGrantRevoked => ['folder_id', 'subject_type', 'subject_key', 'can_view', 'can_manage', 'expires_at'],
            default => [],
        };
        if ($requiredBefore !== [] && ($before === null || array_diff($requiredBefore, array_keys($before)) !== [] || $before === $after)) {
            self::invalid();
        }
        foreach (['deleted', 'archived', 'revoked'] as $flag) {
            if (in_array($flag, $requiredAfter, true) && $after[$flag] !== true) {
                self::invalid();
            }
        }
        if ($this->action === SecurityAuditAction::RosterDeactivated && ($before['active'] !== true || $after['active'] !== false)) {
            self::invalid();
        }
        if (in_array($this->action, [SecurityAuditAction::FolderArchived, SecurityAuditAction::DocumentArchived], true) && $before['archived'] !== false) {
            self::invalid();
        }
        if ($this->action === SecurityAuditAction::ProfileMediaChanged && ! ($after['removed'] || $after['replaced'])) {
            self::invalid();
        }
    }

    /** @param array<string, mixed>|null $value @param array<string, string> $schema @param list<string> $keys @return array<string, mixed>|null */
    private function object(?array $value, array $schema, array $keys): ?array
    {
        if ($value === null) {
            return null;
        }
        if (count($value) > count($schema) || ($value !== [] && array_is_list($value)) || array_diff(array_keys($value), array_keys($schema)) !== []) {
            self::invalid();
        }
        $normalized = [];
        foreach ($value as $field => $item) {
            $normalized[$field] = $this->field($item, $schema[$field], $keys);
        }
        foreach (['recipient', 'subject'] as $prefix) {
            if (isset($normalized[$prefix.'_type'], $normalized[$prefix.'_key'])) {
                $subjectKey = $normalized[$prefix.'_key'];
                if (($normalized[$prefix.'_type'] === 'user' && ! SecurityAuditContext::isId($subjectKey))
                    || ($normalized[$prefix.'_type'] === 'committee' && ! in_array($subjectKey, $keys, true))) {
                    self::invalid();
                }
            }
        }
        ksort($normalized);

        return $normalized;
    }

    /** @param list<string> $keys */
    private function field(mixed $value, string $type, array $keys): mixed
    {
        if (str_starts_with($type, '?')) {
            return $value === null ? null : $this->field($value, substr($type, 1), $keys);
        }
        $listSchemas = [
            'assignments' => ['committee_key' => 'committee', 'position' => 'position', 'active' => 'bool', 'expires_at' => '?time'],
            'authorities' => ['committee_key' => 'committee', 'stage' => 'stage', 'user_id' => 'id', 'active' => 'bool'],
            'domain_events' => ['store' => 'store', 'id' => 'id'],
        ];
        if (isset($listSchemas[$type]) || in_array($type, ['ids', 'uuids'], true)) {
            if (! is_array($value) || ! array_is_list($value) || count($value) > ($type === 'assignments' ? 20 : 32)) {
                self::invalid();
            }
            $result = [];
            foreach ($value as $item) {
                if (in_array($type, ['ids', 'uuids'], true)) {
                    $result[] = $this->field($item, $type === 'ids' ? 'id' : 'uuid', $keys);
                } else {
                    if (! is_array($item) || count($item) !== count($listSchemas[$type])) {
                        self::invalid();
                    }
                    $result[] = $this->object($item, $listSchemas[$type], $keys);
                }
            }

            return $result;
        }
        $enums = [
            'role' => ['admin', 'member'], 'admin_role' => ['adviser', 'executive'],
            'admin_position' => ['president', 'vp_internal', 'vp_external'],
            'position' => ['member', 'officer', 'auditor', 'project_head', 'facilitating_officer', 'secretary_general', 'secretariat', 'custom'],
            'folder_scope' => ['committee', 'shared', 'personal'], 'stage' => ['review', 'approval'],
            'recipient_type' => ['user', 'committee'], 'credential_kind' => ['local'],
            'effect_code' => ['profile_media_cleanup', 'account_media_cleanup', 'session_revocation'],
            'annotation_code' => ['attribution_correction', 'result_reconciled', 'effect_reconciled'],
            'access_kind' => ['list', 'detail', 'export', 'api'],
            'store' => ['document_activity', 'folder_activity', 'guest_request_activity', 'committee_workflow_authority_event'],
        ];
        $valid = match ($type) {
            'bool' => is_bool($value), 'true' => $value === true,
            'id' => SecurityAuditContext::isId($value), 'uuid' => SecurityAuditContext::isUuid($value),
            'committee' => is_string($value) && in_array($value, $keys, true),
            'recipient_key' => SecurityAuditContext::isId($value) || (is_string($value) && in_array($value, $keys, true)),
            'count' => is_int($value) && $value >= 0 && $value <= 2147483647,
            'time' => $this->validTime($value),
            default => isset($enums[$type]) && in_array($value, $enums[$type], true),
        };
        if (! $valid) {
            self::invalid();
        }

        return $value;
    }

    private function validTime(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}\.[0-9]{6}Z\z/D', $value) !== 1) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s.u\Z', $value, new DateTimeZone('UTC'));

        return $date !== false && $date->format('Y-m-d\TH:i:s.u\Z') === $value && $date->format('Y') >= '1000';
    }

    /** @param array<string, mixed>|null $value @return list<string> */
    private function committeeReferences(?array $value): array
    {
        $keys = [];
        foreach ($value ?? [] as $field => $item) {
            if (($field === 'committee_key' || in_array($field, ['recipient_key', 'subject_key'], true)) && is_string($item) && ! SecurityAuditContext::isId($item)) {
                $keys[] = $item;
            } elseif (is_array($item)) {
                $keys = [...$keys, ...$this->committeeReferences($item)];
            }
        }

        return $keys;
    }

    private static function invalid(): never
    {
        throw new InvalidArgumentException('Invalid security audit event.');
    }
}
