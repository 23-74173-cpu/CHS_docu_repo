<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Document\ShareDocumentRequest;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /** Tabs: owned ("my committee") vs shared ("shared with us"). */
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'shared' ? 'shared' : 'owned';

        $query = Document::visibleTo($user)->with(['uploader', 'shares']);

        if ($tab === 'owned') {
            $query->where('committee_key', $user->committee_key);
        } else {
            $query->where('committee_key', '!=', $user->committee_key)
                ->whereHas('shares', fn ($s) => $s->where('committee_key', $user->committee_key));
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
        $documents->load(['activities.user', 'uploader']);

        return view('member.documents', [
            'documents' => $documents,
            'tab' => $tab,
            'typeKinds' => $this->typeKinds(),
            'otherCommittees' => $this->otherCommittees($user->committee_key),
            'committeeAbbr' => $this->committeeAbbr(),
        ]);
    }

    /** Upload into the member's own committee (key from assignment, never input). */
    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('upload', [Document::class, $user->committee_key]);

        $file = $request->file('file');
        $stored = $file->storeAs('', (string) Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'documents');

        $document = Document::create([
            'committee_key' => $user->committee_key,
            'uploaded_by' => $user->id,
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'stored_path' => $stored,
            'mime_type' => (string) $file->getMimeType(),
            'size' => $file->getSize(),
            'hash' => hash_file('sha256', Storage::disk('documents')->path($stored)),
        ]);

        DocumentActivity::create([
            'document_id' => $document->id,
            'user_id' => $user->id,
            'action' => DocumentActivity::UPLOADED,
            'meta' => ['title' => $document->title, 'size' => $document->size],
        ]);

        return redirect()->route('member.documents')->with('status', 'Document uploaded to your committee.');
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
        $doc->delete();

        return redirect()->route('member.documents')->with('status', 'Document deleted.');
    }

    public function share(ShareDocumentRequest $request, int $document): RedirectResponse
    {
        $doc = Document::visibleTo($request->user())->findOrFail($document);
        $this->authorize('share', $doc);

        $targets = collect($request->input('committees'))
            ->reject(fn ($key) => $key === $doc->committee_key)
            ->filter(fn ($key) => UimContent::isKnownCommitteeKey($key))
            ->unique()
            ->reject(fn ($key) => $doc->shares()->where('committee_key', $key)->exists());

        foreach ($targets as $key) {
            $doc->shares()->create([
                'committee_key' => $key,
                'shared_by' => $request->user()->id,
                'note' => $request->input('note'),
            ]);
            DocumentActivity::create([
                'document_id' => $doc->id,
                'user_id' => $request->user()->id,
                'action' => DocumentActivity::SHARED,
                'meta' => ['to' => $key, 'note' => $request->input('note')],
            ]);
        }

        return back()->with('status', $targets->isEmpty() ? 'Nothing new to share.' : 'Document shared with '.$targets->count().' committee(s).');
    }

    public function revoke(Request $request, int $document, string $committee): RedirectResponse
    {
        $doc = Document::visibleTo($request->user())->findOrFail($document);
        $this->authorize('revoke', $doc);

        $share = $doc->shares()->where('committee_key', $committee)->firstOrFail();
        $share->delete();

        DocumentActivity::create([
            'document_id' => $doc->id,
            'user_id' => $request->user()->id,
            'action' => DocumentActivity::UNSHARED,
            'meta' => ['from' => $committee],
        ]);

        return back()->with('status', 'Share revoked.');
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

    protected function otherCommittees(?string $own): array
    {
        try {
            $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];
        } catch (\Throwable) {
            return [];
        }

        return collect($committees)
            ->reject(fn ($c) => ($c['id'] ?? null) === $own)
            ->mapWithKeys(fn ($c) => [$c['id'] => ($c['abbr'] ?? $c['id']).' — '.$c['name']])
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
        try {
            $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];
        } catch (\Throwable) {
            return [];
        }

        return collect($committees)->mapWithKeys(fn ($c) => [$c['id'] => ($c['abbr'] ?? $c['id'])])->all();
    }
}
