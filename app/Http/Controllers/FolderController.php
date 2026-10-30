<?php

namespace App\Http\Controllers;

use App\Http\Requests\Folder\GrantFolderRequest;
use App\Http\Requests\Folder\MoveDocumentRequest;
use App\Http\Requests\Folder\MoveFolderRequest;
use App\Http\Requests\Folder\StoreFolderRequest;
use App\Http\Requests\Folder\UpdateFolderRequest;
use App\Models\Document;
use App\Models\Folder;
use App\Models\FolderGrant;
use App\Services\CommitteeContext;
use App\Services\FolderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Folder mutations shared by the member and admin portals. Authorization is
 * always evaluated against the stable folder/document IDs, never names.
 */
class FolderController extends Controller
{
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
        FolderService::archive($request->user(), $folder);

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
        FolderService::deleteEmpty($request->user(), $folder);

        return $this->redirectToDocuments($request, $parentId, 'Empty folder deleted.');
    }

    public function moveDocument(MoveDocumentRequest $request, int $document): RedirectResponse
    {
        $user = $request->user();
        $doc = Document::visibleTo($user)->findOrFail($document);
        $this->authorize('update', $doc);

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
            $request->filled('from_folder_id') ? (int) $request->input('from_folder_id') : null,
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

        FolderService::grant(
            $request->user(),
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

        FolderService::revokeGrant($request->user(), $folder, $grant);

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
            'view' => $prefix === 'member' && $request->input('view') === 'folders' ? 'folders' : null,
        ], fn ($value): bool => $value !== null && $value !== '');

        return redirect()->route($prefix.'.documents', $params)->with('status', $status);
    }
}
