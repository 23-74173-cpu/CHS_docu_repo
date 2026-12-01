<?php

namespace App\Http\Controllers;

use App\Enums\SecurityAuditAction;
use App\Http\Requests\Guest\DeliverGuestRequest;
use App\Http\Requests\Guest\ManageGuestDelivery;
use App\Http\Requests\Guest\RecoverGuestRequest;
use App\Http\Requests\Guest\ReviewGuestRequest;
use App\Models\Document;
use App\Models\GuestDeliveryGrant;
use App\Models\GuestRequest;
use App\Services\CommitteeRequests;
use App\Services\CommitteeWorkflowAuthorities;
use App\Services\GuestDeliveries;
use App\Services\GuestRequests;
use App\Services\ProtectedAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestRequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', GuestRequest::class);
        if ($request->user()->isExecutiveAdmin()) {
            return view('guest-requests.oversight', ['requests' => GuestRequest::oversightFor($request->user())->latest('id')->paginate(12)]);
        }
        $dates = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        if (isset($dates['date_from'], $dates['date_to']) && $dates['date_from'] > $dates['date_to']) {
            throw ValidationException::withMessages(['date_from' => 'The submitted-from date must be on or before the submitted-to date.']);
        }
        $query = GuestRequest::visibleTo($request->user())
            ->with(['attachments', 'activities.actor', 'deliveryAttempts.grant', 'deliveryGrants', 'confirmer', 'rosterEntry', 'trackingAssignee']);
        if (isset($dates['date_from'])) {
            $query->whereDate('submitted_at', '>=', $dates['date_from']);
        }
        if (isset($dates['date_to'])) {
            $query->whereDate('submitted_at', '<=', $dates['date_to']);
        }
        if ($request->filled('q')) {
            $this->applyGuestSearch($query, $request->string('q')->toString());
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
            'committeeAbbr' => $this->committeeAbbr(),
            'reviewers' => collect($keys)->mapWithKeys(fn ($key) => [$key => CommitteeWorkflowAuthorities::eligibleUsers($key, 'Project Head')])->all(),
        ]);
    }

    public function show(Request $request, int $guestRequest): View
    {
        $user = $request->user();
        $guest = GuestRequest::visibleTo($user)
            ->with(['attachments', 'activities.actor', 'deliveryAttempts.grant', 'deliveryGrants', 'confirmer', 'rosterEntry', 'trackingAssignee'])
            ->findOrFail($guestRequest);
        $this->authorize('view', $guest);

        $key = $guest->committee_key;
        $keys = [$key];

        return view('guest-requests.show', [
            'guest' => $guest,
            'approvers' => CommitteeRequests::eligibleApproversByCommittee($keys),
            'documents' => Document::visibleTo($user)->where('committee_key', $key)
                ->where('status', 'approved')->where('restricted', false)->orderBy('title')->limit(500)->get()->groupBy('committee_key'),
            'committeeAbbr' => $this->committeeAbbr(),
            'reviewers' => [$key => CommitteeWorkflowAuthorities::eligibleUsers($key, 'Project Head')],
        ]);
    }

    /**
     * Case-insensitive partial search across the guest reference, tracking
     * number, and requester identity.
     *
     * The caller has already applied `visibleTo`, so requester name/email are
     * only searched where the acting officer is authorized to see them (the
     * identity-free executive oversight view never uses this method). The term
     * is trimmed and bounded, and LIKE wildcards are escaped so a term cannot
     * broaden the query. A leading-wildcard pattern cannot use the B-tree index
     * on `reference`; that is acceptable for the bounded committee guest queue.
     *
     * @param  Builder<GuestRequest>  $query
     */
    private function applyGuestSearch(Builder $query, string $term): void
    {
        $term = Str::limit(trim($term), 100, '');

        if ($term === '') {
            return;
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);

        $query->where(function (Builder $nested) use ($escaped): void {
            $nested->where('reference', 'like', '%'.$escaped.'%')
                ->orWhere('tracking_number', 'like', '%'.$escaped.'%')
                ->orWhere('requester_name', 'like', '%'.$escaped.'%')
                ->orWhere('requester_email', 'like', '%'.$escaped.'%');
        });
    }

    /** @return array<string, string> */
    protected function committeeAbbr(): array
    {
        return collect(config('committees.operational', []))->mapWithKeys(fn (array $committee, string $key): array => [$key => $committee['abbr']])->all();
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

    public function revoke(ManageGuestDelivery $request, int $guestRequest, string $grant, GuestDeliveries $deliveries): RedirectResponse
    {
        $guest = GuestRequest::visibleTo($request->user())->findOrFail($guestRequest);
        $record = $guest->deliveryGrants()->findOrFail($grant);
        $invalidatesReceipt = false;
        app(ProtectedAction::class)->run(
            $request, $record, 'revoke', SecurityAuditAction::GuestDeliveryRevoked,
            fn (GuestDeliveryGrant $locked): array => ['revoked' => $locked->revoked_at !== null, 'receipt_invalidated' => false],
            fn ($actor, GuestDeliveryGrant $locked) => $deliveries->revoke($guest, $actor, $locked->id, $request->validated('reason')),
            function () use (&$invalidatesReceipt): array {
                return ['revoked' => true, 'receipt_invalidated' => $invalidatesReceipt];
            },
            function ($actor, GuestDeliveryGrant $locked) use ($guest, &$invalidatesReceipt): void {
                $parent = $locked->request()->lockForUpdate()->findOrFail($guest->id);
                Gate::forUser($actor)->authorize('revoke', $parent);
                $invalidatesReceipt = $parent->ack_grant_id === $locked->id && $parent->ack_token_hash !== null;
            },
            fn (GuestDeliveryGrant $locked): bool => $locked->revoked_at === null,
        );

        return back()->with('status', 'Delivery link revoked.');
    }

    public function inviteReceipt(Request $request, int $guestRequest, GuestDeliveries $deliveries): RedirectResponse
    {
        $guest = GuestRequest::visibleTo($request->user())->findOrFail($guestRequest);
        $deliveries->inviteTrackingReceipt($guest, $request->user());

        return back()->with('status', 'Tracking receipt invitation queued.');
    }

    public function recover(RecoverGuestRequest $request, int $guestRequest, GuestRequests $workflow): RedirectResponse
    {
        $guest = GuestRequest::visibleTo($request->user())->findOrFail($guestRequest);
        $workflow->recover($guest, $request->user(), $request->validated());

        return back()->with('status', 'Guest review recovery recorded.');
    }
}
