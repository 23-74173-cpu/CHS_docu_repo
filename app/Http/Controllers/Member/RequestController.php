<?php

namespace App\Http\Controllers\Member;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Request\AcknowledgeDocumentRequest;
use App\Http\Requests\Request\CommentDocumentRequest;
use App\Http\Requests\Request\DecideAccessRequest;
use App\Http\Requests\Request\ManageRequestGrant;
use App\Http\Requests\Request\StoreAccessRequest;
use App\Http\Requests\Request\StoreOfferRequest;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Services\CommitteeContext;
use App\Services\CommitteeRegistry;
use App\Services\DocumentRequests;
use App\Services\ProtectedDocumentShares;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class RequestController extends Controller
{
    /** Tabs: incoming / outgoing / offers, with filters. */
    public function index(Request $request): View|string
    {
        $user = $request->user();
        CommitteeContext::current($request, $user);
        $keys = $user->committeeKeys();
        $tab = in_array($request->query('tab'), ['incoming', 'outgoing', 'offers'], true)
            ? $request->query('tab') : 'incoming';

        $query = DocumentRequest::visibleTo($user)->with('creator');
        if ($request->boolean('overdue')) {
            $query->overdue();
        }

        if ($tab === 'incoming') {
            $query->whereIn('to_committee_key', $keys)->where('kind', DocumentRequest::KIND_REQUEST);
        } elseif ($tab === 'outgoing') {
            $query->whereIn('from_committee_key', $keys)->where('kind', DocumentRequest::KIND_REQUEST);
        } else {
            $query->where('kind', DocumentRequest::KIND_OFFER);
        }

        $statuses = [DocumentRequest::STATUS_PENDING, DocumentRequest::STATUS_APPROVED, DocumentRequest::STATUS_DECLINED, DocumentRequest::STATUS_CANCELLED];
        if ($request->filled('status') && in_array($request->query('status'), $statuses, true)) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('committee') && UimContent::isKnownCommitteeKey($request->query('committee'))) {
            $query->where(function ($w) use ($request) {
                $w->where('from_committee_key', $request->query('committee'))
                    ->orWhere('to_committee_key', $request->query('committee'));
            });
        }

        if ($request->filled('q')) {
            $q = '%'.str_replace(['%', '_'], '', (string) $request->query('q')).'%';
            $query->where(fn ($w) => $w->where('subject', 'like', $q)->orWhere('reference_no', 'like', $q));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->query('date_to'));
        }

        if ($request->boolean('mine')) {
            $query->where('created_by', $user->id);
        }

        $requests = $query->orderBy(...$this->sortOrder($request))->paginate(10)->withQueryString();
        DocumentRequests::loadHistory($requests);

        return view('member.requests', [
            'requests' => $requests,
            'tab' => $tab,
            'statuses' => $statuses,
            'committees' => $this->committeeOptions($user->committeeKeys()),
            'requestTypes' => collect($this->committeeOptions($user->committeeKeys()))
                ->mapWithKeys(fn ($label, $key): array => [$key => UimContent::requestTypeOptions($key)])
                ->all(),
            'committeeAbbr' => $this->committeeAbbr(),
            'knownDocuments' => DocumentRequests::knownTargets($user, CommitteeContext::current($request, $user))->orderBy('title')->limit(100)->get(['id', 'title', 'committee_key']),
        ])->fragmentIf($request->hasHeader('X-UIM-Fragment'), 'request-results');
    }

    public function show(Request $request, int $docRequest): View
    {
        $user = $request->user();
        $record = DocumentRequest::visibleTo($user)
            ->with(['creator', 'decider', 'shares.document'])
            ->findOrFail($docRequest);
        $this->authorize('view', $record);

        DocumentRequests::loadHistory(new LengthAwarePaginator(collect([$record]), 1, 1, 1));

        $ownDocs = Document::visibleTo($user)->whereIn('committee_key', $user->committeeKeys())
            ->where('restricted', false)->where('status', DocumentStatus::Approved->value)
            ->orderBy('title')->limit(200)->get(['id', 'title']);

        return view('requests.show', [
            'request' => $record,
            'prefix' => 'member',
            'canDecide' => $user->can('decide', $record),
            'approveDocs' => $ownDocs,
            'committeeAbbr' => CommitteeRegistry::abbrMap(),
        ]);
    }

    /** File an access request from the member's own committee. */
    public function store(StoreAccessRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('createRequest', DocumentRequest::class);

        DocumentRequests::createRequest($user, $request->only([
            'to_committee_key', 'type', 'requested_item', 'subject', 'purpose', 'reference_no', 'due_at', 'requested_document_id',
        ]));

        return redirect()->route('member.requests')->with('status', 'Request sent.');
    }

    /** Offer one of your own committee's documents to another committee. */
    public function storeOffer(StoreOfferRequest $request, int $document): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('createOffer', DocumentRequest::class);

        $doc = Document::visibleTo($user)->findOrFail($document);
        abort_unless($user->belongsToCommittee($doc->committee_key), 403);
        abort_if($doc->restricted, 403, 'Restricted documents cannot be offered.');

        DocumentRequests::createOffer($user, $doc, $request->only([
            'to_committee_key', 'subject', 'note', 'reference_no',
        ]));

        return redirect()->route('member.requests')->with('status', 'Offer sent.');
    }

    public function decide(DecideAccessRequest $request, int $docRequest): RedirectResponse
    {
        $user = $request->user();
        $req = DocumentRequest::visibleTo($user)->findOrFail($docRequest);
        $this->authorize('decide', $req);

        $decision = $request->input('decision');
        $note = $request->input('response_note');

        if ($decision === 'approve' && ! $req->isOffer()) {
            $decided = DocumentRequests::approve($user, $req, $request->input('document_ids', []), $note);

            if (($decided->alreadySharedCount ?? 0) > 0) {
                return back()->with('status', 'Request approved. The recipient already had active access, so no duplicate grant was created.');
            }

            return back()->with('status', 'Request approved and documents shared.');
        }

        if ($decision === 'accept' && $req->isOffer()) {
            $decided = DocumentRequests::acceptOffer($user, $req, $note);

            if (($decided->alreadySharedCount ?? 0) > 0) {
                return back()->with('status', 'Offer accepted. The recipient already had active access, so no duplicate grant was created.');
            }

            return back()->with('status', 'Offer accepted.');
        }

        if ($decision === 'decline') {
            DocumentRequests::decline($user, $req, $note);

            return back()->with('status', 'Declined.');
        }

        abort(422, 'This decision does not apply to this item.');
    }

    public function cancel(Request $request, int $docRequest): RedirectResponse
    {
        $user = $request->user();
        $req = DocumentRequest::visibleTo($user)->findOrFail($docRequest);
        $this->authorize('cancel', $req);

        DocumentRequests::cancel($user, $req);

        return back()->with('status', 'Cancelled.');
    }

    /** Allowlisted listing sort (column + direction only, default newest first). */
    public function acknowledge(AcknowledgeDocumentRequest $request, int $docRequest): RedirectResponse
    {
        $req = DocumentRequest::visibleTo($request->user())->findOrFail($docRequest);
        DocumentRequests::acknowledge($request->user(), $req);

        return back()->with('status', 'Receipt confirmed. Request fulfilled.');
    }

    public function manageGrant(ManageRequestGrant $request, int $docRequest, int $share): RedirectResponse
    {
        $req = DocumentRequest::visibleTo($request->user())->findOrFail($docRequest);
        $data = $request->validated();
        $grant = $req->shares()->findOrFail($share);
        app(ProtectedDocumentShares::class)->manageRequest($request, $req, $grant, $data['action'], isset($data['days']) ? (int) $data['days'] : null);

        return back()->with('status', 'Request grant updated.');
    }

    public function comment(CommentDocumentRequest $request, int $docRequest): RedirectResponse
    {
        $req = DocumentRequest::visibleTo($request->user())->findOrFail($docRequest);
        DocumentRequests::comment($request->user(), $req, $request->validated('body'));

        return back()->with('status', 'Request comment recorded.');
    }

    /** Allowlisted listing sort (column + direction only, default newest first). */
    protected function sortOrder(Request $request): array
    {
        $columns = ['date' => 'created_at', 'created_at' => 'created_at', 'subject' => 'subject'];
        $column = $columns[$request->query('sort', 'created_at')] ?? 'created_at';
        $direction = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        return [$column, $direction];
    }

    /** Committees this member may address (everyone except their own). */
    protected function committeeOptions(array $own): array
    {
        return collect(UimContent::operationalCommitteeOptions())
            ->reject(fn ($label, $key) => in_array($key, $own, true))
            ->all();
    }

    protected function committeeAbbr(): array
    {
        return CommitteeRegistry::abbrMap();
    }
}
