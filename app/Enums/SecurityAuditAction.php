<?php

namespace App\Enums;

enum SecurityAuditAction: string
{
    case AccountCreated = 'account.created';
    case AccountDeleted = 'account.deleted';
    case MembershipChanged = 'membership.changed';
    case AdministratorScopeChanged = 'administrator.scope_changed';
    case WorkflowAuthorityChanged = 'workflow_authority.changed';
    case RosterDeactivated = 'roster.deactivated';
    case FolderDeleted = 'folder.deleted';
    case FolderArchived = 'folder.archived';
    case DocumentArchived = 'document.archived';
    case DocumentGrantCreated = 'document_grant.created';
    case DocumentGrantChanged = 'document_grant.changed';
    case DocumentGrantRevoked = 'document_grant.revoked';
    case FolderGrantChanged = 'folder_grant.changed';
    case FolderGrantRevoked = 'folder_grant.revoked';
    case GuestDeliveryRevoked = 'guest_delivery.revoked';
    case IdentityEmailChanged = 'identity.email_changed';
    case CredentialPasswordChanged = 'credential.password_changed';
    case CredentialPasswordReset = 'credential.password_reset';
    case ProfileMediaChanged = 'profile_media.changed';
    case EffectCompleted = 'effect.completed';
    case EffectFailed = 'effect.failed';
    case EffectObserved = 'effect.observed';
    case AuditAnnotation = 'audit.annotation';
    case AuditRead = 'audit.read';

    public function isMutation(): bool
    {
        return ! in_array($this, [self::EffectCompleted, self::EffectFailed, self::EffectObserved, self::AuditAnnotation, self::AuditRead], true);
    }

    /** @return list<string> */
    public function resourceTypes(): array
    {
        return match ($this) {
            self::AccountCreated, self::AccountDeleted, self::MembershipChanged,
            self::AdministratorScopeChanged, self::IdentityEmailChanged,
            self::CredentialPasswordChanged, self::CredentialPasswordReset, self::ProfileMediaChanged => ['user'],
            self::WorkflowAuthorityChanged => ['authority_set'],
            self::RosterDeactivated => ['roster_entry'],
            self::FolderDeleted, self::FolderArchived => ['folder'],
            self::DocumentArchived => ['document'],
            self::DocumentGrantCreated, self::DocumentGrantChanged, self::DocumentGrantRevoked => ['share'],
            self::FolderGrantChanged, self::FolderGrantRevoked => ['folder_grant'],
            self::GuestDeliveryRevoked => ['guest_grant'],
            self::EffectCompleted, self::EffectFailed, self::EffectObserved => ['user', 'document', 'folder'],
            self::AuditAnnotation, self::AuditRead => ['audit'],
        };
    }

    /** Closed state projection; descriptors are validated by SecurityAuditEventData. @return array<string, string> */
    public function stateFields(): array
    {
        return match ($this) {
            self::AccountCreated, self::AccountDeleted => ['role' => 'role', 'deleted' => 'bool'],
            self::MembershipChanged => ['assignments' => 'assignments', 'custom_position_changed' => 'bool'],
            self::AdministratorScopeChanged => ['admin_role' => '?admin_role', 'admin_position' => '?admin_position'],
            self::WorkflowAuthorityChanged => ['authorities' => 'authorities'],
            self::RosterDeactivated => ['active' => 'bool'],
            self::FolderDeleted, self::FolderArchived => ['scope' => 'folder_scope', 'committee_key' => '?committee', 'parent_id' => '?id', 'archived' => 'bool', 'deleted' => 'bool', 'placement_count' => 'count'],
            self::DocumentArchived => ['archived' => 'bool', 'version_count' => 'count'],
            self::DocumentGrantCreated, self::DocumentGrantChanged, self::DocumentGrantRevoked => ['document_id' => 'id', 'version_id' => '?id', 'recipient_type' => 'recipient_type', 'recipient_key' => 'recipient_key', 'active' => 'bool', 'expires_at' => '?time', 'revoked' => 'bool'],
            self::FolderGrantChanged, self::FolderGrantRevoked => ['folder_id' => 'id', 'subject_type' => 'recipient_type', 'subject_key' => 'recipient_key', 'can_view' => 'bool', 'can_manage' => 'bool', 'expires_at' => '?time', 'revoked' => 'bool'],
            self::GuestDeliveryRevoked => ['revoked' => 'bool', 'receipt_invalidated' => 'bool'],
            self::IdentityEmailChanged => ['changed' => 'true'],
            self::CredentialPasswordChanged, self::CredentialPasswordReset => ['changed' => 'true', 'credential_kind' => 'credential_kind'],
            self::ProfileMediaChanged => ['removed' => 'bool', 'replaced' => 'bool', 'cleanup_pending' => 'bool'],
            self::EffectCompleted, self::EffectFailed, self::EffectObserved => ['effect_code' => 'effect_code', 'absent' => 'bool'],
            self::AuditAnnotation => ['annotation_code' => 'annotation_code'],
            self::AuditRead => ['access_kind' => 'access_kind'],
        };
    }

    /** @return array<string, string> */
    public function contextFields(): array
    {
        $common = ['related_operation_uuid' => 'uuid', 'domain_events' => 'domain_events'];

        return $common + match ($this) {
            self::AccountCreated, self::AccountDeleted => ['assignment_count' => 'count', 'folder_count' => 'count', 'placement_count' => 'count', 'grant_count' => 'count'],
            self::WorkflowAuthorityChanged => ['committee_key' => 'committee', 'stage' => 'stage', 'chunk_index' => 'count', 'chunk_count' => 'count'],
            self::DocumentGrantCreated, self::DocumentGrantChanged, self::DocumentGrantRevoked => ['request_id' => '?id', 'share_ids' => 'ids'],
            self::FolderGrantChanged, self::FolderGrantRevoked => ['grant_ids' => 'ids'],
            self::GuestDeliveryRevoked => ['request_id' => 'id', 'grant_ids' => 'uuids'],
            self::ProfileMediaChanged, self::EffectCompleted, self::EffectFailed, self::EffectObserved => ['effect_code' => 'effect_code'],
            self::AuditRead => ['access_kind' => 'access_kind', 'event_count' => 'count'],
            self::AuditAnnotation => ['annotation_code' => 'annotation_code'],
            default => [],
        };
    }
}
