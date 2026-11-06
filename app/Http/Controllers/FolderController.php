<?php

namespace App\Http\Controllers;

use App\Enums\SecurityAuditAction;
use App\Http\Requests\Folder\GrantFolderRequest;
use App\Http\Requests\Folder\MoveDocumentRequest;
use App\Http\Requests\Folder\MoveFolderRequest;
use App\Http\Requests\Folder\StoreFolderRequest;
use App\Http\Requests\Folder\UpdateFolderRequest;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\FolderGrant;
use App\Models\UserPinnedFolder;
use App\Services\CommitteeContext;
use App\Services\FolderAccess;
use App\Services\FolderService;
use App\Services\ProtectedAccessChanges;
use App\Services\ProtectedAction;
use App\Support\ProtectedGrantState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Folder mutations shared by the member and admin portals. Authorization is
 * always evaluated against the stable folder/document IDs, never names.
 */
class FolderController extends Controller
{
    public function download(Request $request, int $folder)
    {
        $folder = Folder::query()->findOrFail($folder);
        abort_unless(FolderAccess::canView($request->user(), $folder), 404);

        $folderIds = FolderService::descendants($folder)->pluck('id')->push($folder->id);
        $documents = Document::visibleTo($request->user())
            ->whereIn('folder_id', $folderIds)
            ->with('currentVersion')
            ->get()
            ->filter(fn (Document $document): bool => $document->currentVersion !== null && $request->user()->can('download', $document));

        $temporaryPath = tempnam(sys_get_temp_dir(), 'chs-folder-');
        abort_if($temporaryPath === false, 500, 'Folder archive could not be created.');
        $archive = new \ZipArchive;
        abort_unless($archive->open($temporaryPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true, 500, 'Folder archive could not be created.');
        $disk = Storage::disk('documents');

        foreach ($documents as $document) {
            /** @var DocumentVersion|null $version */
            $version = $document->currentVersion;
            if (! $version?->stored_path || ! $disk->exists($version->stored_path)) {
                continue;
            }
            $name = Str::ascii($version->original_name) ?: 'document-'.$document->id;
            $archive->addFromString($name, $disk->get($version->stored_path));
        }

        $archive->close();

        return response()->download($temporaryPath, Str::ascii($folder->name).'.zip', [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }

    public function pin(Request $request, int $folder): RedirectResponse
    {
        $user = $request->user();
        $folder = Folder::query()->with('parent')->findOrFail($folder);
        abort_unless(Gate::forUser($user)->allows('view', $folder), 404);
        abort_if($folder->isArchived() || FolderAccess::hasArchivedAncestor($folder), 404);
        if (! $user->canBypassCommitteeScope() && $folder->isCommittee()) {
            $this->assertActiveCommittee($request, $folder);
        }
        UserPinnedFolder::query()->firstOrCreate(['user_id' => $user->id, 'folder_id' => $folder->id]);

        $returnFolder = $request->filled('return_folder')
            ? $this->visibleReturnFolder($request, (int) $request->input('return_folder'))?->id
            : $folder->id;

        return $this->redirectToDocuments($request, $returnFolder, 'Folder pinned.');
    }

    public function unpin(Request $request, int $folder): RedirectResponse
    {
        UserPinnedFolder::query()
            ->where('user_id', $request->user()->id)
            ->where('folder_id', $folder)
            ->delete();

        $returnFolder = $request->filled('return_folder')
            ? $this->visibleReturnFolder($request, (int) $request->input('return_folder'))?->id
            : null;

        return $this->redirectToDocuments($request, $returnFolder, 'Folder unpinned.');
    }

    public function store(StoreFolderRequest $request): RedirectResponse
    {
        $parent = $this->manageableFolder($request, (int) $request->input('parent_id'));
        $folder = FolderService::create($request->user(), $parent, (string) $request->input('name'));

        return $this->redirectToDocuments($request, (int) $parent->id, 'Folder created.');
    }

    public function update(UpdateFolderRequest $request, int $folder): RedirectResponse
    {
        $folder = $this->manageableFolder($request, $folder);
        FolderService::rename(
            $request->user(),
            $folder,
            (string) $request->input('name'),
            $request->input('updated_at'),
        );

        return $this->redirectToDocuments($request, (int) $folder->id, 'Folder renamed.');
    }

    public function move(MoveFolderRequest $request, int $folder): RedirectResponse
    {
        $folder = $this->manageableFolder($request, $folder);
        $parent = $this->manageableFolder($request, (int) $request->input('parent_id'));

        FolderService::moveFolder(
            $request->user(),
            $folder,
            $parent,
            $request->input('updated_at'),
        );

        return $this->redirectToDocuments($request, (int) $folder->id, 'Folder moved.');
    }

    public function archive(Request $request, int $folder): RedirectResponse
    {
        $folder = $this->manageableFolder($request, $folder);
        $parentId = $folder->parent_id;
        app(ProtectedAction::class)->run(
            $request, $folder, 'manage', SecurityAuditAction::FolderArchived,
            fn (Folder $locked): array => ['archived' => $locked->isArchived()],
            fn ($actor, Folder $locked) => FolderService::archive($actor, $locked),
            fn (): array => ['archived' => true],
        );

        return $this->redirectToDocuments($request, $parentId, 'Folder archived. Its contents are hidden until restored.');
    }

    public function restore(Request $request, int $folder): RedirectResponse
    {
        $folder = $this->manageableFolder($request, $folder);
        FolderService::restore($request->user(), $folder);

        return $this->redirectToDocuments($request, (int) $folder->parent_id, 'Folder restored.');
    }

    public function destroy(Request $request, int $folder): RedirectResponse
    {
        $folder = $this->manageableFolder($request, $folder);
        $parentId = $folder->parent_id;
        app(ProtectedAction::class)->run(
            $request, $folder, 'manage', SecurityAuditAction::FolderDeleted,
            fn (Folder $locked): array => ['scope' => $locked->scope],
            fn ($actor, Folder $locked) => FolderService::deleteEmpty($actor, $locked),
            fn (): array => ['deleted' => true],
        );

        return $this->redirectToDocuments($request, $parentId, 'Empty folder deleted.');
    }

    public function moveDocument(MoveDocumentRequest $request, int $document): RedirectResponse
    {
        $user = $request->user();
        $doc = Document::visibleTo($user)->findOrFail($document);
        $this->authorize('update', $doc);

        /** @var Folder $destination */
        $destination = Folder::findOrFail((int) $request->input('folder_id'));
        abort_unless(Gate::forUser($user)->allows('view', $destination), 404);

        if (! $user->canBypassCommitteeScope()) {
            $active = CommitteeContext::current($request, $user);
            if ($destination->isCommittee()) {
                abort_unless($active !== null && $destination->committee_key === $active, 404);
            }
            if ($doc->folder?->isCommittee()) {
                abort_unless($active !== null && $doc->folder->committee_key === $active, 404);
            }
        }

        FolderService::moveDocument(
            $user,
            $doc,
            $destination,
            $request->filled('from_folder_id') ? (int) $request->input('from_folder_id') : null,
        );

        return $this->redirectToDocuments(
            $request,
            $request->filled('from_folder_id') ? (int) $request->input('from_folder_id') : (int) $destination->id,
            'Document moved. Access, ownership and approval are unchanged.',
        );
    }

    public function placeDocument(Request $request, int $document): RedirectResponse
    {
        $user = $request->user();
        abort_unless($request->routeIs('member.*'), 404);
        $doc = Document::visibleTo($user)->findOrFail($document);
        $folderId = (int) $request->validate(['folder_id' => ['required', 'integer']])['folder_id'];
        $folder = Folder::query()->where('scope', Folder::SCOPE_PERSONAL)->where('owner_id', $user->id)->findOrFail($folderId);
        FolderService::placeDocument($user, $doc, $folder);

        return redirect()->route(str_starts_with((string) $request->route()?->getName(), 'admin.') ? 'admin.documents' : 'member.documents', array_filter([
            'folder' => str_starts_with((string) $request->route()?->getName(), 'admin.') ? $folder->id : 'personal',
            'view' => 'folders',
            'tab' => $request->input('tab'),
            'q' => $request->input('q'),
            'type' => $request->input('type'),
        ]))->with('status', 'Document placed in My folders.');
    }

    public function movePlacement(Request $request, int $document): RedirectResponse
    {
        $user = $request->user();
        abort_unless($request->routeIs('member.*'), 404);
        $doc = Document::visibleTo($user)->findOrFail($document);
        $folderId = (int) $request->validate(['folder_id' => ['required', 'integer']])['folder_id'];
        $folder = Folder::query()->where('scope', Folder::SCOPE_PERSONAL)->where('owner_id', $user->id)->findOrFail($folderId);
        FolderService::moveDocumentPlacement($user, $doc, $folder);

        return redirect()->route(str_starts_with((string) $request->route()?->getName(), 'admin.') ? 'admin.documents' : 'member.documents', [
            'folder' => str_starts_with((string) $request->route()?->getName(), 'admin.') ? $folder->id : 'personal',
            'view' => 'folders',
            'tab' => $request->input('tab'),
            'q' => $request->input('q'),
            'type' => $request->input('type'),
        ])->with('status', 'Document moved in My folders.');
    }

    public function removePlacement(Request $request, int $document): RedirectResponse
    {
        $user = $request->user();
        abort_unless($request->routeIs('member.*'), 404);
        $doc = Document::visibleTo($user)->findOrFail($document);
        FolderService::removePlacement($user, $doc);

        return redirect()->route(str_starts_with((string) $request->route()?->getName(), 'admin.') ? 'admin.documents' : 'member.documents', array_filter([
            'folder' => $request->input('folder', 'unfiled'),
            'view' => 'folders',
            'tab' => $request->input('tab'),
            'q' => $request->input('q'),
            'type' => $request->input('type'),
        ]))->with('status', 'Document removed from My folders.');
    }

    public function grant(GrantFolderRequest $request, int $folder): RedirectResponse
    {
        $folder = Folder::findOrFail($folder);
        Gate::forUser($request->user())->authorize('grant', $folder);

        $subjectType = (string) $request->input('subject_type');
        $subject = $subjectType === 'user'
            ? (int) $request->input('subject')
            : (string) $request->input('subject');

        app(ProtectedAccessChanges::class)->folderGrant(
            $request,
            $folder,
            $subjectType,
            $subject,
            $request->boolean('can_manage'),
            $request->date('expires_at'),
        );

        return $this->redirectToDocuments($request, (int) $folder->id, 'Council Shared access saved.');
    }

    public function revokeGrant(Request $request, int $folder, int $grant): RedirectResponse
    {
        $folder = Folder::findOrFail($folder);
        Gate::forUser($request->user())->authorize('grant', $folder);
        $grant = FolderGrant::query()->where('folder_id', $folder->id)->findOrFail($grant);

        app(ProtectedAction::class)->run(
            $request, $grant, 'grant', SecurityAuditAction::FolderGrantRevoked,
            ProtectedGrantState::folder(...),
            fn ($actor, FolderGrant $locked) => FolderService::revokeGrant($actor, $folder, $locked),
            fn (): array => ['revoked' => true],
            function ($actor, FolderGrant $locked) use ($folder): void {
                $parent = $locked->folder()->lockForUpdate()->findOrFail($folder->id);
                Gate::forUser($actor)->authorize('grant', $parent);
            },
        );

        return $this->redirectToDocuments($request, (int) $folder->id, 'Council Shared access revoked.');
    }

    private function manageableFolder(Request $request, int $folderId): Folder
    {
        $user = $request->user();

        $folderQuery = Folder::query()->with('parent');
        if ($request->routeIs('member.*', 'admin.*')) {
            $folderQuery->where(function ($query) use ($user): void {
                $query->where('scope', '!=', Folder::SCOPE_PERSONAL)
                    ->orWhere(function ($personal) use ($user): void {
                        $personal->where('scope', Folder::SCOPE_PERSONAL)->where('owner_id', $user->id);
                    });
            });
        }
        $folder = $folderQuery->find($folderId);

        abort_unless($folder !== null, 404);
        if (! $folder->isPersonal()) {
            $this->assertActiveCommittee($request, $folder);
        }
        abort_unless(Gate::forUser($user)->allows('manage', $folder), 404);

        return $folder;
    }

    private function assertActiveCommittee(Request $request, Folder $folder): void
    {
        if (! $folder->isCommittee()) {
            return;
        }

        $user = $request->user();
        if ($user->canBypassCommitteeScope()) {
            return;
        }

        $active = CommitteeContext::current($request, $user);
        abort_unless($active !== null && $folder->committee_key === $active, 404);
    }

    private function redirectToDocuments(Request $request, ?int $folderId, string $status): RedirectResponse
    {
        $prefix = str_starts_with((string) $request->route()?->getName(), 'admin.') ? 'admin' : 'member';
        $params = array_filter([
            'folder' => $folderId,
            'tab' => $request->input('tab'),
            'view' => in_array($request->input('view'), ['grid', 'list'], true) ? $request->input('view') : null,
        ], fn ($value): bool => $value !== null && $value !== '');

        if ($prefix === 'member' && $folderId === null) {
            $params['folder'] = 'home';
        }

        return redirect()->route($prefix.'.documents', $params)->with('status', $status);
    }

    private function visibleReturnFolder(Request $request, int $folderId): ?Folder
    {
        $folder = Folder::query()->with('parent')->find($folderId);
        if (! $folder || ! Gate::forUser($request->user())->allows('view', $folder)) {
            return null;
        }
        if ($folder->isArchived() || FolderAccess::hasArchivedAncestor($folder)) {
            return null;
        }
        if (! $request->user()->canBypassCommitteeScope() && $folder->isCommittee()) {
            $activeCommittee = CommitteeContext::current($request, $request->user());
            if ($activeCommittee === null || $folder->committee_key !== $activeCommittee) {
                return null;
            }
        }

        return $folder;
    }
}
