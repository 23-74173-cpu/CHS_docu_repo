<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Request\DecideAccessRequest;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Services\DocumentRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Global requests view (read-only list) plus override decisions.
 * Approval document picking for admins happens against the request's
 * target (owning) committee inside the service.
 */
class RequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('manageMembers', User::class);

        $query = DocumentRequest::with(['creator', 'decider'])->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('kind')) {
            $query->where('kind', $request->query('kind'));
        }

        return view('admin.requests', [
            'requests' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function decide(DecideAccessRequest $request, int $docRequest): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);

        $req = DocumentRequest::findOrFail($docRequest);
        $decision = $request->input('decision');
        $note = $request->input('response_note');

        if ($decision === 'approve' && ! $req->isOffer()) {
            DocumentRequests::approve($request->user(), $req, $request->input('document_ids', []), $note);

            return back()->with('status', 'Request approved and documents shared.');
        }

        if ($decision === 'accept' && $req->isOffer()) {
            DocumentRequests::acceptOffer($request->user(), $req, $note);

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
}
