<?php

namespace App\Services;

use App\Http\Requests\CommitteeRequest\StoreCommitteeRequest;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CommitteeRequests
{
    public static function create(User $user, StoreCommitteeRequest $request): CommitteeRequest
    {
        $validated = $request->validated();
        $attachment = $request->file('attachment');
        $committee = (string) $request->route('committee');

        return DB::transaction(function () use ($user, $validated, $attachment, $committee): CommitteeRequest {
            $existing = CommitteeRequest::query()
                ->where('submission_key', $validated['submission_key'])
                ->first();

            if ($existing) {
                abort_unless((int) $existing->created_by === (int) $user->id, 409, 'This submission key belongs to another account.');

                return $existing;
            }

            $payload = self::payload($user, $validated);
            if ($attachment instanceof UploadedFile) {
                $path = $attachment->store('committee-requests', 'documents');
                $payload['attachment'] = [
                    'path' => $path,
                    'name' => $attachment->getClientOriginalName(),
                    'mime' => $attachment->getMimeType(),
                    'size' => $attachment->getSize(),
                ];
            }

            $committeeRequest = CommitteeRequest::create([
                'committee_key' => $committee,
                'kind' => $validated['kind'],
                'submission_key' => $validated['submission_key'],
                'created_by' => $user->id,
                'subject' => self::subject($validated),
                'payload' => $payload,
                'status' => CommitteeRequest::STATUS_PENDING,
            ]);

            CommitteeRequestActivity::create([
                'committee_request_id' => $committeeRequest->id,
                'user_id' => $user->id,
                'action' => CommitteeRequest::ACTION_SUBMITTED,
                'meta' => ['committee_key' => $committeeRequest->committee_key, 'kind' => $committeeRequest->kind],
            ]);

            return $committeeRequest;
        });
    }

    /** @return array<string, mixed> */
    private static function payload(User $user, array $validated): array
    {
        $keys = match ($validated['kind']) {
            CommitteeRequest::KIND_FUNDS => ['org', 'request_type', 'amount', 'description'],
            CommitteeRequest::KIND_ASSISTANCE => ['org', 'assistance_type', 'event_date', 'details'],
            CommitteeRequest::KIND_TRACKING => [
                'document_type',
                'document_link',
                'project_title',
                'position_category',
                'specified_position',
                'finalization_status',
            ],
        };

        $payload = ['requesting_officer' => $user->name];
        foreach ($keys as $key) {
            if (array_key_exists($key, $validated)) {
                $payload[$key] = $validated[$key];
            }
        }

        return $payload;
    }

    private static function subject(array $validated): string
    {
        return match ($validated['kind']) {
            CommitteeRequest::KIND_FUNDS => (string) ($validated['request_type'] ?? 'Financial request'),
            CommitteeRequest::KIND_ASSISTANCE => (string) ($validated['assistance_type'] ?? 'Assistance request'),
            CommitteeRequest::KIND_TRACKING => (string) ($validated['project_title'] ?? 'Document submission'),
        };
    }

    public static function recordStatusChange(CommitteeRequest $request, User $user, string $status, ?string $note = null): CommitteeRequest
    {
        return DB::transaction(function () use ($request, $user, $status, $note): CommitteeRequest {
            $request->update([
                'status' => $status,
                'decided_by' => $user->id,
                'decided_at' => now(),
                'response_note' => $note,
            ]);

            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $user->id,
                'action' => CommitteeRequest::ACTION_STATUS_CHANGED,
                'meta' => ['status' => $status, 'note' => $note],
            ]);

            return $request->fresh();
        });
    }

    public static function updateSecretariatRemarks(CommitteeRequest $request, User $user, ?string $remarks): CommitteeRequest
    {
        $request->update(['secretariat_remarks' => $remarks]);
        CommitteeRequestActivity::create([
            'committee_request_id' => $request->id,
            'user_id' => $user->id,
            'action' => CommitteeRequest::ACTION_REMARKS_UPDATED,
        ]);

        return $request->fresh();
    }
}
