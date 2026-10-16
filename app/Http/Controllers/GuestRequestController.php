<?php

namespace App\Http\Controllers;

use App\Http\Requests\Guest\DeliverGuestRequest;
use App\Http\Requests\Guest\ReviewGuestRequest;
use App\Models\Document;
use App\Models\GuestRequest;
use App\Services\CommitteeRequests;
use App\Services\GuestDeliveries;
use App\Services\GuestRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestRequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', GuestRequest::class);
        $query = GuestRequest::visibleTo($request->user())
            ->with(['attachments', 'activities.actor', 'deliveryAttempts', 'confirmer', 'rosterEntry', 'trackingAssignee']);
        if ($request->filled('q')) {
            $term = $request->string('q')->toString();
            $query->where(fn ($nested) => $nested->where('reference', $term)->orWhere('tracking_number', $term));
        }
        if (in_array($request->query('status'), ['pending_review', 'pending_approval', 'approved', 'rejected', 'corrections_requested'], true)) {
            $query->where('status', $request->query('status'));
        }
        $requests = $query->latest('id')->paginate(12)->withQueryString();
        $keys = $requests->pluck('committee_key')->unique()->all();

        return view('guest-requests.index', [
            'requests' => $requests,
            'approvers' => CommitteeRequests::eligibleApproversByCommittee($keys),
            'documents' => Document::visibleTo($request->user())->whereIn('committee_key', $keys)
                ->where('status', 'approved')->where('restricted', false)->orderBy('title')->limit(500)->get()->groupBy('committee_key'),
        ]);
    }

    public function transition(ReviewGuestRequest $request, int $guestRequest, GuestRequests $workflow): RedirectResponse
    {
        $guest = GuestRequest::visibleTo($request->user())->findOrFail($guestRequest);
        $workflow->transition($guest, $request->user(), $request->validated());

        return back()->with('status', 'Guest request decision recorded.');
    }

    public function attachment(Request $request, int $guestRequest, int $attachment): StreamedResponse
    {
        $guest = GuestRequest::visibleTo($request->user())->findOrFail($guestRequest);
        $this->authorize('view', $guest);
        $file = $guest->attachments()->findOrFail($attachment);
        abort_unless($file->stored_path && Storage::disk('documents')->exists($file->stored_path), 404);
        $guest->activities()->create(['actor_id' => $request->user()->id, 'action' => 'attachment_downloaded']);

        return Storage::disk('documents')->download($file->stored_path, Str::ascii($file->name), ['X-Content-Type-Options' => 'nosniff']);
    }

    public function confirmEmail(Request $request, int $guestRequest, GuestRequests $workflow): RedirectResponse
    {
        $guest = GuestRequest::visibleTo($request->user())->findOrFail($guestRequest);
        $this->authorize('confirmEmail', $guest);
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:255'], 'notes' => ['required', 'string', 'max:5000']]);
        $workflow->confirmEmail($guest, $request->user(), $data['email'], $data['notes']);

        return back()->with('status', 'Requester email confirmation recorded.');
    }

    public function deliver(DeliverGuestRequest $request, int $guestRequest, GuestDeliveries $deliveries): RedirectResponse
    {
        $guest = GuestRequest::visibleTo($request->user())->findOrFail($guestRequest);
        $validated = $request->validated();
        $deliveries->queue($guest, $request->user(), (int) $validated['document_id'], isset($validated['retry_attempt_id']) ? (int) $validated['retry_attempt_id'] : null);

        return back()->with('status', 'Document delivery queued.');
    }
}
