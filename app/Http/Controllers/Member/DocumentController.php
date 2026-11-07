<?php

namespace App\Http\Controllers\Member;

use App\Enums\DocumentStatus;
use App\Enums\SecurityAuditAction;
use App\Exceptions\DocumentTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Document\RevisionDocumentRequest;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\TransitionDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\FolderActivity;
use App\Models\FolderPlacement;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Models\UserPinnedFolder;
use App\Services\CommitteeContext;
use App\Services\CommitteeRegistry;
use App\Services\CommitteeWorkflowAuthorities;
use App\Services\DocumentVersions;
use App\Services\DocumentWorkflow;
use App\Services\FolderAccess;
use App\Services\FolderService;
use App\Services\ProtectedAction;
use App\Services\UimContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function info(Request $request, Folder $folder): JsonResponse
    {
        abort_unless(FolderAccess::canView($request->user(), $folder), 404);

        $folder->load(['parent', 'owner', 'creator']);
        /** @var Folder|null $parent */
        $parent = $folder->parent;
        /** @var User|null $owner */
        $owner = $folder->owner;
        /** @var User|null $creator */
        $creator = $folder->creator;
        /** @var Collection<int, FolderActivity> $activities */
        $activities = $folder->activities()->with('user')->limit(8)->get();
        $path = collect(FolderAccess::path($folder))->pluck('name')->implode(' / ');
        $documents = $folder->documents();

        return response()->json([
            'name' => $folder->name,
            'personal' => $folder->isPersonal(),
            'path' => $path ?: $folder->name,
            'location' => $parent !== null ? $parent->name : 'Home',
            'owner' => ($owner !== null ? $owner->name : null) ?? ($creator !== null ? $creator->name : null) ?? '—',
            'access' => $folder->isPersonal() ? 'Private' : ($folder->isShared() ? 'Council Shared' : 'Committee'),
            'created' => $folder->created_at?->diffForHumans() ?? '—',
            'modified' => $folder->updated_at?->diffForHumans() ?? '—',
            'folders' => $folder->children()->count(),
            'files' => $documents->count(),
            'size' => $this->formatBytes((int) $documents->sum('size')),
            'actions' => [
                'open' => route($request->user()->isAdmin() ? 'admin.documents' : 'member.documents', ['folder' => $folder->id, 'view' => 'grid']),
                'rename' => $request->user()->can('update', $folder) ? route($request->user()->isAdmin() ? 'admin.folders.update' : 'member.folders.update', $folder) : null,
                'move' => $request->user()->can('manage', $folder) && ! $folder->isRoot() ? route($request->user()->isAdmin() ? 'admin.folders.move' : 'member.folders.move', $folder) : null,
                'share' => $request->user()->can('grant', $folder) ? route($request->user()->isAdmin() ? 'admin.documents' : 'member.documents', ['folder' => $folder->id, 'view' => 'grid']) : null,
                'delete' => $request->user()->can('manage', $folder) && ! $folder->isRoot() ? route($request->user()->isAdmin() ? 'admin.folders.destroy' : 'member.folders.destroy', $folder) : null,
            ],
            'activity' => $activities->map(function (FolderActivity $activity): array {
                /** @var User|null $actor */
                $actor = $activity->user;
                /** @var array{name?: string, document_name?: string}|null $meta */
                $meta = $activity->meta;

                return [
                    'actor' => $actor !== null ? $actor->name : 'Former member',
                    'action' => Str::headline($activity->action),
                    'target' => $meta['document_name'] ?? $meta['name'] ?? 'Folder',
                    'time' => $activity->created_at?->diffForHumans() ?? '—',
                ];
            })->values(),
            'activityUrl' => null,
        ]);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1).' KB';
        }
        if ($bytes < 1073741824) {
            return round($bytes / 1048576, 1).' MB';
        }

        return round($bytes / 1073741824, 1).' GB';
    }

    /**
     * Tabs (URL-synced ?tab=): drafts, pending_review, pending_approval,
     * revision_required, approved, rejected, shared ("shared with us"), and
     * queue ("my queue": awaiting my review or approval). Legacy ?tab=owned
     * maps to drafts.
     */
    public function index(Request $request): View|string
    {
        $user = $request->user();
        $activeCommittee = CommitteeContext::current($request, $user);
        $tab = (string) $request->query('tab', DocumentStatus::Approved->value);
        if ($tab === 'owned') {
            $tab = DocumentStatus::Draft->value;
        }
        if (! in_array($tab, self::tabs(), true)) {
            $tab = DocumentStatus::Approved->value;
        }

        // Shared and queue tabs are cross-folder views; workflow status tabs
        // remain scoped to the selected canonical or personal location.
        $isUnfiled = $request->query('folder') === 'unfiled';
        $personalRoot = FolderService::personalRootFor($user);
        $currentFolder = in_array($tab, ['shared', 'queue'], true) && ! $isUnfiled
            ? null
            : ($isUnfiled ? null : $this->resolveCurrentFolder($request, $user, $activeCommittee));
        $folderScoped = $currentFolder !== null;
        $personalMode = $isUnfiled || $currentFolder?->isPersonal() === true;
        $isPersonalRoot = $currentFolder?->isPersonal() && $currentFolder->isRoot();

        $query = Document::visibleTo($user)->with(['uploader', 'shares.version', 'folder']);

        if ($isUnfiled) {
            $query = FolderService::unfiledPersonalDocuments($user)->with(['uploader', 'shares.version', 'folder']);
        } elseif ($personalMode && $currentFolder) {
            $query = FolderService::personalDocuments($user, $currentFolder, includeDescendants: $isPersonalRoot)
                ->with(['uploader', 'shares.version', 'folder']);
        } elseif ($tab === 'shared') {
            $query->where('committee_key', '!=', $activeCommittee)
                ->whereHas('shares', fn ($s) => $s->active()->where('committee_key', $activeCommittee));
        } elseif ($tab === 'queue') {
            $this->applyQueueScope($query, $user);
        } else {
            if ($folderScoped) {
                $query->where('folder_id', $currentFolder->id);
            }
            if (! $currentFolder?->isShared() && ! $currentFolder?->isPersonal()) {
                $query->where('committee_key', $activeCommittee);
            }
            if (! $personalMode) {
                $query->where('status', $tab);
            }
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

        $documents = $query->orderBy(...$this->sortOrder($request))->paginate($currentFolder && ! $currentFolder->isPersonal() ? 100 : 12)->withQueryString();

        // Eager-load details for the per-row modals.
        $documents->load(['activities.user', 'statusHistories.actor', 'uploader', 'versions.uploader', 'versions.approver', 'currentVersion', 'latestApprovedVersion']);

        $workflowReviewerIds = $documents->getCollection()
            ->map(fn (Document $document): int => (int) (DocumentWorkflow::workflowContext($document)['assigned_reviewer_id'] ?? 0))
            ->filter()
            ->unique()
            ->values();
        $workflowReviewers = User::query()->whereKey($workflowReviewerIds)->get()->keyBy('id');
        $committeeMemberReviewers = [];
        $eligibleApproverIdsByCommittee = [];
        foreach ($user->committeeKeys() as $committeeKey) {
            $committeeMemberReviewers[$committeeKey] = CommitteeWorkflowAuthorities::eligibleUsers($committeeKey, 'Member')
                ->map(fn (User $reviewer): array => ['id' => (int) $reviewer->id, 'name' => (string) $reviewer->name])
                ->all();
            $eligibleApproverIdsByCommittee[$committeeKey] = CommitteeWorkflowAuthorities::activeAuthorities($committeeKey, CommitteeWorkflowAuthority::STAGE_APPROVAL)
                ->filter(fn (CommitteeWorkflowAuthority $authority): bool => $authority->user !== null
                    && $authority->user->isMember()
                    && $authority->user->activeCommitteeAssignments->contains(fn (UserCommitteeAssignment $assignment): bool => $assignment->committee_key === $committeeKey
                        && $assignment->active
                        && strcasecmp(trim((string) $assignment->position), 'Facilitating Officer') === 0))
                ->map(fn (CommitteeWorkflowAuthority $authority): int => (int) $authority->user_id)
                ->values()
                ->all();
        }
        $reviewerOptionsByDocument = [];
        foreach ($documents->getCollection() as $document) {
            $reviewerOptionsByDocument[$document->id] = collect($committeeMemberReviewers[$document->committee_key] ?? [])
                ->reject(fn (array $reviewer): bool => in_array((int) $reviewer['id'], [(int) $document->uploaded_by, (int) $user->id], true))
                ->filter(fn (array $reviewer): bool => collect($eligibleApproverIdsByCommittee[$document->committee_key] ?? [])
                    ->contains(fn (int $approverId): bool => ! in_array($approverId, [
                        (int) $document->uploaded_by,
                        (int) $user->id,
                        (int) $reviewer['id'],
                    ], true)))
                ->values()
                ->all();
        }

        $copyFrom = null;
        if ($request->filled('copy_from')) {
            $copyFrom = Document::visibleTo($user)->find($request->query('copy_from'));
        }

        $folderRoot = $currentFolder ? (FolderAccess::path($currentFolder)[0] ?? null) : ($isUnfiled ? $personalRoot : null);
        if ($isPersonalRoot) {
            $folderRoot = $personalRoot;
        }
        $folderTree = $folderRoot ? FolderService::tree($folderRoot) : [];
        $folderIds = $currentFolder ? [$currentFolder->id] : [];
        $this->collectFolderIds($folderTree, $folderIds);
        if ($personalMode && $isPersonalRoot) {
            $folderIds = array_merge($folderIds, FolderService::descendants($currentFolder)->pluck('id')->all());
        }
        $folderCounts = $folderRoot?->isPersonal()
            ? FolderService::personalPlacementCounts($user, array_values(array_unique($folderIds)))
            : FolderService::documentCounts($user, array_values(array_unique($folderIds)));
        if ($currentFolder && ! $currentFolder->isPersonal()) {
            $childIds = $currentFolder->children()->whereNull('archived_at')->pluck('id')->all();
            $folderCounts += FolderService::documentCounts($user, $childIds);
        }
        $showArchived = $request->boolean('archived') && $currentFolder !== null && $user->can('manage', $currentFolder);

        return view('member.documents', [
            'documents' => $documents,
            'tab' => $tab,
            'tabs' => $this->tabsWithCounts($user, $activeCommittee, $personalMode ? null : $currentFolder, $personalMode ? false : $folderScoped),
            'showQueue' => $this->hasQueueAuthority($user),
            'workflowReviewers' => $workflowReviewers,
            'committeeMemberReviewers' => $reviewerOptionsByDocument,
            'typeKinds' => $this->typeKinds(),
            'otherCommittees' => $this->otherCommittees($user->committeeKeys()),
            'activeCommittee' => $activeCommittee,
            'committeeAbbr' => $this->committeeAbbr(),
            'copyFrom' => $copyFrom,
            'currentFolder' => $currentFolder,
            'folderRoot' => $folderRoot,
            'folderTree' => $folderTree,
            'folderRoots' => FolderAccess::rootsFor($user, $activeCommittee),
            'pinnedFolders' => UserPinnedFolder::query()->with('folder.parent')->where('user_id', $user->id)->latest('created_at')->get()
                ->pluck('folder')->filter(fn (Folder $folder): bool => FolderAccess::canView($user, $folder) && ! FolderAccess::hasArchivedAncestor($folder) && ! $folder->isArchived())->values(),
            'personalRoot' => $personalRoot,
            'folderCounts' => $folderCounts,
            'explorerFolders' => $currentFolder && ! $currentFolder->isPersonal()
                ? $currentFolder->children()->whereNull('archived_at')->orderBy('name')->get()
                : ($activeCommittee !== null && $tab === DocumentStatus::Approved->value ? FolderAccess::committeeRoot($activeCommittee)?->children()->whereNull('archived_at')->orderBy('name')->get() ?? collect() : collect()),
            'pinnedFolderIds' => UserPinnedFolder::query()->where('user_id', $user->id)->pluck('folder_id'),
            'childFolders' => $currentFolder ? $currentFolder->children()->whereNull('archived_at')->get() : collect(),
            'folderActivities' => $currentFolder
                ? $currentFolder->activities()->with('user')->limit(8)->get()
                : collect(),
            'archivedFolders' => $showArchived
                ? $currentFolder->children()->whereNotNull('archived_at')->orderBy('name')->get()
                : collect(),
            'showArchived' => $showArchived,
            'folderMoveTargets' => $currentFolder && ! $currentFolder->isRoot() && $user->can('manage', $currentFolder)
                ? FolderService::moveTargetsForFolder($user, $currentFolder)
                : [],
            'documentMoveTargets' => $folderScoped
                ? FolderService::moveTargetsForScope($user, $currentFolder)
                : [],
            'folderScoped' => $folderScoped,
            'personalMode' => $personalMode,
            'isUnfiled' => $isUnfiled,
            'personalPlacement' => $personalMode
                ? FolderPlacement::query()->where('user_id', $user->id)->whereIn('folder_id', array_values(array_unique($folderIds)))->get()->keyBy('document_id')
                : collect(),
        ])->fragmentIf($request->hasHeader('X-UIM-Fragment'), 'document-results');
    }

    /** @return array<int, string> */
    public static function tabs(): array
    {
        return [
            DocumentStatus::Draft->value,
            DocumentStatus::PendingReview->value,
            DocumentStatus::PendingApproval->value,
            DocumentStatus::RevisionRequired->value,
            DocumentStatus::Approved->value,
            DocumentStatus::Rejected->value,
            'shared',
            'queue',
        ];
    }

    /** @return array<string, int> tab => count badge */
    protected function tabsWithCounts($user, ?string $activeCommittee, ?Folder $currentFolder = null, bool $folderScoped = false): array
    {
        $counts = [];
        foreach ([DocumentStatus::Draft, DocumentStatus::PendingReview, DocumentStatus::PendingApproval, DocumentStatus::RevisionRequired, DocumentStatus::Approved, DocumentStatus::Rejected] as $status) {
            $query = Document::visibleTo($user)->where('status', $status->value);
            if ($folderScoped && $currentFolder) {
                $query->where('folder_id', $currentFolder->id);
            }
            if (! $currentFolder?->isShared() && ! $currentFolder?->isPersonal()) {
                $query->where('committee_key', $activeCommittee);
            }
            $counts[$status->value] = $query->count();
        }
        $counts['shared'] = Document::visibleTo($user)
            ->where('committee_key', '!=', $activeCommittee)
            ->whereHas('shares', fn ($s) => $s->where('committee_key', $activeCommittee))
            ->count();
        $counts['queue'] = Document::visibleTo($user)->tap(fn ($q) => $this->applyQueueScope($q, $user))->count();

        return $counts;
    }

    protected function hasQueueAuthority($user): bool
    {
        if (! $user->isMember() || $user->committeeKeys() === []) {
            return false;
        }

        foreach ($user->committeeKeys() as $committeeKey) {
            if (CommitteeWorkflowAuthorities::eligibleUsers($committeeKey, 'Project Head')->isNotEmpty()
                || CommitteeWorkflowAuthorities::eligibleUsers($committeeKey, 'Facilitating Officer')->isNotEmpty()
                || CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($user, $committeeKey)) {
                return true;
            }
        }

        return false;
    }

    protected function applyQueueScope($query, $user): void
    {
        $reviewable = [];
        $approvable = [];
        $memberReviewable = [];
        foreach ($user->committeeKeys() as $committeeKey) {
            if (CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committeeKey)) {
                $reviewable[] = $committeeKey;
            }
            if (CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($user, $committeeKey)) {
                $memberReviewable[] = $committeeKey;
            }
            if (CommitteeWorkflowAuthorities::isEligibleApprover($user, $committeeKey)) {
                $approvable[] = $committeeKey;
            }
        }

        $query->where('uploaded_by', '!=', $user->id)->where(function ($w) use ($reviewable, $memberReviewable, $approvable, $user): void {
            $matched = false;
            if ($reviewable !== []) {
                $w->where(function ($r) use ($reviewable): void {
                    $r->where('status', DocumentStatus::PendingReview->value)
                        ->whereIn('committee_key', $reviewable)
                        ->whereDoesntHave('statusHistories', fn ($history) => $history->where('meta->workflow', DocumentWorkflow::THREE_STAGE_WORKFLOW));
                });
                $matched = true;
            }
            if ($memberReviewable !== []) {
                $w->when($matched, fn ($q) => $q->orWhere(function ($r) use ($memberReviewable, $user): void {
                    $r->where('status', DocumentStatus::PendingReview->value)
                        ->whereIn('committee_key', $memberReviewable)
                        ->whereHas('statusHistories', fn ($history) => $history
                            ->where('to_status', DocumentStatus::PendingReview->value)
                            ->where('meta->workflow', DocumentWorkflow::THREE_STAGE_WORKFLOW)
                            ->where('meta->assigned_reviewer_id', (int) $user->id));
                }), fn ($q) => $q->where(function ($r) use ($memberReviewable, $user): void {
                    $r->where('status', DocumentStatus::PendingReview->value)
                        ->whereIn('committee_key', $memberReviewable)
                        ->whereHas('statusHistories', fn ($history) => $history
                            ->where('to_status', DocumentStatus::PendingReview->value)
                            ->where('meta->workflow', DocumentWorkflow::THREE_STAGE_WORKFLOW)
                            ->where('meta->assigned_reviewer_id', (int) $user->id));
                }));
                $matched = true;
            }
            if ($approvable !== []) {
                $w->when($matched, fn ($q) => $q->orWhere(function ($r) use ($approvable, $user): void {
                    $r->where('status', DocumentStatus::PendingApproval->value)
                        ->whereIn('committee_key', $approvable)
                        ->whereDoesntHave('statusHistories', fn ($history) => $history
                            ->where('meta->workflow', DocumentWorkflow::THREE_STAGE_WORKFLOW)
                            ->where(function ($actors) use ($user): void {
                                $actors->where('meta->submitted_by', (int) $user->id)
                                    ->orWhere('meta->assigned_reviewer_id', (int) $user->id);
                            }));
                }), fn ($q) => $q->where(function ($r) use ($approvable, $user): void {
                    $r->where('status', DocumentStatus::PendingApproval->value)
                        ->whereIn('committee_key', $approvable)
                        ->whereDoesntHave('statusHistories', fn ($history) => $history
                            ->where('meta->workflow', DocumentWorkflow::THREE_STAGE_WORKFLOW)
                            ->where(function ($actors) use ($user): void {
                                $actors->where('meta->submitted_by', (int) $user->id)
                                    ->orWhere('meta->assigned_reviewer_id', (int) $user->id);
                            }));
                }));
            }
            if (! $matched && $approvable === []) {
                $w->whereRaw('1 = 0');
            }
        });
    }

    /** Upload into the member's own committee (key from assignment, never input). */
    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $user = $request->user();
        $committeeKey = CommitteeContext::current($request, $user);
        $this->authorize('upload', [Document::class, $committeeKey]);
        $folder = $this->resolveUploadFolder($request, $user, $committeeKey);

        // New draft from a rejected document: fresh file bytes are required,
        // so the copy keeps metadata plus an audit link to the original.
        // Approval is never silently carried to the changed file.
        $original = null;
        $copyFromId = $request->input('copy_from');
        if ($copyFromId !== null && $copyFromId !== '') {
            $original = Document::visibleTo($user)->findOrFail((int) $copyFromId);
            $this->authorize('copyFromRejected', $original);
            abort_unless($original->committee_key === $committeeKey, 422, 'Copies stay in the same committee.');
        }

        DocumentWorkflow::uploadDraft($user, $committeeKey, $request->file('file'), $request->validated(), $folder, $original);

        if ($original !== null) {
            return redirect()->route('member.documents', array_filter([
                'tab' => DocumentStatus::Draft->value,
                'folder' => $folder?->id,
            ]))->with('status', 'New draft created from the rejected document.');
        }

        return redirect()->route('member.documents', array_filter([
            'tab' => DocumentStatus::Draft->value,
            'folder' => $folder?->id,
        ]))->with('status', 'Document uploaded as a draft.');
    }

    /**
     * Run one workflow transition. Invalid transitions surface as toast
     * errors (back with $errors), never a 500.
     */
    public function transition(TransitionDocumentRequest $request, int $document): RedirectResponse
    {
        $user = $request->user();
        $doc = Document::visibleTo($user)->findOrFail($document);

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

        $workflowMeta = [];
        if (! $isOverride && $user->isMember() && $to === DocumentStatus::PendingReview
            && in_array($from, [DocumentStatus::Draft, DocumentStatus::RevisionRequired], true)) {
            $assignment = $request->validate(['assigned_reviewer_id' => ['required', 'integer']]);
            $workflowMeta = ['assigned_reviewer_id' => (int) $assignment['assigned_reviewer_id']];
        }

        try {
            if ($isOverride) {
                DocumentWorkflow::override($user, $doc, $to, (string) $request->feedbackText());
            } else {
                DocumentWorkflow::transition($user, $doc, $to, $request->feedbackText(), false, $workflowMeta);
            }
        } catch (DocumentTransitionException $e) {
            return back()->withErrors(['workflow' => $e->getMessage()]);
        }

        return back()->with('status', 'Document moved to '.$to->label().'.');
    }

    public function download(Request $request, int $document): StreamedResponse
    {
        // Scoped lookup: documents the member must not know exist read as 404.
        $doc = Document::visibleTo($request->user())->findOrFail($document);
        $this->authorize('download', $doc);

        /** @var DocumentVersion|null $version */
        $version = DocumentVersions::downloadVersionFor($doc, $request->user());
        abort_unless($version !== null, 404);

        return $this->streamVersion($request, $doc, $version);
    }

    public function downloadVersion(Request $request, int $document, int $version): StreamedResponse
    {
        $doc = Document::visibleTo($request->user())->findOrFail($document);
        $record = $doc->versions()->findOrFail($version);
        /** @var DocumentVersion $record */
        $this->authorize('viewVersion', [$doc, $record]);

        return $this->streamVersion($request, $doc, $record, DocumentActivity::VERSION_DOWNLOADED);
    }

    /**
     * Upload a controlled revision. The old approved binary remains intact;
     * the new version starts as a draft and must be submitted explicitly.
     */
    public function revision(RevisionDocumentRequest $request, int $document): RedirectResponse
    {
        $user = $request->user();
        $doc = Document::visibleTo($user)->findOrFail($document);
        $this->authorize('revise', $doc);

        $updated = DocumentVersions::createRevision(
            $user,
            $doc,
            $request->file('file'),
            $request->validated('revision_note'),
        );

        return redirect()->route('member.documents', array_filter([
            'tab' => DocumentStatus::Draft->value,
            'folder' => $updated->folder_id,
        ]))->with('status', 'Revision uploaded as a new draft. Submit it for review when ready.');
    }

    public function update(UpdateDocumentRequest $request, int $document): RedirectResponse
    {
        $doc = Document::visibleTo($request->user())->findOrFail($document);
        $this->authorize('update', $doc);

        $doc->update($request->only(['title', 'description']));

        return back()->with('status', 'Document details saved.');
    }

    public function destroy(Request $request, int $document): RedirectResponse
    {
        $doc = Document::visibleTo($request->user())->findOrFail($document);
        $this->authorize('delete', $doc);

        $data = $request->validate(['archive_reason' => ['nullable', 'string', 'max:500']]);
        app(ProtectedAction::class)->run(
            $request, $doc, 'delete', SecurityAuditAction::DocumentArchived,
            fn (Document $locked): array => ['archived' => $locked->trashed()],
            fn ($actor, Document $locked) => DocumentVersions::archive($actor, $locked, $data['archive_reason'] ?? null),
            fn (): array => ['archived' => true],
        );

        return redirect()->route('member.documents')->with('status', 'Document archived. An administrator can restore it without regranting revoked access.');
    }

    /** Stream a specific immutable version with safe headers. No direct URLs ever. */
    protected function streamVersion(Request $request, Document $doc, DocumentVersion $version, string $action = DocumentActivity::DOWNLOADED): StreamedResponse
    {
        abort_unless((int) $version->document_id === (int) $doc->id, 404);
        abort_unless(Storage::disk('documents')->exists($version->stored_path), 404);

        DocumentActivity::create([
            'document_id' => $doc->id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'meta' => ['version_number' => $version->version_number, 'document_version_id' => $version->id],
        ]);

        $safe = Str::ascii($version->original_name);
        $safe = str_replace(['"', "\r", "\n"], '', $safe);
        $safe = $safe !== '' ? $safe : 'document-'.$doc->id.'-v'.$version->version_number;

        return Storage::disk('documents')->download($version->stored_path, $safe, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function resolveCurrentFolder(Request $request, $user, ?string $activeCommittee): ?Folder
    {
        if ($request->query('folder') === 'home') {
            return $activeCommittee !== null ? FolderAccess::committeeRoot($activeCommittee) : null;
        }

        if (in_array($request->query('folder'), ['all', 'unfiled'], true)) {
            return null;
        }

        if ($request->query('folder') === 'personal') {
            return FolderService::personalRootFor($user);
        }

        if ($request->query('folder') === null) {
            return $activeCommittee !== null ? FolderAccess::committeeRoot($activeCommittee) : null;
        }

        if ($request->filled('folder')) {
            $folderQuery = Folder::query()->with('parent');
            $folderQuery->where(function ($query) use ($user): void {
                $query->where('scope', '!=', Folder::SCOPE_PERSONAL)
                    ->orWhere(fn ($personal) => $personal->where('scope', Folder::SCOPE_PERSONAL)->where('owner_id', $user->id));
            });
            $folder = $folderQuery->find($request->integer('folder'));
            abort_unless($folder !== null && FolderAccess::canView($user, $folder), 404);
            if ($folder->isCommittee()) {
                abort_unless($activeCommittee !== null && $folder->committee_key === $activeCommittee, 404);
            }

            return $folder;
        }

        if ($activeCommittee !== null) {
            return FolderAccess::committeeRoot($activeCommittee);
        }

        $shared = FolderAccess::sharedRoot();

        return $shared !== null && FolderAccess::canView($user, $shared) ? $shared : null;
    }

    private function resolveUploadFolder(Request $request, $user, ?string $committeeKey): ?Folder
    {
        if ($request->filled('folder_id')) {
            $folder = Folder::find($request->integer('folder_id'));
            abort_unless($folder !== null && FolderAccess::canView($user, $folder), 404);
            if ($folder->isCommittee()) {
                abort_unless($folder->committee_key === $committeeKey, 422, 'The destination folder belongs to another committee.');
            }
            $this->authorize('acceptDocument', $folder);

            return $folder;
        }

        return $committeeKey !== null ? FolderAccess::committeeRoot($committeeKey) : null;
    }

    /** @param array<int, array{folder: Folder, children: array<int, mixed>}> $tree */
    private function collectFolderIds(array $tree, array &$ids): void
    {
        foreach ($tree as $node) {
            $ids[] = $node['folder']->id;
            $this->collectFolderIds($node['children'], $ids);
        }
    }

    protected function otherCommittees(array $own): array
    {
        return collect(UimContent::operationalCommitteeOptions())
            ->reject(fn ($label, $key) => in_array($key, $own, true))
            ->all();
    }

    protected function typeKinds(): array
    {
        return [
            'pdf' => 'PDF',
            'word' => 'Word',
            'sheet' => 'Spreadsheet',
            'slides' => 'Slides',
            'text' => 'Text',
            'image' => 'Image',
            'zip' => 'Archive',
        ];
    }

    protected function kindExtensions(): array
    {
        return [
            'pdf' => ['pdf'],
            'word' => ['doc', 'docx'],
            'sheet' => ['xls', 'xlsx', 'csv'],
            'slides' => ['ppt', 'pptx'],
            'text' => ['txt'],
            'image' => ['png', 'jpg', 'jpeg', 'webp'],
            'zip' => ['zip'],
        ];
    }

    /** Allowlisted listing sort (column + direction only, default newest first). */
    protected function sortOrder(Request $request): array
    {
        $columns = ['title' => 'title', 'size' => 'size', 'date' => 'created_at', 'created_at' => 'created_at'];
        $column = $columns[$request->query('sort', 'created_at')] ?? 'created_at';
        $direction = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        return [$column, $direction];
    }

    protected function committeeAbbr(): array
    {
        return CommitteeRegistry::abbrMap();
    }
}
