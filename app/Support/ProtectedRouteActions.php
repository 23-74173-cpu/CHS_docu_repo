<?php

namespace App\Support;

use App\Enums\SecurityAuditAction;

/** Denial labels only. Never use this route map to authorize or classify a committed delta. */
final class ProtectedRouteActions
{
    public static function action(?string $name, mixed $subaction = null): ?SecurityAuditAction
    {
        return match ($name) {
            'admin.members.destroy' => SecurityAuditAction::AccountDeleted,
            'admin.members.update' => SecurityAuditAction::MembershipChanged,
            'admin.administrators.scope.update' => SecurityAuditAction::AdministratorScopeChanged,
            'admin.committee-workflow-authorities.update' => SecurityAuditAction::WorkflowAuthorityChanged,
            'council-roster.store' => SecurityAuditAction::RosterDeactivated,
            'member.folders.destroy', 'admin.folders.destroy' => SecurityAuditAction::FolderDeleted,
            'member.folders.archive', 'admin.folders.archive' => SecurityAuditAction::FolderArchived,
            'member.documents.destroy', 'admin.documents.destroy' => SecurityAuditAction::DocumentArchived,
            'admin.documents.shares.destroy', 'admin.documents.shares.user.destroy' => SecurityAuditAction::DocumentGrantRevoked,
            'admin.documents.shares.extend' => SecurityAuditAction::DocumentGrantChanged,
            'member.requests.grants' => $subaction === 'revoke' ? SecurityAuditAction::DocumentGrantRevoked : SecurityAuditAction::DocumentGrantChanged,
            'admin.folders.grants.destroy' => SecurityAuditAction::FolderGrantRevoked,
            'admin.folders.grants.store' => SecurityAuditAction::FolderGrantChanged,
            'guest-requests.revoke' => SecurityAuditAction::GuestDeliveryRevoked,
            'member.profile.update' => SecurityAuditAction::IdentityEmailChanged,
            'member.profile.password.update' => SecurityAuditAction::CredentialPasswordChanged,
            'member.profile.photo.update', 'member.profile.photo.destroy' => SecurityAuditAction::ProfileMediaChanged,
            default => null,
        };
    }
}
