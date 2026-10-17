<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentStatus;
use App\Exceptions\DocumentTransitionException;
use App\Http\Controllers\Member\DocumentController as MemberDocumentController;
use App\Http\Requests\Document\AdminSendRequest;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\TransitionDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentShare;
use App\Models\User;
use App\Notifications\AdminSendReceived;
use App\Services\DocumentRequests;
use App\Services\DocumentWorkflow;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

        $query = Document::with(['uploader', 'shares.recipient']);

        if ($request->filled('committee')) {
            $query->where('committee_key', $request->query('committee'));
        }

        if ($request->filled('status') && in_array($request->query('status'), DocumentStatus::values(), true)) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('uploader')) {
            $query->where('uploaded_by', $request->query('uploader'));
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
        $documents->load(['activities.user', 'statusHistories.actor', 'uploader']);

        return view('admin.documents', [
            'documents' => $documents,
            'committees' => $this->committeeOptions(),
            'statuses' => DocumentStatus::values(),
            // Keep the filter bounded; the UI is not an unbounded directory.
            'uploaders' => User::orderBy('name')->limit(100)->get(['id', 'name']),
            'typeKinds' => $this->typeKinds(),
            'otherCommittees' => $this->committeeOptions(),
            'executives' => User::query()->where('role', User::ROLE_ADMIN)->where('admin_role', User::ADMIN_ROLE_EXECUTIVE)->orderBy('name')->get(['id', 'name', 'admin_position']),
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

        $file = $request->file('file');
        $stored = $file->storeAs('', (string) Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'documents');

        $document = Document::create([
            'committee_key' => $data['committee_key'],
            'uploaded_by' => $request->user()->id,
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
            'user_id' => $request->user()->id,
            'action' => DocumentActivity::UPLOADED,
            'meta' => ['title' => $document->title, 'size' => $document->size],
        ]);

        return redirect()->route('admin.documents')->with('status', 'Document uploaded.');
    }

    public function download(Request $request, int $document): StreamedResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('view', $doc);

        return $this->stream($request, $doc);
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

        DocumentActivity::create([
            'document_id' => $doc->id,
            'user_id' => $request->user()->id,
            'action' => DocumentActivity::DELETED,
            'meta' => ['title' => $doc->title],
        ]);
        Storage::disk('documents')->delete($doc->stored_path);
        $doc->delete();

        return redirect()->route('admin.documents')->with('status', 'Document deleted.');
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

        $doc->shares()->where('committee_key', $committee)->firstOrFail()->delete();

        DocumentActivity::create([
            'document_id' => $doc->id,
            'user_id' => $request->user()->id,
            'action' => DocumentActivity::UNSHARED,
            'meta' => ['from' => $committee],
        ]);

        return back()->with('status', 'Share revoked.');
    }

    public function revokeUser(Request $request, int $document, User $user): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('revoke', $doc);

        $doc->shares()->where('recipient_user_id', $user->id)->firstOrFail()->delete();

        DocumentActivity::create([
            'document_id' => $doc->id,
            'user_id' => $request->user()->id,
            'action' => DocumentActivity::UNSHARED,
            'meta' => ['to_user_id' => $user->id, 'to_name' => $user->name],
        ]);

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
        $share->expires_at = $request->boolean('no_expiry') ? null : ($data['expires_at'] ?? DocumentRequests::defaultExpiry());
        $share->save();

        return back()->with('status', 'Share expiry updated.');
    }

    private function committeeOptions(): array
    {
        return UimContent::operationalCommitteeOptions();
    }
}
