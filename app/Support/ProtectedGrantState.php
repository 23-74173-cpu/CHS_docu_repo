<?php

namespace App\Support;

use App\Models\DocumentShare;
use App\Models\FolderGrant;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class ProtectedGrantState
{
    /** @return array<string, mixed> */
    public static function document(DocumentShare $share): array
    {
        $expiry = $share->expires_at;

        return [
            // Legacy or version-deleted shares are unpinned (nullable FK, nullOnDelete): record null, never ''.
            'document_id' => (string) $share->document_id, 'version_id' => $share->document_version_id === null ? null : (string) $share->document_version_id,
            'recipient_type' => $share->isDirect() ? 'user' : 'committee',
            'recipient_key' => $share->isDirect() ? (string) $share->recipient_user_id : (string) $share->committee_key,
            'active' => $expiry === null || $expiry->isFuture(), 'expires_at' => self::time($expiry),
        ];
    }

    /** @return array<string, mixed> */
    public static function folder(FolderGrant $grant): array
    {
        return [
            'folder_id' => (string) $grant->folder_id,
            'subject_type' => $grant->user_id !== null ? 'user' : 'committee',
            'subject_key' => $grant->user_id !== null ? (string) $grant->user_id : (string) $grant->committee_key,
            'can_view' => $grant->can_view, 'can_manage' => $grant->can_manage,
            'expires_at' => self::time($grant->expires_at),
        ];
    }

    public static function time(?DateTimeInterface $time): ?string
    {
        return $time === null ? null : DateTimeImmutable::createFromInterface($time)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z');
    }
}
