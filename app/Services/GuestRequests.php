<?php

namespace App\Services;

use App\Mail\GuestStatusMail;
use App\Mail\GuestTrackingNumberAssignedMail;
use App\Models\GuestRequest;
use App\Models\User;
use App\Notifications\GuestRequestUpdated;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class GuestRequests
{
    public function transition(GuestRequest $request, User $actor, array $data): GuestRequest
    {
        try {
            return DB::transaction(function () use ($request, $actor, $data): GuestRequest {
                $actor = $actor->fresh();
                $locked = GuestRequest::query()->lockForUpdate()->findOrFail($request->id);
                $action = $data['action'];
                $ability = $action === 'assign_tracking_number' ? 'assignTrackingNumber' : $action;
                Gate::forUser($actor)->authorize($ability, $locked);
                $from = $locked->status;
                $notes = match ($action) {
                    'claim' => $data['notes'] ?? 'Claimed for review.',
                    'assign_tracking_number' => $data['tracking_note'] ?? null,
                    default => $data['notes'] ?? null,
                };
                $changes = match ($action) {
                    'claim' => ['reviewer_id' => $actor->id, 'review_claimed_at' => now()],
                    'forward' => ['status' => GuestRequest::PENDING_APPROVAL, 'reviewed_at' => now(), 'approval_assignee_id' => $data['approval_assignee_id']],
                    'approve' => ['status' => GuestRequest::APPROVED, 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $notes],
                    'reject' => ['status' => GuestRequest::REJECTED, 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $notes],
                    'corrections' => ['status' => GuestRequest::CORRECTIONS_REQUESTED, 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $notes],
                    'assign_tracking_number' => [
                        'tracking_number' => trim((string) $data['tracking_number']),
                        'tracking_assigned_by' => $actor->id,
                        'tracking_assigned_at' => now(),
                        'tracking_assignment_note' => ($data['tracking_note'] ?? null) !== null && trim((string) $data['tracking_note']) !== ''
                            ? trim((string) $data['tracking_note']) : null,
                    ],
                };
                if ($action === 'forward') {
                    $approver = User::findOrFail($data['approval_assignee_id']);
                    if ($approver->id === $actor->id || strtolower($approver->email) === strtolower($locked->requester_email)
                        || ! CommitteeWorkflowAuthorities::isEligibleApprover($approver, $locked->committee_key)) {
                        throw ValidationException::withMessages(['approval_assignee_id' => 'Choose a configured Facilitating Officer for this committee.']);
                    }
                }
                $locked->update($changes);
                $locked->activities()->create(['actor_id' => $actor->id, 'action' => $action === 'assign_tracking_number' ? 'tracking_number_assigned' : $action,
                    'from_status' => $from, 'to_status' => $locked->status, 'notes' => $notes,
                    'meta' => $action === 'assign_tracking_number' ? ['tracking_number' => $locked->tracking_number] : null]);
                if ($action === 'forward') {
                    $approver->notify(new GuestRequestUpdated($locked->id, $locked->reference));
                }
                if (in_array($action, ['approve', 'reject', 'corrections'], true)) {
                    // Recipient-safe: reference, decision, and officer notes only.
                    Mail::to($locked->requester_email)->queue(
                        new GuestStatusMail($locked->status, $locked->reference, $action === 'approve' ? null : $notes)
                    );
                }
                if ($action === 'assign_tracking_number') {
                    Mail::to($locked->requester_email)->queue(
                        (new GuestTrackingNumberAssignedMail(
                            $locked->reference,
                            (string) $locked->tracking_number,
                            $locked->tracking_assignment_note,
                        ))->afterCommit()
                    );
                }

                return $locked;
            });
        } catch (QueryException $exception) {
            if (($data['action'] ?? null) === 'assign_tracking_number' && $exception->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'tracking_number' => 'That tracking number is already assigned.',
                ]);
            }

            throw $exception;
        }
    }

    public function confirmEmail(GuestRequest $request, User $actor, string $email, string $notes): void
    {
        DB::transaction(function () use ($request, $actor, $email, $notes): void {
            $actor = $actor->fresh();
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

    public function recover(GuestRequest $request, User $actor, array $data): void
    {
        DB::transaction(function () use ($request, $actor, $data): void {
            $actor = $actor->fresh();
            $locked = GuestRequest::query()->lockForUpdate()->findOrFail($request->id);
            Gate::forUser($actor)->authorize('recover', $locked);
            $user = User::findOrFail($data['user_id']);
            $review = $data['stage'] === 'review';
            abort_unless($review ? CommitteeWorkflowAuthorities::isEligibleReviewer($user, $locked->committee_key)
                : CommitteeWorkflowAuthorities::isEligibleApprover($user, $locked->committee_key), 422, 'Choose an active configured authority.');
            abort_if(strtolower($user->email) === strtolower($locked->requester_email), 422, 'The requester cannot review their own submission.');
            abort_if(! $review && (! $locked->reviewed_at || (int) $locked->reviewer_id === (int) $user->id), 422, 'Complete an independent review before approval reassignment.');
            $from = $locked->status;
            $locked->update($review ? ['status' => GuestRequest::PENDING_REVIEW, 'reviewer_id' => $user->id, 'review_claimed_at' => now(),
                'reviewed_at' => null, 'approval_assignee_id' => null, 'decided_at' => null, 'decided_by' => null]
                : ['status' => GuestRequest::PENDING_APPROVAL, 'approval_assignee_id' => $user->id]);
            $locked->activities()->create(['actor_id' => $actor->id, 'action' => 'review_reassigned', 'from_status' => $from,
                'to_status' => $locked->status, 'notes' => $data['reason'], 'meta' => ['stage' => $data['stage'], 'user_id' => $user->id]]);
            $user->notify(new GuestRequestUpdated($locked->id, $locked->reference));
        });
    }
}
