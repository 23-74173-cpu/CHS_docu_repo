<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\FolderGrant;
use App\Models\User;

/**
 * Server-side folder visibility and management decisions.
 *
 * Folder permissions are deliberately independent from document permissions.
 * A folder grant never widens access to a document, and a document share
 * never widens access to a folder.
 */
final class FolderAccess
{
    public static function committeeRoot(?string $committeeKey): ?Folder
    {
        if (! CommitteeRegistry::isKnown($committeeKey)) {
            return null;
        }

        return Folder::query()
            ->whereNull('parent_id')
            ->where('scope', Folder::SCOPE_COMMITTEE)
            ->where('committee_key', $committeeKey)
            ->first();
    }

    public static function sharedRoot(): ?Folder
    {
        return Folder::query()
            ->whereNull('parent_id')
            ->where('scope', Folder::SCOPE_SHARED)
            ->first();
    }

    /** @return array<int, Folder> */
    public static function rootsFor(User $user, ?string $activeCommittee = null): array
    {
        if ($user->canBypassCommitteeScope()) {
            return Folder::query()
                ->whereNull('parent_id')
                ->whereNull('archived_at')
                ->orderByRaw("CASE WHEN scope = 'shared' THEN 1 ELSE 0 END")
                ->orderBy('name')
                ->get()
                ->all();
        }

        $roots = [];
        $committeeKeys = $activeCommittee !== null ? [$activeCommittee] : $user->committeeKeys();
        foreach ($committeeKeys as $committeeKey) {
            $root = self::committeeRoot($committeeKey);
            if ($root && ! $root->isArchived()) {
                $roots[] = $root;
            }
        }

        $shared = self::sharedRoot();
        if ($shared && self::canView($user, $shared)) {
            $roots[] = $shared;
        }

        return $roots;
    }

    public static function canView(User $user, Folder $folder): bool
    {
        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if ($folder->isArchived() || self::hasArchivedAncestor($folder)) {
            return false;
        }

        if ($folder->isCommittee()) {
            return CommitteeRegistry::isKnown($folder->committee_key)
                && $user->belongsToCommittee($folder->committee_key);
        }

        if (! $folder->isShared()) {
            return false;
        }

        $grant = self::sharedGrant($user);

        return $grant !== null && $grant->can_view;
    }

    public static function canManage(User $user, Folder $folder): bool
    {
        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if ($folder->isCommittee()) {
            return CommitteeRegistry::isKnown($folder->committee_key)
                && $user->belongsToCommittee($folder->committee_key);
        }

        if (! $folder->isShared()) {
            return false;
        }

        $grant = self::sharedGrant($user);

        return $grant !== null && $grant->can_manage;
    }

    public static function canCreateIn(User $user, Folder $parent): bool
    {
        return ! $parent->isArchived()
            && ! self::hasArchivedAncestor($parent)
            && self::canManage($user, $parent);
    }

    public static function canGrant(User $user, Folder $folder): bool
    {
        return $user->canManageSensitiveAdministration()
            && $folder->isShared()
            && $folder->isRoot();
    }

    public static function sharedGrant(User $user): ?FolderGrant
    {
        $root = self::sharedRoot();
        if (! $root) {
            return null;
        }

        $keys = $user->committeeKeys();

        return $root->grants()
            ->active()
            ->where(function ($query) use ($user, $keys): void {
                $query->where('user_id', $user->id);
                if ($keys !== []) {
                    $query->orWhereIn('committee_key', $keys);
                }
            })
            ->orderByDesc('can_manage')
            ->orderByDesc('can_view')
            ->first();
    }

    public static function hasArchivedAncestor(Folder $folder): bool
    {
        $current = $folder->parent;
        $guard = 0;

        while ($current && $guard++ < 10) {
            if ($current->isArchived()) {
                return true;
            }
            $current = $current->parent;
        }

        return false;
    }

    /** @return array<int, Folder> root → folder */
    public static function path(Folder $folder): array
    {
        $path = [];
        $current = $folder;
        $guard = 0;

        while ($current && $guard++ < 10) {
            array_unshift($path, $current);
            $current = $current->parent;
        }

        return $path;
    }

    public static function isDescendantOf(Folder $candidate, Folder $ancestor): bool
    {
        $current = $candidate->parent;
        $guard = 0;

        while ($current && $guard++ < 10) {
            if ((int) $current->id === (int) $ancestor->id) {
                return true;
            }
            $current = $current->parent;
        }

        return false;
    }

    public static function forgetCaches(): void
    {
        // Kept as a no-op for callers that previously cleared request-local
        // caches; authorization is always read from the database now.
    }
}
