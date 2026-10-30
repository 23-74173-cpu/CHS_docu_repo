<?php

namespace App\Policies;

use App\Models\Folder;
use App\Models\User;
use App\Services\FolderAccess;

/**
 * Folder authorization is separate from DocumentPolicy. A folder grant never
 * grants a document, and a document share never grants a folder.
 */
class FolderPolicy
{
    public function view(User $user, Folder $folder): bool
    {
        return FolderAccess::canView($user, $folder);
    }

    public function manage(User $user, Folder $folder): bool
    {
        return FolderAccess::canManage($user, $folder);
    }

    public function createIn(User $user, Folder $parent): bool
    {
        return FolderAccess::canCreateIn($user, $parent);
    }

    public function grant(User $user, Folder $folder): bool
    {
        return FolderAccess::canGrant($user, $folder);
    }

    /** Destination check for uploads and moves. */
    public function acceptDocument(User $user, Folder $folder): bool
    {
        if ($folder->isPersonal()) {
            return false;
        }

        return ! $folder->isArchived()
            && ! FolderAccess::hasArchivedAncestor($folder)
            && FolderAccess::canView($user, $folder)
            && FolderAccess::canManage($user, $folder);
    }
}
