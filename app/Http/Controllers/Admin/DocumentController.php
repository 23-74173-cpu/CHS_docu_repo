<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Member\DocumentController as MemberDocumentController;
use App\Http\Requests\Document\AdminSendRequest;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentShare;
use App\Models\User;
use App\Notifications\AdminSendReceived;
use App\Services\DocumentRequests;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function index(Request $request): View
    {
        $this->authorize('manageMembers', User::class);

        $query = Document::with(['uploader', 'shares']);

        if ($request->filled('committee')) {
            $query->where('committee_key', $request->query('committee'));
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
        $documents->load(['activities.user', 'uploader']);

        return view('admin.documents', [
            'documents' => $documents,
            'committees' => $this->committeeOptions(),
            // Keep the filter bounded; the UI is not an unbounded directory.
            'uploaders' => User::orderBy('name')->limit(100)->get(['id', 'name']),
            'typeKinds' => $this->typeKinds(),
            'otherCommittees' => $this->committeeOptions(),
        ]);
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

    public function update(UpdateDocumentRequest $request, int $document): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('update', $doc);

        $doc->update($request->only(['title', 'description']));
        // Restricted flag is admin-only; member updates whitelist it away.
        $doc->restricted = $request->boolean('restricted');
        $doc->save();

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

    /** Admin Send: works for any document, including restricted ones. */
    public function share(AdminSendRequest $request, int $document): RedirectResponse
    {
        $doc = Document::findOrFail($document);
        $this->authorize('share', $doc);

        $expiresAt = $request->boolean('no_expiry')
            ? null
            : ($request->date('expires_at') ?? DocumentRequests::defaultExpiry());

        $targets = collect($request->input('committees'))
            ->reject(fn ($key) => $key === $doc->committee_key)
            ->filter(fn ($key) => UimContent::isKnownCommitteeKey($key))
            ->unique();

        foreach ($targets as $key) {
            DocumentRequests::grantShare($doc, $key, $request->user()->id, [
                'note' => $request->input('note'),
                'source' => DocumentShare::SOURCE_ADMIN,
                'expires_at' => $expiresAt,
            ]);
            DocumentActivity::create([
                'document_id' => $doc->id,
                'user_id' => $request->user()->id,
                'action' => DocumentActivity::SHARED,
                'meta' => ['to' => $key, 'note' => $request->input('note')],
            ]);
            DocumentRequests::notifyCommittee($key, new AdminSendReceived(1));
        }

        return back()->with('status', $targets->isEmpty() ? 'Nothing new to share.' : 'Document sent to '.$targets->count().' committee(s).');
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
        try {
            $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];
        } catch (\Throwable) {
            return [];
        }

        return collect($committees)->mapWithKeys(fn ($c) => [$c['id'] => ($c['abbr'] ?? $c['id']).' — '.$c['name']])->all();
    }
}
