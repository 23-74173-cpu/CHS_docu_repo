<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentStatus;
use App\Enums\SecurityAuditAction;
use App\Exceptions\DocumentTransitionException;
use App\Http\Controllers\Member\DocumentController as MemberDocumentController;
use App\Http\Requests\Document\AdminSendRequest;
use App\Http\Requests\Document\RevisionDocumentRequest;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\TransitionDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentShare;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\User;
use App\Models\UserPinnedFolder;
use App\Notifications\AdminSendReceived;
use App\Services\CommitteeRegistry;
use App\Services\DocumentRequests;
use App\Services\DocumentVersions;
use App\Services\DocumentWorkflow;
use App\Services\FolderAccess;
use App\Services\FolderService;
use App\Services\ProtectedAction;
use App\Services\ProtectedDocumentShares;
use App\Services\UimContent;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Global documents view. Same actions as members, but committee-scoped
 * rules are bypassed: admins may upload on behalf of any committee and
 * manage every document.
 */
class DocumentController extends MemberDocumentController
{
    public function index(Request $request): View|string
    {
        $this->authorize('manageMembers', User::class);

        $currentFolder = null;
        if ($request->filled('folder') && $request->query('folder') !== 'all') {
            $currentFolder = Folder::query()->with('parent')->where('scope', '!=', Folder::SCOPE_PERSONAL)->find($request->integer('folder'));
            abort_unless($currentFolder !== null && $request->user()->can('view', $currentFolder), 404);
        }

        $archived = $request->boolean('archived');
        $query = $this->filteredDocumentQuery($request)->with(['uploader', 'shares.recipient', 'shares.version', 'folder', 'archiver']);

        $documents = $query->orderBy(...$this->sortOrder($request))->paginate($currentFolder ? 100 : 12)->withQueryString();
        $documents->load(['activities.user', 'statusHistories.actor', 'uploader', 'versions.uploader', 'versions.approver', 'currentVersion', 'latestApprovedVersion']);

        $folderRoot = $currentFolder ? (FolderAccess::path($currentFolder)[0] ?? null) : null;
        $folderTree = $folderRoot ? FolderService::tree($folderRoot) : [];
        $folderIds = $currentFolder ? [$currentFolder->id] : [];
        $this->collectFolderIds($folderTree, $folderIds);
        $showArchived = $request->boolean('archived') && $currentFolder !== null;

        return view('admin.documents', [
            'documents' => $documents,
            'committees' => $this->committeeOptions(),
            'statuses' => DocumentStatus::values(),
            // Keep the filter bounded; the UI is not an unbounded directory.
            'uploaders' => User::orderBy('name')->limit(100)->get(['id', 'name']),
            'typeKinds' => $this->typeKinds(),
            'otherCommittees' => $this->committeeOptions(),
            'executives' => User::query()->where('role', User::ROLE_ADMIN)->where('admin_role', User::ADMIN_ROLE_EXECUTIVE)->orderBy('name')->get(['id', 'name', 'admin_position']),
            'currentFolder' => $currentFolder,
            'folderRoot' => $folderRoot,
            'folderTree' => $folderTree,
            'folderRoots' => FolderAccess::rootsFor($request->user()),
            'pinnedFolders' => UserPinnedFolder::query()->with('folder.parent')->where('user_id', $request->user()->id)->latest('created_at')->get()
                ->pluck('folder')->filter(fn (Folder $folder): bool => FolderAccess::canView($request->user(), $folder) && ! FolderAccess::hasArchivedAncestor($folder) && ! $folder->isArchived())->values(),
            'explorerFolders' => $currentFolder
                ? $currentFolder->children()->whereNull('archived_at')->orderBy('name')->get()
                : Folder::query()->whereNull('parent_id')->where('scope', '!=', Folder::SCOPE_PERSONAL)->whereNull('archived_at')->orderBy('name')->get(),
            'folderCounts' => FolderService::documentCounts($request->user(), array_merge(array_values(array_unique($folderIds)), Folder::query()->whereNull('parent_id')->where('scope', '!=', Folder::SCOPE_PERSONAL)->whereNull('archived_at')->pluck('id')->all())),
            'pinnedFolderIds' => UserPinnedFolder::query()->where('user_id', $request->user()->id)->pluck('folder_id'),
            'childFolders' => $currentFolder ? $currentFolder->children()->whereNull('archived_at')->get() : collect(),
            'folderActivities' => $currentFolder
                ? $currentFolder->activities()->with('user')->limit(8)->get()
                : collect(),
            'archivedFolders' => $showArchived
                ? $currentFolder->children()->whereNotNull('archived_at')->orderBy('name')->get()
                : collect(),
            'showArchived' => $showArchived,
            'folderMoveTargets' => $currentFolder && ! $currentFolder->isRoot()
                ? FolderService::moveTargetsForFolder($request->user(), $currentFolder)
                : [],
            'documentMoveTargets' => $currentFolder
                ? FolderService::moveTargetsForScope($request->user(), $currentFolder)
                : [],
            'folderScoped' => $currentFolder !== null,
            'archived' => $archived,
            'uploadFolders' => FolderService::options(),
            'sharedGrants' => $currentFolder?->isShared() && $currentFolder->isRoot()
                ? $currentFolder->grants()->with(['user', 'granter'])->orderByDesc('created_at')->get()
                : collect(),
            'sharedUsers' => $currentFolder?->isShared() && $currentFolder->isRoot()
                ? User::orderBy('name')->limit(100)->get(['id', 'name', 'email'])
                : collect(),
            'sharedCommittees' => CommitteeRegistry::options(),
        ])->fragmentIf($request->hasHeader('X-UIM-Fragment'), 'document-results');
    }

