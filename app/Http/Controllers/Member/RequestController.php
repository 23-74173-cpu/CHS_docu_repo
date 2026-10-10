<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Request\DecideAccessRequest;
use App\Http\Requests\Request\StoreAccessRequest;
use App\Http\Requests\Request\StoreOfferRequest;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Services\DocumentRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RequestController extends Controller
{
    /** Incoming, outgoing, and offers for the member's committee. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $key = $user->committee_key;

        $incoming = DocumentRequest::visibleTo($user)
            ->where('to_committee_key', $key)->where('kind', DocumentRequest::KIND_REQUEST)
            ->orderByDesc('created_at')->paginate(10, ['*'], 'incoming')->withQueryString();
        $outgoing = DocumentRequest::visibleTo($user)
            ->where('from_committee_key', $key)->where('kind', DocumentRequest::KIND_REQUEST)
            ->orderByDesc('created_at')->paginate(10, ['*'], 'outgoing')->withQueryString();
        $offers = DocumentRequest::visibleTo($user)
            ->where('kind', DocumentRequest::KIND_OFFER)
            ->orderByDesc('created_at')->paginate(10, ['*'], 'offers')->withQueryString();

        return view('member.requests', [
            'incoming' => $incoming,
            'outgoing' => $outgoing,
            'offers' => $offers,
        ]);
    }

    /** File an access request from the member's own committee. */
    public function store(StoreAccessRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('createRequest', DocumentRequest::class);

        DocumentRequests::createRequest($user, $request->only([
            'to_committee_key', 'subject', 'purpose', 'reference_no',
        ]));

        return redirect()->route('member.requests')->with('status', 'Request sent.');
    }

    /** Offer one of your own committee's documents to another committee. */
    public function storeOffer(StoreOfferRequest $request, int $document): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('createOffer', DocumentRequest::class);

        $doc = Document::visibleTo($user)->findOrFail($document);
        abort_unless($doc->committee_key === $user->committee_key, 403);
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
            DocumentRequests::approve($user, $req, $request->input('document_ids', []), $note);

            return back()->with('status', 'Request approved and documents shared.');
        }

        if ($decision === 'accept' && $req->isOffer()) {
            DocumentRequests::acceptOffer($user, $req, $note);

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
}
