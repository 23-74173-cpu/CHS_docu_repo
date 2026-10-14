<?php

namespace App\Http\Controllers\Member;

use App\Enums\DocumentStatus;
use App\Exceptions\DocumentTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\TransitionDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Services\CommitteeContext;
use App\Services\CommitteeWorkflowAuthorities;
use App\Services\DocumentWorkflow;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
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

        $query = Document::visibleTo($user)->with(['uploader', 'shares']);

        if ($tab === 'shared') {
            $query->where('committee_key', '!=', $activeCommittee)
                ->whereHas('shares', fn ($s) => $s->where('committee_key', $activeCommittee));
        } elseif ($tab === 'queue') {
            $this->applyQueueScope($query, $user);
        } else {
            $query->where('committee_key', $activeCommittee)->where('status', $tab);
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

        $documents = $query->orderBy(...$this->sortOrder($request))->paginate(12)->withQueryString();

        // Eager-load details for the per-row modals.
        $documents->load(['activities.user', 'statusHistories.actor', 'uploader']);

        $copyFrom = null;
        if ($request->filled('copy_from')) {
            $copyFrom = Document::visibleTo($user)->find($request->query('copy_from'));
        }

        return view('member.documents', [
            'documents' => $documents,
            'tab' => $tab,
            'tabs' => $this->tabsWithCounts($user, $activeCommittee),
            'showQueue' => $this->hasQueueAuthority($user),
            'typeKinds' => $this->typeKinds(),
            'otherCommittees' => $this->otherCommittees($user->committeeKeys()),
            'activeCommittee' => $activeCommittee,
            'committeeAbbr' => $this->committeeAbbr(),
            'copyFrom' => $copyFrom,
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
    protected function tabsWithCounts($user, ?string $activeCommittee): array
    {
        $counts = [];
        foreach ([DocumentStatus::Draft, DocumentStatus::PendingReview, DocumentStatus::PendingApproval, DocumentStatus::RevisionRequired, DocumentStatus::Approved, DocumentStatus::Rejected] as $status) {
            $counts[$status->value] = Document::visibleTo($user)
                ->where('committee_key', $activeCommittee)
                ->where('status', $status->value)
                ->count();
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
                || CommitteeWorkflowAuthorities::eligibleUsers($committeeKey, 'Facilitating Officer')->isNotEmpty()) {
                return true;
            }
        }

        return false;
    }

    protected function applyQueueScope($query, $user): void
    {
        $reviewable = [];
        $approvable = [];
        foreach ($user->committeeKeys() as $committeeKey) {
            if (CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committeeKey)) {
                $reviewable[] = $committeeKey;
            }
            if (CommitteeWorkflowAuthorities::isEligibleApprover($user, $committeeKey)) {
                $approvable[] = $committeeKey;
            }
        }

        $query->where('uploaded_by', '!=', $user->id)->where(function ($w) use ($reviewable, $approvable): void {
            $matched = false;
            if ($reviewable !== []) {
                $w->where(function ($r) use ($reviewable): void {
                    $r->where('status', DocumentStatus::PendingReview->value)->whereIn('committee_key', $reviewable);
                });
                $matched = true;
            }
            if ($approvable !== []) {
                $w->when($matched, fn ($q) => $q->orWhere(function ($r) use ($approvable): void {
                    $r->where('status', DocumentStatus::PendingApproval->value)->whereIn('committee_key', $approvable);
                }), fn ($q) => $q->where(function ($r) use ($approvable): void {
                    $r->where('status', DocumentStatus::PendingApproval->value)->whereIn('committee_key', $approvable);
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

        $file = $request->file('file');
        $stored = $file->storeAs('', (string) Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'documents');

        $document = Document::create([
            'committee_key' => $committeeKey,
            'uploaded_by' => $user->id,
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'stored_path' => $stored,
            'mime_type' => (string) $file->getMimeType(),
            'size' => $file->getSize(),
            'hash' => hash_file('sha256', $file->getRealPath()),
        ]);

        DocumentActivity::create([
            'document_id' => $document->id,
            'user_id' => $user->id,
            'action' => DocumentActivity::UPLOADED,
            'meta' => ['title' => $document->title, 'size' => $document->size],
        ]);

        // New draft from a rejected document: fresh file bytes are required,
        // so the copy keeps metadata plus an audit link to the original.
        // Approval is never silently carried to the changed file.
        $copyFromId = $request->input('copy_from');
        if ($copyFromId !== null && $copyFromId !== '') {
            $original = Document::visibleTo($user)->findOrFail((int) $copyFromId);
            $this->authorize('copyFromRejected', $original);
            abort_unless($original->committee_key === $document->committee_key, 422, 'Copies stay in the same committee.');
            DocumentWorkflow::recordCopy($user, $document, $original);

            return redirect()->route('member.documents', ['tab' => DocumentStatus::Draft->value])->with('status', 'New draft created from the rejected document.');
        }

        return redirect()->route('member.documents', ['tab' => DocumentStatus::Draft->value])->with('status', 'Document uploaded as a draft.');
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

    public function download(Request $request, int $document): StreamedResponse
    {
        // Scoped lookup: documents the member must not know exist read as 404.
        $doc = Document::visibleTo($request->user())->findOrFail($document);
        $this->authorize('view', $doc);

        return $this->stream($request, $doc);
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

        DocumentActivity::create([
            'document_id' => $doc->id,
            'user_id' => $request->user()->id,
            'action' => DocumentActivity::DELETED,
            'meta' => ['title' => $doc->title],
        ]);
        Storage::disk('documents')->delete($doc->stored_path);
        $doc->delete();

        return redirect()->route('member.documents')->with('status', 'Document deleted.');
    }

    /** Stream the file with safe headers. No direct URLs ever. */
    protected function stream(Request $request, Document $doc): StreamedResponse
    {
        abort_unless(Storage::disk('documents')->exists($doc->stored_path), 404);

        DocumentActivity::create([
            'document_id' => $doc->id,
            'user_id' => $request->user()->id,
            'action' => DocumentActivity::DOWNLOADED,
        ]);

        $safe = Str::ascii($doc->original_name);
        $safe = str_replace(['"', "\r", "\n"], '', $safe);
        $safe = $safe !== '' ? $safe : 'document-'.$doc->id;

        return Storage::disk('documents')->download($doc->stored_path, $safe, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
        return collect(config('committees.operational', []))->mapWithKeys(fn (array $committee, string $key): array => [$key => $committee['abbr']])->all();
    }
}
