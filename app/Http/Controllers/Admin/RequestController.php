<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Request\DecideAccessRequest;
use App\Http\Requests\Request\RecoverDocumentRequest;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\User;
use App\Services\CommitteeRegistry;
use App\Services\DocumentRequests;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * Global requests view (read-only list) plus override decisions.
 * Approval document picking for admins happens against the request's
 * target (owning) committee inside the service.
 */
class RequestController extends Controller
{
    public function index(Request $request): View|string
    {
        $this->authorize('viewAny', DocumentRequest::class);

        $query = DocumentRequest::visibleTo($request->user())->with('creator');
        if ($request->boolean('overdue')) {
            $query->overdue();
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('kind')) {
            $query->where('kind', $request->query('kind'));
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

        $columns = ['date' => 'created_at', 'created_at' => 'created_at', 'subject' => 'subject'];
        $column = $columns[$request->query('sort', 'created_at')] ?? 'created_at';
        $direction = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $requests = $query->orderBy($column, $direction)->paginate(15)->withQueryString();

        return view('admin.requests', [
            'requests' => $requests,
            'committees' => $this->committeeOptions(),
            'activeShares' => DocumentShare::active()->whereNotNull('committee_key')->whereHas('document')->latest('id')->paginate(15, ['id', 'document_id', 'committee_key', 'source', 'expires_at'], 'shares_page'),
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

        $approveDocs = $user->isExecutiveAdmin()
            ? collect()
            : Document::where('restricted', false)->where('status', DocumentStatus::Approved->value)
                ->where('committee_key', $record->to_committee_key)
                ->orderBy('title')->limit(500)->get(['id', 'title', 'committee_key']);

        return view('requests.show', [
            'request' => $record,
            'prefix' => 'admin',
            'canDecide' => $user->can('decide', $record),
            'approveDocs' => $approveDocs,
            'committeeAbbr' => CommitteeRegistry::abbrMap(),
        ]);
    }

    public function decide(DecideAccessRequest $request, int $docRequest): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);

        $req = DocumentRequest::findOrFail($docRequest);
        $decision = $request->input('decision');
        $note = $request->input('response_note');

        if ($decision === 'approve' && ! $req->isOffer()) {
            $decided = DocumentRequests::approve($request->user(), $req, $request->input('document_ids', []), $note);

            if (($decided->alreadySharedCount ?? 0) > 0) {
                return back()->with('status', 'Request approved. The recipient already had active access, so no duplicate grant was created.');
            }

            return back()->with('status', 'Request approved and documents shared.');
        }

        if ($decision === 'accept' && $req->isOffer()) {
            $decided = DocumentRequests::acceptOffer($request->user(), $req, $note);

            if (($decided->alreadySharedCount ?? 0) > 0) {
                return back()->with('status', 'Offer accepted. The recipient already had active access, so no duplicate grant was created.');
            }

            return back()->with('status', 'Offer accepted.');
        }

        if ($decision === 'decline') {
            DocumentRequests::decline($request->user(), $req, $note);

            return back()->with('status', 'Declined.');
        }

        abort(422, 'This decision does not apply to this item.');
    }

    public function cancel(Request $request, int $docRequest): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);

        $req = DocumentRequest::findOrFail($docRequest);
        DocumentRequests::cancel($request->user(), $req);

        return back()->with('status', 'Cancelled.');
    }

    private function committeeOptions(): array
    {
        return UimContent::operationalCommitteeOptions();
    }

    public function recover(RecoverDocumentRequest $request, int $docRequest): RedirectResponse
    {
        DocumentRequests::recover($request->user(), DocumentRequest::findOrFail($docRequest), $request->validated('reason'));

        return back()->with('status', 'Request recovery recorded.');
    }
}
