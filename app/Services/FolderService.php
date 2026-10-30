<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\Folder;
use App\Models\FolderActivity;
use App\Models\FolderGrant;
use App\Models\FolderPlacement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Safe folder CRUD, hierarchy movement, document placement and shared-area
 * grants. All structural writes run in transactions with row locks.
 */
final class FolderService
{
    public static function personalRootFor(User $user): Folder
    {
        return DB::transaction(function () use ($user): Folder {
            $userId = (int) $user->id;
            $lockKey = 'personal-folder-root-'.$userId;
            $lock = DB::selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$lockKey]);
            if ((int) ($lock?->acquired ?? 0) !== 1) {
                throw new \RuntimeException('Unable to acquire personal-folder provisioning lock.');
            }

            try {
                $root = Folder::query()
                    ->whereNull('parent_id')
                    ->where('scope', Folder::SCOPE_PERSONAL)
                    ->where('owner_id', $userId)
                    ->lockForUpdate()
                    ->first();

                if ($root && ! $root->isArchived() && ! FolderAccess::hasArchivedAncestor($root)) {
                    return $root;
                }

                if ($root) {
                    return $root;
                }

                return Folder::create([
                    'scope' => Folder::SCOPE_PERSONAL,
                    'owner_id' => $userId,
                    'root_owner_key' => $userId,
                    'committee_key' => null,
                    'parent_id' => null,
                    'name' => 'My folders',
                    'name_normalized' => FolderProvisioner::normalizeName('My folders'),
                    'depth' => 0,
                    'created_by' => $user->id,
                ]);
            } finally {
                DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [$lockKey]);
            }
        }, attempts: 3);
    }

    public static function create(User $actor, Folder $parent, string $name): Folder
    {
        $name = self::validName($name);

        return DB::transaction(function () use ($actor, $parent, $name): Folder {
            $parent = Folder::query()->lockForUpdate()->findOrFail($parent->id);
            Gate::forUser($actor)->authorize('createIn', $parent);

            if ($parent->isPersonal() && (int) $parent->owner_id !== (int) $actor->id) {
                throw ValidationException::withMessages(['parent_id' => 'Choose a folder in your personal tree.']);
            }

            if ($parent->isArchived() || FolderAccess::hasArchivedAncestor($parent)) {
                throw ValidationException::withMessages(['parent_id' => 'Choose an active folder.']);
            }

            $depth = $parent->depth + 1;
            if ($depth > Folder::MAX_DEPTH) {
                throw ValidationException::withMessages(['parent_id' => 'Folders can be nested at most five levels deep.']);
            }

            self::assertUniqueSibling($parent, $name);

            $folder = Folder::create([
                'scope' => $parent->scope,
                'committee_key' => $parent->committee_key,
                'owner_id' => $parent->owner_id,
                'root_owner_key' => (int) ($parent->root_owner_key ?? 0),
                'parent_id' => $parent->id,
                'name' => $name,
                'name_normalized' => FolderProvisioner::normalizeName($name),
                'depth' => $depth,
                'created_by' => $actor->id,
            ]);

            FolderActivity::create([
                'folder_id' => $folder->id,
                'user_id' => $actor->id,
                'action' => FolderActivity::CREATED,
                'meta' => ['parent_id' => $parent->id, 'name' => $name],
            ]);

            return $folder;
        }, attempts: 3);
    }

    public static function rename(User $actor, Folder $folder, string $name, ?string $expectedUpdatedAt = null): Folder
    {
        $name = self::validName($name);

        return DB::transaction(function () use ($actor, $folder, $name, $expectedUpdatedAt): Folder {
            $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            Gate::forUser($actor)->authorize('manage', $folder);
            if (! $folder->isPersonal()) {
                self::assertNotRoot($folder, 'Root folders cannot be renamed.');
            }
            if ($folder->isArchived() || FolderAccess::hasArchivedAncestor($folder)) {
                throw ValidationException::withMessages(['folder' => 'Restore this folder before renaming it.']);
            }
            self::assertFresh($folder, $expectedUpdatedAt);

            self::assertUniqueSibling($folder->parent, $name, $folder->id);

            $old = $folder->name;
            $folder->update([
                'name' => $name,
                'name_normalized' => FolderProvisioner::normalizeName($name),
            ]);

            FolderActivity::create([
                'folder_id' => $folder->id,
                'user_id' => $actor->id,
                'action' => FolderActivity::RENAMED,
                'meta' => ['from' => $old, 'to' => $name],
            ]);

            return $folder;
        }, attempts: 3);
    }

    public static function moveFolder(User $actor, Folder $folder, Folder $parent, ?string $expectedUpdatedAt = null): Folder
    {
        return DB::transaction(function () use ($actor, $folder, $parent, $expectedUpdatedAt): Folder {
            $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            $parent = Folder::query()->lockForUpdate()->findOrFail($parent->id);

            Gate::forUser($actor)->authorize('manage', $folder);
            Gate::forUser($actor)->authorize('createIn', $parent);
            self::assertNotRoot($folder, 'Root folders cannot be moved.');
            if ($folder->isArchived() || FolderAccess::hasArchivedAncestor($folder)) {
                throw ValidationException::withMessages(['folder' => 'Restore this folder before moving it.']);
            }
            self::assertFresh($folder, $expectedUpdatedAt);

            if ((int) $folder->id === (int) $parent->id || FolderAccess::isDescendantOf($parent, $folder)) {
                throw ValidationException::withMessages(['parent_id' => 'A folder cannot be moved into itself or its own descendant.']);
            }

            if ($folder->scope !== $parent->scope || $folder->committee_key !== $parent->committee_key || $folder->owner_id !== $parent->owner_id) {
                throw ValidationException::withMessages(['parent_id' => 'Folders can only move within the same committee, shared area, or personal tree.']);
            }

            if ($parent->isArchived() || FolderAccess::hasArchivedAncestor($parent)) {
                throw ValidationException::withMessages(['parent_id' => 'Choose an active destination folder.']);
            }

            $descendants = self::descendants($folder, true);
            $maxRelativeDepth = $descendants->max('depth') !== null
                ? (int) $descendants->max('depth') - $folder->depth
                : 0;

            if ($parent->depth + 1 + $maxRelativeDepth > Folder::MAX_DEPTH) {
                throw ValidationException::withMessages(['parent_id' => 'That move would exceed the five-level folder limit.']);
            }

            self::assertUniqueSibling($parent, $folder->name, $folder->id);

            $oldParentId = $folder->parent_id;
            $delta = $parent->depth + 1 - $folder->depth;
            $folder->update(['parent_id' => $parent->id, 'depth' => $parent->depth + 1]);

            foreach ($descendants as $descendant) {
                $descendant->update(['depth' => $descendant->depth + $delta]);
            }

            FolderActivity::create([
                'folder_id' => $folder->id,
                'user_id' => $actor->id,
                'action' => FolderActivity::MOVED,
                'meta' => ['from_parent_id' => $oldParentId, 'to_parent_id' => $parent->id],
            ]);

            return $folder;
        }, attempts: 3);
    }

    public static function archive(User $actor, Folder $folder): Folder
    {
        return DB::transaction(function () use ($actor, $folder): Folder {
            $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            Gate::forUser($actor)->authorize('manage', $folder);
            if (! $folder->isPersonal()) {
                self::assertNotRoot($folder, 'Root folders cannot be archived.');
            }

            if (! $folder->isArchived()) {
                $folder->update(['archived_at' => now(), 'archived_by' => $actor->id]);
                FolderActivity::create([
                    'folder_id' => $folder->id,
                    'user_id' => $actor->id,
                    'action' => FolderActivity::ARCHIVED,
                    'meta' => ['name' => $folder->name],
                ]);
            }

            return $folder;
        }, attempts: 3);
    }

    public static function restore(User $actor, Folder $folder): Folder
    {
        return DB::transaction(function () use ($actor, $folder): Folder {
            $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            Gate::forUser($actor)->authorize('manage', $folder);

            if ($folder->parent && ($folder->parent->isArchived() || FolderAccess::hasArchivedAncestor($folder->parent))) {
                throw ValidationException::withMessages(['parent_id' => 'Restore the parent folder before restoring this folder.']);
            }

            if ($folder->isArchived()) {
                // The active-only sibling key enforces this in MySQL; surface a
                // validation message instead of a raw integrity failure when an
                // active sibling already holds the same name.
                $conflict = Folder::query()
                    ->where('scope', $folder->scope)
                    ->where('owner_id', $folder->owner_id)
                    ->whereNull('archived_at')
                    ->where('name_normalized', $folder->name_normalized)
                    ->where('id', '!=', $folder->id)
                    ->when(
                        $folder->parent_id !== null,
                        fn ($query) => $query->where('parent_id', $folder->parent_id),
                        fn ($query) => $query->whereNull('parent_id'),
                    )
                    ->exists();

                if ($conflict) {
                    throw ValidationException::withMessages(['folder' => 'Another active folder with the same name must be renamed first.']);
                }

                $folder->update(['archived_at' => null, 'archived_by' => null]);
                FolderActivity::create([
                    'folder_id' => $folder->id,
                    'user_id' => $actor->id,
                    'action' => FolderActivity::RESTORED,
                    'meta' => ['name' => $folder->name],
                ]);
            }

            return $folder;
        }, attempts: 3);
    }

    public static function deleteEmpty(User $actor, Folder $folder): void
    {
        DB::transaction(function () use ($actor, $folder): void {
            $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            Gate::forUser($actor)->authorize('manage', $folder);
            if (! $folder->isPersonal() || ! $folder->isRoot()) {
                self::assertNotRoot($folder, 'Root folders cannot be deleted.');
            }

            $children = Folder::query()->where('parent_id', $folder->id)->lockForUpdate()->count();
            $documents = $folder->isPersonal() ? 0 : Document::withTrashed()->where('folder_id', $folder->id)->lockForUpdate()->count();
            $placements = $folder->isPersonal()
                ? FolderPlacement::query()->where('folder_id', $folder->id)->lockForUpdate()->get()
                : collect();
            if ($children > 0 || $documents > 0) {
                throw ValidationException::withMessages([
                    'folder' => 'Only an empty folder can be deleted. Move or remove its contents, or archive the folder instead.',
                ]);
            }

            if ($folder->isPersonal() && $placements->isNotEmpty()) {
                FolderPlacement::query()->whereKey($placements->modelKeys())->delete();
            }

            FolderActivity::create([
                'folder_id' => $folder->id,
                'user_id' => $actor->id,
                'action' => FolderActivity::DELETED,
                'meta' => ['name' => $folder->name, 'parent_id' => $folder->parent_id],
            ]);

            $folder->delete();
        }, attempts: 3);
    }

    /**
     * Move only the organizational pointer. Ownership, status, shares,
     * binary path/hash, request links and approval history are untouched.
     */
    public static function moveDocument(User $actor, Document $document, Folder $destination, ?int $expectedFromFolderId = null): Document
    {
        return DB::transaction(function () use ($actor, $document, $destination, $expectedFromFolderId): Document {
            $document = Document::visibleTo($actor)->lockForUpdate()->findOrFail($document->id);
            $destination = Folder::query()->lockForUpdate()->findOrFail($destination->id);

            Gate::forUser($actor)->authorize('update', $document);
            Gate::forUser($actor)->authorize('acceptDocument', $destination);

            if ($expectedFromFolderId !== null && (int) $document->folder_id !== $expectedFromFolderId) {
                throw new ConflictHttpException('This document was moved in another tab. Reload before trying again.');
            }

            if ($destination->isArchived() || FolderAccess::hasArchivedAncestor($destination)) {
                throw ValidationException::withMessages(['folder_id' => 'Choose an active destination folder.']);
            }

            $source = $document->folder;
            if ($source && $source->scope !== $destination->scope) {
                throw ValidationException::withMessages(['folder_id' => 'Documents can only move within the same committee or shared area.']);
            }

            if ($destination->isCommittee() && $destination->committee_key !== $document->committee_key) {
                throw ValidationException::withMessages(['folder_id' => 'The destination folder belongs to another committee.']);
            }

            if ($destination->isShared() && ! $source) {
                throw ValidationException::withMessages(['folder_id' => 'Move this document into a committee folder first.']);
            }

            if ((int) $document->folder_id === (int) $destination->id) {
                return $document;
            }

            $fromId = $document->folder_id;
            $fromName = $source?->name;

            // Deliberately update only the organizational pointer. Eloquent
            // timestamps and all workflow/share columns stay untouched.
            DB::table('documents')->where('id', $document->id)->update(['folder_id' => $destination->id]);

            DocumentActivity::create([
                'document_id' => $document->id,
                'user_id' => $actor->id,
                'action' => DocumentActivity::MOVED,
                'meta' => [
                    'from_folder_id' => $fromId,
                    'from_folder_name' => $fromName,
                    'to_folder_id' => $destination->id,
                    'to_folder_name' => $destination->name,
                    'committee_key' => $document->committee_key,
                ],
            ]);

            FolderActivity::create([
                'folder_id' => $destination->id,
                'user_id' => $actor->id,
                'action' => FolderActivity::MOVED,
                'meta' => [
                    'document_id' => $document->id,
                    'from_folder_id' => $fromId,
                    'from_folder_name' => $fromName,
                ],
            ]);

            return $document->refresh();
        }, attempts: 3);
    }

    public static function placeDocument(User $actor, Document $document, Folder $folder): FolderPlacement
    {
        return self::moveDocumentPlacement($actor, $document, $folder);
    }

    public static function placeDocumentUnfiled(User $actor, Document $document): FolderPlacement
    {
        $root = self::personalRootFor($actor);

        return self::placeDocument($actor, $document, $root);
    }

    public static function moveDocumentPlacement(User $actor, Document $document, Folder $folder): FolderPlacement
    {
        return DB::transaction(function () use ($actor, $document, $folder): FolderPlacement {
            $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            self::authorizePersonalFolder($actor, $folder, allowArchived: false);

            $document = Document::visibleTo($actor)->lockForUpdate()->findOrFail($document->id);
            $existing = FolderPlacement::query()
                ->where('user_id', $actor->id)
                ->where('document_id', $document->id)
                ->lockForUpdate()
                ->first();

            if ($existing && (int) $existing->folder_id === (int) $folder->id) {
                return $existing;
            }

            $oldFolderId = $existing?->folder_id;
            if ($existing) {
                $existing->update(['folder_id' => $folder->id]);
                $placement = $existing->refresh();
            } else {
                $placement = FolderPlacement::create([
                    'user_id' => $actor->id,
                    'folder_id' => $folder->id,
                    'document_id' => $document->id,
                ]);
            }

            FolderActivity::create([
                'folder_id' => $folder->id,
                'user_id' => $actor->id,
                'action' => $oldFolderId === null ? FolderActivity::CREATED : FolderActivity::MOVED,
                'meta' => [
                    'kind' => 'document_placement',
                    'document_id' => $document->id,
                    'from_folder_id' => $oldFolderId,
                    'to_folder_id' => $folder->id,
                ],
            ]);

            return $placement;
        }, attempts: 3);
    }

    public static function removePlacement(User $actor, Document $document): void
    {
        DB::transaction(function () use ($actor, $document): void {
            $document = Document::visibleTo($actor)->lockForUpdate()->findOrFail($document->id);
            $placement = FolderPlacement::query()
                ->where('user_id', $actor->id)
                ->where('document_id', $document->id)
                ->lockForUpdate()
                ->first();

            if (! $placement) {
                return;
            }

            $folder = Folder::query()->lockForUpdate()->findOrFail($placement->folder_id);
            self::authorizePersonalFolder($actor, $folder, allowArchived: true);
            $placement->delete();

            FolderActivity::create([
                'folder_id' => $folder->id,
                'user_id' => $actor->id,
                'action' => FolderActivity::DELETED,
                'meta' => ['kind' => 'document_placement', 'document_id' => $document->id],
            ]);
        }, attempts: 3);
    }

    /** @return Builder<Document> */
    public static function personalDocuments(User $user, Folder $folder, bool $includeDescendants = false): Builder
    {
        self::authorizePersonalFolder($user, $folder, allowArchived: false);

        $folderIds = [$folder->id];
        if ($includeDescendants) {
            $folderIds = array_merge($folderIds, self::descendants($folder)->pluck('id')->all());
        }

        return Document::visibleTo($user)
            ->join('folder_placements', function ($join) use ($user, $folderIds): void {
                $join->on('documents.id', '=', 'folder_placements.document_id')
                    ->where('folder_placements.user_id', '=', $user->id)
                    ->whereIn('folder_placements.folder_id', $folderIds);
            })
            ->whereIn('folder_placements.folder_id', $folderIds)
            ->select('documents.*');
    }

    /** @return Builder<Document> */
    public static function unfiledPersonalDocuments(User $user): Builder
    {
        return Document::visibleTo($user)
            ->whereNotExists(function ($query) use ($user): void {
                $query->selectRaw('1')
                    ->from('folder_placements')
                    ->whereColumn('folder_placements.document_id', 'documents.id')
                    ->where('folder_placements.user_id', $user->id);
            });
    }

    private static function authorizePersonalFolder(User $user, Folder $folder, bool $allowArchived): void
    {
        if (! $folder->isPersonal() || (int) $folder->owner_id !== (int) $user->id) {
            abort(404);
        }

        Gate::forUser($user)->authorize('manage', $folder);

        if (! $allowArchived && ($folder->isArchived() || FolderAccess::hasArchivedAncestor($folder))) {
            throw ValidationException::withMessages(['folder_id' => 'Choose an active personal folder.']);
        }
    }

    public static function grant(
        User $actor,
        Folder $folder,
        string $subjectType,
        int|string $subject,
        bool $canManage,
        ?CarbonInterface $expiresAt = null,
    ): FolderGrant {
        return DB::transaction(function () use ($actor, $folder, $subjectType, $subject, $canManage, $expiresAt): FolderGrant {
            $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            Gate::forUser($actor)->authorize('grant', $folder);

            if (! in_array($subjectType, ['user', 'committee'], true)) {
                throw ValidationException::withMessages(['subject_type' => 'Choose a user or committee grant.']);
            }

            if ($subjectType === 'committee' && (! is_string($subject) || ! CommitteeRegistry::isKnown($subject))) {
                throw ValidationException::withMessages(['subject' => 'Choose a known committee.']);
            }

            if ($subjectType === 'user' && ! User::query()->whereKey((int) $subject)->exists()) {
                throw ValidationException::withMessages(['subject' => 'Choose an existing user.']);
            }

            $existing = $folder->grants()
                ->where('user_id', $subjectType === 'user' ? (int) $subject : null)
                ->when($subjectType === 'committee', fn ($q) => $q->where('committee_key', $subject), fn ($q) => $q->whereNull('committee_key'))
                ->lockForUpdate()
                ->first();

            $attributes = [
                'can_view' => true,
                'can_manage' => $canManage,
                'expires_at' => $expiresAt,
                'granted_by' => $actor->id,
            ];

            $grant = $existing
                ? tap($existing)->update($attributes)
                : $folder->grants()->create(array_merge($attributes, [
                    'user_id' => $subjectType === 'user' ? (int) $subject : null,
                    'committee_key' => $subjectType === 'committee' ? (string) $subject : null,
                ]));

            FolderActivity::create([
                'folder_id' => $folder->id,
                'user_id' => $actor->id,
                'action' => FolderActivity::GRANTED,
                'meta' => [
                    'grant_id' => $grant->id,
                    'subject_type' => $subjectType,
                    'subject' => (string) $subject,
                    'can_manage' => $canManage,
                    'expires_at' => $expiresAt?->toIso8601String(),
                ],
            ]);

            return $grant;
        }, attempts: 3);
    }

    public static function revokeGrant(User $actor, Folder $folder, FolderGrant $grant): void
    {
        DB::transaction(function () use ($actor, $folder, $grant): void {
            $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            Gate::forUser($actor)->authorize('grant', $folder);

            $grant = FolderGrant::query()->where('folder_id', $folder->id)->lockForUpdate()->findOrFail($grant->id);
            $meta = [
                'grant_id' => $grant->id,
                'subject_type' => $grant->user_id ? 'user' : 'committee',
                'subject' => $grant->user_id ? (string) $grant->user_id : (string) $grant->committee_key,
            ];

            $grant->delete();

            FolderActivity::create([
                'folder_id' => $folder->id,
                'user_id' => $actor->id,
                'action' => FolderActivity::REVOKED,
                'meta' => $meta,
            ]);
        }, attempts: 3);
    }

    /** @return array<int, array{folder: Folder, children: array<int, mixed>}> */
    public static function tree(Folder $root): array
    {
        if ($root->isPersonal() && $root->owner_id === null) {
            return [];
        }

        $folders = Folder::query()
            ->where('scope', $root->scope)
            ->when($root->isCommittee(), fn ($q) => $q->where('committee_key', $root->committee_key))
            ->when($root->isPersonal(), fn ($q) => $q->where('owner_id', $root->owner_id))
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get()
            ->groupBy('parent_id');

        $build = function (?int $parentId, int $level = 0) use (&$build, $folders): array {
            if ($level > Folder::MAX_DEPTH + 1) {
                return [];
            }

            return $folders->get($parentId, collect())
                ->map(fn (Folder $folder): array => [
                    'folder' => $folder,
                    'children' => $build($folder->id, $level + 1),
                ])
                ->all();
        };

        return $build($root->id);
    }

    /** @return Collection<int, Folder> */
    public static function descendants(Folder $folder, bool $lock = false): Collection
    {
        $all = new Collection;
        $frontier = collect([$folder->id]);
        $guard = 0;

        while ($frontier->isNotEmpty() && $guard++ < 10) {
            $query = Folder::query()->whereIn('parent_id', $frontier);
            if ($lock) {
                $query->lockForUpdate();
            }
            $children = $query->get();
            $all = $all->merge($children);
            $frontier = $children->pluck('id');
        }

        return $all;
    }

    /** @return array<int, Folder> */
    public static function moveTargetsForFolder(User $user, Folder $folder): array
    {
        $excluded = self::descendants($folder)->pluck('id')->push($folder->id)->all();

        return Folder::query()
            ->where('scope', $folder->scope)
            ->when($folder->isPersonal(), fn ($q) => $q->where('owner_id', $folder->owner_id))
            ->when($folder->isCommittee(), fn ($q) => $q->where('committee_key', $folder->committee_key))
            ->when($folder->isCommittee(), fn ($q) => $q->where('committee_key', $folder->committee_key))
            ->when($folder->isPersonal(), fn ($q) => $q->where('owner_id', $folder->owner_id))
            ->whereNull('archived_at')
            ->whereNotIn('id', $excluded)
            ->orderBy('name')
            ->get()
            ->filter(fn (Folder $candidate): bool => FolderAccess::canCreateIn($user, $candidate))
            ->values()
            ->all();
    }

    /** @return array<int, Folder> */
    public static function moveTargetsForScope(User $user, Folder $scopeFolder): array
    {
        return Folder::query()
            ->where('scope', $scopeFolder->scope)
            ->when($scopeFolder->isPersonal(), fn ($q) => $q->where('owner_id', $scopeFolder->owner_id))
            ->when($scopeFolder->isCommittee(), fn ($q) => $q->where('committee_key', $scopeFolder->committee_key))
            ->when($scopeFolder->isCommittee(), fn ($q) => $q->where('committee_key', $scopeFolder->committee_key))
            ->when($scopeFolder->isPersonal(), fn ($q) => $q->where('owner_id', $scopeFolder->owner_id))
            ->whereNull('archived_at')
            ->where('id', '!=', $scopeFolder->id)
            ->orderBy('name')
            ->get()
            ->filter(fn (Folder $folder): bool => Gate::forUser($user)->allows('acceptDocument', $folder))
            ->values()
            ->all();
    }

    /** @return array<int, string> folder id => root / child path */
    public static function options(): array
    {
        $folders = Folder::query()
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get()
            ->keyBy('id');

        $options = [];
        foreach ($folders as $folder) {
            $names = [];
            $current = $folder;
            $guard = 0;
            while ($current && $guard++ < 10) {
                array_unshift($names, $current->name);
                $current = $folders->get($current->parent_id);
            }
            $options[$folder->id] = implode(' / ', $names);
        }

        return $options;
    }

    /** @return array<int, Folder> */
    public static function moveTargetsForDocument(User $user, Document $document): array
    {
        $scope = $document->folder?->scope ?? Folder::SCOPE_COMMITTEE;
        $committeeKey = $document->folder?->committee_key ?? $document->committee_key;

        return Folder::query()
            ->where('scope', $scope)
            ->when($scope === Folder::SCOPE_COMMITTEE, fn ($q) => $q->where('committee_key', $committeeKey))
            ->whereNull('archived_at')
            ->where('id', '!=', $document->folder_id)
            ->orderBy('name')
            ->get()
            ->filter(fn (Folder $folder): bool => Gate::forUser($user)->allows('acceptDocument', $folder))
            ->values()
            ->all();
    }

    /** @return array<int, int> folder_id => visible document count */
    public static function documentCounts(User $user, array $folderIds): array
    {
        if ($folderIds === []) {
            return [];
        }

        return Document::visibleTo($user)
            ->whereIn('folder_id', $folderIds)
            ->selectRaw('folder_id, COUNT(*) as aggregate')
            ->groupBy('folder_id')
            ->pluck('aggregate', 'folder_id')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    /** @return array<int, int> */
    public static function personalPlacementCounts(User $user, array $folderIds): array
    {
        if ($folderIds === []) {
            return [];
        }

        return Document::visibleTo($user)
            ->join('folder_placements', function ($join) use ($user, $folderIds): void {
                $join->on('documents.id', '=', 'folder_placements.document_id')
                    ->where('folder_placements.user_id', '=', $user->id)
                    ->whereIn('folder_placements.folder_id', $folderIds);
            })
            ->whereIn('folder_placements.folder_id', $folderIds)
            ->selectRaw('folder_placements.folder_id, COUNT(*) as aggregate')
            ->groupBy('folder_placements.folder_id')
            ->pluck('aggregate', 'folder_id')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    private static function assertUniqueSibling(?Folder $parent, string $name, ?int $exceptId = null): void
    {
        if (! $parent) {
            throw ValidationException::withMessages(['parent_id' => 'Choose a parent folder.']);
        }

        $exists = Folder::query()
            ->where('parent_id', $parent->id)
            ->where('scope', $parent->scope)
            ->where('owner_id', $parent->owner_id)
            ->whereNull('archived_at')
            ->where('name_normalized', FolderProvisioner::normalizeName($name))
            ->when($exceptId !== null, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['name' => 'A folder with that name already exists here.']);
        }
    }

    private static function assertNotRoot(Folder $folder, string $message): void
    {
        if ($folder->isRoot() && ! $folder->isPersonal()) {
            throw ValidationException::withMessages(['folder' => $message]);
        }
    }

    private static function assertFresh(Folder $folder, ?string $expectedUpdatedAt): void
    {
        if ($expectedUpdatedAt === null || $expectedUpdatedAt === '') {
            return;
        }

        $expected = strtotime($expectedUpdatedAt);
        $actual = $folder->updated_at?->getTimestamp();

        if ($expected === false || $actual === null || $expected !== $actual) {
            throw new ConflictHttpException('This folder changed in another tab. Reload before trying again.');
        }
    }

    private static function validName(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        if ($name === '' || mb_strlen($name) > 120) {
            throw ValidationException::withMessages(['name' => 'Enter a folder name of 1 to 120 characters.']);
        }

        if ($name === '.' || $name === '..' || preg_match('/[\/\\\\\x00-\x1F\x7F]/u', $name) === 1) {
            throw ValidationException::withMessages(['name' => 'Folder names cannot contain slashes or control characters.']);
        }

        return $name;
    }
}
