<?php

namespace App\Services;

use App\Mail\GuestStatusMail;
use App\Models\GuestRequest;
use App\Models\User;
use App\Notifications\GuestRequestUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class GuestRequests
{
    public function transition(GuestRequest $request, User $actor, array $data): GuestRequest
    {
        return DB::transaction(function () use ($request, $actor, $data): GuestRequest {
            $locked = GuestRequest::query()->lockForUpdate()->findOrFail($request->id);
            $action = $data['action'];
            Gate::forUser($actor)->authorize($action, $locked);
            $from = $locked->status;
            $notes = $data['notes'] ?? 'Claimed for review.';
            $changes = match ($action) {
                'claim' => ['reviewer_id' => $actor->id, 'review_claimed_at' => now()],
                'forward' => ['status' => GuestRequest::PENDING_APPROVAL, 'reviewed_at' => now(), 'approval_assignee_id' => $data['approval_assignee_id']],
                'approve' => ['status' => GuestRequest::APPROVED, 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $notes],
                'reject' => ['status' => GuestRequest::REJECTED, 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $notes],
                'corrections' => ['status' => GuestRequest::CORRECTIONS_REQUESTED, 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $notes],
            };
            if ($action === 'forward') {
                $approver = User::findOrFail($data['approval_assignee_id']);
                if (! CommitteeWorkflowAuthorities::isEligibleApprover($approver, $locked->committee_key)) {
                    throw ValidationException::withMessages(['approval_assignee_id' => 'Choose a configured Facilitating Officer for this committee.']);
                }
            }
            $locked->update($changes);
            $locked->activities()->create(['actor_id' => $actor->id, 'action' => $action,
                'from_status' => $from, 'to_status' => $locked->status, 'notes' => $notes]);
            if ($action === 'forward') {
                $approver->notify(new GuestRequestUpdated($locked->id, $locked->reference));
            }
            if (in_array($action, ['approve', 'reject', 'corrections'], true)) {
                // Recipient-safe: reference, decision, and officer notes only.
                Mail::to($locked->requester_email)->queue(
                    new GuestStatusMail($locked->status, $locked->reference, $action === 'approve' ? null : $notes)
                );
            }

            return $locked;
        });
    }

    public function confirmEmail(GuestRequest $request, User $actor, string $email, string $notes): void
    {
        DB::transaction(function () use ($request, $actor, $email, $notes): void {
            $locked = GuestRequest::query()->lockForUpdate()->findOrFail($request->id);
            Gate::forUser($actor)->authorize('confirmEmail', $locked);
            if (! hash_equals($locked->requester_email, strtolower(trim($email))) || trim($notes) === '') {
                throw ValidationException::withMessages(['email' => 'Confirm the exact requester email and explain how it was verified.']);
            }
            $locked->update(['email_confirmed_by' => $actor->id, 'email_confirmed_at' => now(), 'eligibility_status' => 'officer_confirmed']);
            $locked->activities()->create(['actor_id' => $actor->id, 'action' => 'email_confirmed',
                'from_status' => $locked->status, 'to_status' => $locked->status, 'notes' => $notes]);
        });
    }
}