    /** Admin upload on behalf of any (known) committee. */
    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);

        $data = $request->validate(['committee_key' => ['required', 'string', function ($attribute, $value, $fail) {
            if (! UimContent::isKnownCommitteeKey($value)) {
                $fail('Unknown committee selected.');
            }
        }]]);
        $this->authorize('upload', [Document::class, $data['committee_key']]);

        $folder = null;
        if ($request->filled('folder_id')) {
            $folder = Folder::findOrFail((int) $request->input('folder_id'));
            $this->authorize('acceptDocument', $folder);
            if ($folder->isCommittee() && $folder->committee_key !== $data['committee_key']) {
                abort(422, 'The destination folder belongs to another committee.');
            }
        } else {
            $folder = FolderAccess::committeeRoot($data['committee_key']);
        }

        DocumentWorkflow::uploadDraft(
            $request->user(),
            $data['committee_key'],
            $request->file('file'),
            $request->validated(),
            $folder,
        );

        return redirect()->route('admin.documents', array_filter([
            'folder' => $folder?->id,
        ]))->with('status', 'Document uploaded.');
    }

    public function download(Request $request, int $document): StreamedResponse
    {
        $doc = Document::withTrashed()->findOrFail($document);
        $this->authorize('download', $doc);

        $version = DocumentVersions::downloadVersionFor($doc, $request->user());
        abort_unless($version !== null, 404);

        return $this->streamVersion($request, $doc, $version);
    }

    public function downloadVersion(Request $request, int $document, int $version): StreamedResponse
    {
        $doc = Document::withTrashed()->findOrFail($document);
        /** @var DocumentVersion $record */
        $record = $doc->versions()->findOrFail($version);
        $this->authorize('viewVersion', [$doc, $record]);

        return $this->streamVersion($request, $doc, $record, DocumentActivity::VERSION_DOWNLOADED);
    }

    public function revision(RevisionDocumentRequest $request, int $document): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('revise', $doc);

        $updated = DocumentVersions::createRevision(
            $request->user(),
            $doc,
            $request->file('file'),
            $request->validated('revision_note'),
        );

        return redirect()->route('admin.documents', array_filter([
            'status' => DocumentStatus::Draft->value,
            'folder' => $updated->folder_id,
        ]))->with('status', 'Revision uploaded as a new draft. Submit it for review when ready.');
    }

    public function restore(Request $request, int $document): RedirectResponse
    {
        $doc = Document::withTrashed()->findOrFail($document);
        $this->authorize('restore', $doc);

        DocumentVersions::restore($request->user(), $doc);

        return back()->with('status', 'Document restored. Existing revoked shares stay revoked; active shares were not recreated.');
    }

    /** Admin workflow transitions, including the Adviser emergency override. */
    public function transition(TransitionDocumentRequest $request, int $document): RedirectResponse
    {
        $user = $request->user();
        $doc = Document::findOrFail($document);
        $this->authorize('view', $doc);

        $to = DocumentStatus::tryFrom((string) $request->input('to_status'));
        abort_if($to === null, 422, 'Unknown target state.');

        $from = $doc->statusEnum();
        $isOverride = $request->boolean('override');

        // Idempotent double-submit: already in the target state means the
        // first click applied; report success without a duplicate history row.
        if (! $isOverride && $from->value === $to->value) {
            return back()->with('status', 'Document is already '.$to->label().'.');
        }

        // Terminal documents surface a toast, never a 403 or 500: the way
        // forward is a new draft, not another transition.
        if (! $isOverride && $doc->isTerminal()) {
            return back()->withErrors(['workflow' => 'This document is '.$from->label().' and cannot move further. Create a new draft instead.']);
        }

        $this->authorize(match (true) {
            $isOverride => 'override',
            $to === DocumentStatus::PendingReview && ($from === DocumentStatus::Draft || $from === DocumentStatus::RevisionRequired) => 'submit',
            $from === DocumentStatus::PendingReview => 'review',
            $from === DocumentStatus::PendingApproval => 'decide',
            default => 'submit',
        }, $doc);

        try {
            if ($isOverride) {
                DocumentWorkflow::override($user, $doc, $to, (string) $request->feedbackText());
            } else {
                DocumentWorkflow::transition($user, $doc, $to, $request->feedbackText(), false);
            }
        } catch (DocumentTransitionException $e) {
            return back()->withErrors(['workflow' => $e->getMessage()]);
        }

        return back()->with('status', 'Document moved to '.$to->label().'.');
    }

    public function update(UpdateDocumentRequest $request, int $document): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('update', $doc);

        $doc->update($request->only(['title', 'description']));

        if ($request->has('restricted')) {
            $doc->restricted = $request->boolean('restricted');
            $doc->save();
        }

        return back()->with('status', 'Document details saved.');
    }

    public function destroy(Request $request, int $document): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('delete', $doc);

        $data = $request->validate(['archive_reason' => ['nullable', 'string', 'max:500']]);
        app(ProtectedAction::class)->run(
            $request, $doc, 'delete', SecurityAuditAction::DocumentArchived,
            fn (Document $locked): array => ['archived' => $locked->trashed()],
            fn ($actor, Document $locked) => DocumentVersions::archive($actor, $locked, $data['archive_reason'] ?? null),
            fn (): array => ['archived' => true],
        );

        return redirect()->route('admin.documents')->with('status', 'Document archived. File bytes, versions, shares, and audit history were retained.');
    }

    /**
     * Scoped CSV export. Cells are formula-injection guarded and the export
     * is audited; bulk destructive operations are deliberately not offered.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('manageMembers', User::class);

        $query = $this->filteredDocumentQuery($request)->with(['uploader', 'folder', 'currentVersion']);
        $total = (clone $query)->count();
        $rows = $query->orderBy(...$this->sortOrder($request))->limit(5000)->get();

        DocumentActivity::create([
            'document_id' => null,
            'user_id' => $request->user()->id,
            'action' => DocumentActivity::EXPORTED,
            'meta' => [
                'filters' => collect($request->query())->except(['page'])->all(),
                'total' => $total,
                'exported' => $rows->count(),
                'truncated' => $total > 5000,
            ],
        ]);

        $filename = 'documents-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Committee', 'Title', 'Original filename', 'Version', 'Status', 'Folder', 'Uploader', 'Size (bytes)', 'Uploaded at', 'Approved at', 'Archived at', 'Restricted']);
            foreach ($rows as $doc) {
                /** @var DocumentVersion|null $currentVersion */
                $currentVersion = $doc->currentVersion;
                /** @var Folder|null $folder */
                $folder = $doc->folder;
                $createdAt = $doc->created_at;
                $approvedAt = $currentVersion?->approved_at;
                fputcsv($out, array_map(fn ($value): string => $this->csvCell($value), [
                    strtoupper((string) $doc->committee_key),
                    $doc->title,
                    $doc->original_name,
                    $currentVersion?->version_number,
                    $doc->status,
                    $folder?->name,
                    $doc->uploaderName(),
                    $doc->size,
                    $this->formatCsvTimestamp($createdAt),
                    $this->formatCsvTimestamp($approvedAt),
                    $doc->deleted_at?->toIso8601String(),
                    $doc->restricted ? 'Yes' : 'No',
                ]));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Admin Send: works for any approved document, including restricted ones.
     * Only approved documents may be shared; already-active recipients are
     * skipped with accurate feedback (no duplicate grants or notifications).
     */
    public function share(AdminSendRequest $request, int $document): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('share', $doc);

        $expiresAt = $request->boolean('no_expiry')
            ? null
            : ($request->date('expires_at') ?? DocumentRequests::defaultExpiry());

        $targets = collect($request->input('committees', []))
            ->reject(fn ($key) => $key === $doc->committee_key)
            ->filter(fn ($key) => UimContent::isKnownCommitteeKey($key))
            ->unique()
            ->values()
            ->all();

        $executives = User::query()
            ->whereIn('id', $request->input('users', []))
            ->where('role', User::ROLE_ADMIN)
            ->where('admin_role', User::ADMIN_ROLE_EXECUTIVE)
            ->get()
            ->all();

        if ($targets === [] && $executives === []) {
            return back()->with('status', 'Nothing new to share.');
        }

        $counts = DB::transaction(function () use ($doc, $targets, $executives, $request, $expiresAt): array {
            $granted = 0;
            $skipped = 0;
            if ($targets !== []) {
                $result = DocumentRequests::shareToCommittees($doc, $targets, $request->user()->id, [
                    'note' => $request->input('note'),
                    'source' => DocumentShare::SOURCE_ADMIN,
                    'expires_at' => $expiresAt,
                ]);
                $granted += count($result['granted']);
                $skipped += count($result['skipped']);
                foreach ($result['granted'] as $key) {
                    DocumentActivity::create([
                        'document_id' => $doc->id,
                        'user_id' => $request->user()->id,
                        'action' => DocumentActivity::SHARED,
                        'meta' => ['to' => $key, 'note' => $request->input('note')],
                    ]);
                    DocumentRequests::notifyCommittee($key, new AdminSendReceived(1));
                }
            }

            if ($executives !== []) {
                $result = DocumentRequests::shareToUsers($doc, $executives, $request->user()->id, [
                    'note' => $request->input('note'),
                    'source' => DocumentShare::SOURCE_ADMIN,
                    'expires_at' => $expiresAt,
                ]);
                $granted += count($result['granted']);
                $skipped += count($result['skipped']);
                foreach (collect($executives)->whereIn('id', $result['granted']) as $executive) {
                    DocumentActivity::create([
                        'document_id' => $doc->id,
                        'user_id' => $request->user()->id,
                        'action' => DocumentActivity::SHARED,
                        'meta' => ['to_user_id' => $executive->id, 'to_name' => $executive->name, 'note' => $request->input('note')],
                    ]);
                    $executive->notify(new AdminSendReceived(1));
                }
            }

            return [$granted, $skipped];
        });

        return back()->with('status', 'Document sent to '.$counts[0].' recipient(s).'.($counts[1] ? ' Skipped '.$counts[1].' already-active recipient(s).' : ''));
    }

    public function revoke(Request $request, int $document, string $committee): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('revoke', $doc);

        $share = $doc->shares()->where('committee_key', $committee)->firstOrFail();
        app(ProtectedDocumentShares::class)->revoke($request, $doc, $share);

        return back()->with('status', 'Share revoked.');
    }

    public function revokeUser(Request $request, int $document, User $user): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('revoke', $doc);

        $share = $doc->shares()->where('recipient_user_id', $user->id)->firstOrFail();
        app(ProtectedDocumentShares::class)->revoke($request, $doc, $share);

        return back()->with('status', 'Direct share revoked.');
    }

    /** Extend (or remove the expiry of) any share. */
    public function extend(Request $request, int $document, string $committee): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('revoke', $doc);

        $data = $request->validate([
            'expires_at' => ['nullable', 'date', 'after:today'],
            'no_expiry' => ['nullable', 'boolean'],
        ]);

        $share = $doc->shares()->where('committee_key', $committee)->firstOrFail();
        $expiry = $request->boolean('no_expiry') ? null : (isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : DocumentRequests::defaultExpiry());
        app(ProtectedDocumentShares::class)->changeExpiry($request, $doc, $share, $expiry);

        return back()->with('status', 'Share expiry updated.');
    }

    /** @param array<int, array{folder: Folder, children: array<int, mixed>}> $tree */
    private function collectFolderIds(array $tree, array &$ids): void
    {
        foreach ($tree as $node) {
            $ids[] = $node['folder']->id;
            $this->collectFolderIds($node['children'], $ids);
        }
    }

    private function committeeOptions(): array
    {
        return UimContent::operationalCommitteeOptions();
    }

    /** Shared filter scope for the list and the audited CSV export. */
    /** @return Builder<Document> */
    private function filteredDocumentQuery(Request $request): Builder
    {
        $query = $request->boolean('archived') ? Document::onlyTrashed() : Document::query();

        if ($request->filled('folder') && $request->query('folder') !== 'all') {
            $query->where('folder_id', $request->integer('folder'));
        }

        if ($request->filled('committee')) {
            $query->where('committee_key', $request->query('committee'));
        }

        if ($request->filled('status') && in_array($request->query('status'), DocumentStatus::values(), true)) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('uploader')) {
            $query->where('uploaded_by', $request->query('uploader'));
        }

        if ($request->boolean('expiring')) {
            $query->whereHas('shares', fn (Builder $shares) => $shares
                ->active()
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), now()->addDays(7)]));
        }

        if ($request->filled('q')) {
            $q = '%'.str_replace(['%', '_'], '', (string) $request->query('q')).'%';
            $query->where(fn ($w) => $w
                ->where('title', 'like', $q)
                ->orWhere('description', 'like', $q)
                ->orWhere('original_name', 'like', $q));
        }

        if ($request->filled('type')) {
            $exts = $this->kindExtensions()[$request->query('type')] ?? null;
            if ($exts !== null) {
                $query->where(function ($w) use ($exts) {
                    foreach ($exts as $ext) {
                        $w->orWhere('original_name', 'like', '%.'.$ext);
                    }
                });
            }
        }

        return $query;
    }

    /** Prevent spreadsheet formula execution from user-controlled cells. */
    private function csvCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');
        if (preg_match('/^[=+\-@\t\r]/u', $cell) === 1) {
            return "'".$cell;
        }

        return $cell;
    }

    private function formatCsvTimestamp(mixed $value): string
    {
        return $value instanceof \DateTimeInterface ? $value->format(DATE_ATOM) : (string) ($value ?? '');
    }
}
