<?php

namespace App\Services;

use App\Http\Requests\CommitteeRequest\StoreCommitteeRequest;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\User;
use App\Notifications\CommitteeRequestUpdated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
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
                'action' => CommitteeRequestActivity::ACTION_SUBMITTED,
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
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $user, $status, $note): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isPending(), 409, 'This request is no longer pending.');
            $request->update([
                'status' => $status,
                'decided_by' => $user->id,
                'decided_at' => now(),
                'response_note' => $note,
            ]);

            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $user->id,
                'action' => CommitteeRequestActivity::ACTION_STATUS_CHANGED,
                'meta' => ['status' => $status, 'note' => $note],
            ]);

            self::notifyParticipants($request, $user, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'decision',
                ucfirst($status).'.',
            ));

            return $request->fresh();
        });
    }

    public static function updateSecretariatRemarks(CommitteeRequest $request, User $user, ?string $remarks): CommitteeRequest
    {
        $request->update(['secretariat_remarks' => $remarks]);
        CommitteeRequestActivity::create([
            'committee_request_id' => $request->id,
            'user_id' => $user->id,
            'action' => CommitteeRequestActivity::ACTION_REMARKS_UPDATED,
        ]);

        return $request->fresh();
    }

    /** @return array<string, array<int, array{id: int, name: string, position: ?string}>> */
    public static function eligibleAssigneesByCommittee(array $committeeKeys): array
    {
        $committeeKeys = array_values(array_unique(array_filter($committeeKeys)));
        if ($committeeKeys === []) {
            return [];
        }

        $users = User::query()
            ->where(function (Builder $query) use ($committeeKeys): void {
                $query->where(function (Builder $members) use ($committeeKeys): void {
                    $members->where('role', User::ROLE_MEMBER)
                        ->where(function (Builder $scoped) use ($committeeKeys): void {
                            $scoped->whereHas('activeCommitteeAssignments', fn (Builder $assignments) => $assignments->whereIn('committee_key', $committeeKeys))
                                ->orWhere(function (Builder $legacy) use ($committeeKeys): void {
                                    $legacy->whereDoesntHave('committeeAssignments')
                                        ->whereIn('committee_key', $committeeKeys);
                                });
                        });
                })->orWhere(fn (Builder $executives) => $executives->where('role', User::ROLE_ADMIN)->where('admin_role', User::ADMIN_ROLE_EXECUTIVE));
            })
            ->with('activeCommitteeAssignments')
            ->orderBy('name')
            ->get();

        $options = [];
        foreach ($users as $user) {
            if ($user->isExecutiveAdmin()) {
                foreach ($committeeKeys as $key) {
                    $options[$key][] = [
                        'id' => (int) $user->id,
                        'name' => (string) $user->name,
                        'position' => $user->administrativeTitle(),
                    ];
                }

                continue;
            }

            $keys = $user->activeCommitteeAssignments->pluck('committee_key')->intersect($committeeKeys)->values()->all();
            if ($keys === [] && in_array($user->committee_key, $committeeKeys, true)) {
                $keys = [(string) $user->committee_key];
            }

            foreach ($keys as $key) {
                $options[$key][] = [
                    'id' => (int) $user->id,
                    'name' => (string) $user->name,
                    'position' => $user->activeCommitteeAssignments->firstWhere('committee_key', $key)?->position
                        ?? $user->position,
                ];
            }
        }

        return $options;
    }

    public static function assign(CommitteeRequest $request, User $actor, ?int $assigneeId): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $assigneeId): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isOpenForWorkflow(), 409, 'This request is no longer open for workflow updates.');

            $assignee = null;
            if ($assigneeId !== null) {
                $assignee = self::eligibleAssignee($request->committee_key, $assigneeId);
                abort_unless($assignee !== null, 422, 'Choose an active member of the destination committee.');
            }

            $oldAssigneeId = $request->assigned_to;
            if ((int) $oldAssigneeId === (int) $assigneeId) {
                return $request->fresh(['assignee']);
            }

            $request->update(['assigned_to' => $assigneeId]);
            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_ASSIGNED,
                'meta' => [
                    'from_user_id' => $oldAssigneeId,
                    'to_user_id' => $assigneeId,
                    'to_name' => $assignee?->name,
                ],
            ]);

            self::notifyUsers($request, $actor, [$request->created_by, $oldAssigneeId, $assigneeId], new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'assigned',
                $assignee ? 'Assigned to '.$assignee->name.'.' : 'The request is no longer assigned.',
            ));

            return $request->fresh(['assignee']);
        });
    }

    public static function updateDeadline(CommitteeRequest $request, User $actor, ?Carbon $dueAt): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $dueAt): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isOpenForWorkflow(), 409, 'This request is no longer open for workflow updates.');

            $oldDueAt = $request->due_at?->toIso8601String();
            $newDueAt = $dueAt?->toIso8601String();
            if ($oldDueAt === $newDueAt) {
                return $request->fresh(['assignee']);
            }

            $request->update(['due_at' => $dueAt]);
            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_DEADLINE_UPDATED,
                'meta' => ['from' => $oldDueAt, 'to' => $newDueAt],
            ]);

            self::notifyParticipants($request, $actor, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'deadline',
                $dueAt ? 'Due '.$dueAt->timezone(config('app.timezone'))->format('M j, Y g:i A').'.' : 'The due date was cleared.',
            ));

            return $request->fresh(['assignee']);
        });
    }

    public static function addComment(CommitteeRequest $request, User $actor, string $body, string $kind): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $body, $kind): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            $action = $kind === 'clarification'
                ? CommitteeRequestActivity::ACTION_CLARIFICATION_REQUESTED
                : CommitteeRequestActivity::ACTION_COMMENT_ADDED;
            abort_unless($request->isOpenForWorkflow(), 409, 'This request is no longer open for discussion.');

            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => $action,
                'meta' => ['kind' => $kind, 'body' => $body],
            ]);

            self::notifyParticipants($request, $actor, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                $kind === 'clarification' ? 'clarification' : 'comment',
            ));

            return $request->fresh(['assignee']);
        });
    }

    public static function complete(CommitteeRequest $request, User $actor, ?string $resolutionNotes): CommitteeRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($requestId, $actor, $resolutionNotes): CommitteeRequest {
            $request = CommitteeRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->status === CommitteeRequest::STATUS_APPROVED && $request->completed_at === null, 409, 'Only approved, incomplete requests can be completed.');

            $request->update([
                'completed_at' => now(),
                'resolution_notes' => $resolutionNotes,
            ]);
            CommitteeRequestActivity::create([
                'committee_request_id' => $request->id,
                'user_id' => $actor->id,
                'action' => CommitteeRequestActivity::ACTION_COMPLETED,
                'meta' => ['resolution_notes' => $resolutionNotes],
            ]);

            self::notifyParticipants($request, $actor, new CommitteeRequestUpdated(
                $request->id,
                $request->subject,
                'completed',
            ));

            return $request->fresh(['assignee']);
        });
    }

    private static function eligibleAssignee(string $committeeKey, int $userId): ?User
    {
        return User::query()
            ->whereKey($userId)
            ->where(function (Builder $query) use ($committeeKey): void {
                $query->where(function (Builder $members) use ($committeeKey): void {
                    $members->where('role', User::ROLE_MEMBER)
                        ->where(function (Builder $scoped) use ($committeeKey): void {
                            $scoped->whereHas('activeCommitteeAssignments', fn (Builder $assignments) => $assignments->where('committee_key', $committeeKey))
                                ->orWhere(function (Builder $legacy) use ($committeeKey): void {
                                    $legacy->whereDoesntHave('committeeAssignments')
                                        ->where('committee_key', $committeeKey);
                                });
                        });
                })->orWhere(fn (Builder $executives) => $executives->where('role', User::ROLE_ADMIN)->where('admin_role', User::ADMIN_ROLE_EXECUTIVE));
            })
            ->first();
    }

    private static function notifyParticipants(CommitteeRequest $request, User $actor, Notification $notification): void
    {
        self::notifyUsers($request, $actor, [$request->created_by, $request->assigned_to], $notification);
    }

    /** @param array<int|string|null> $userIds */
    private static function notifyUsers(CommitteeRequest $request, User $actor, array $userIds, Notification $notification): void
    {
        $ids = collect($userIds)
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === (int) $actor->id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            self::notifyCommittee($request->committee_key, $notification, [$actor->id]);

            return;
        }

        User::whereIn('id', $ids)->get()->each(fn (User $user) => $user->notify(clone $notification));
    }

    /** @param array<int> $exceptUserIds */
    private static function notifyCommittee(string $committeeKey, Notification $notification, array $exceptUserIds = []): void
    {
        User::query()
            ->where('role', User::ROLE_MEMBER)
            ->where(function (Builder $query) use ($committeeKey): void {
                $query->whereHas('activeCommitteeAssignments', fn (Builder $assignments) => $assignments->where('committee_key', $committeeKey))
                    ->orWhere(function (Builder $legacy) use ($committeeKey): void {
                        $legacy->whereDoesntHave('committeeAssignments')
                            ->where('committee_key', $committeeKey);
                    });
            })
            ->when($exceptUserIds !== [], fn (Builder $query) => $query->whereNotIn('id', $exceptUserIds))
            ->chunkById(100, function ($members) use ($notification): void {
                foreach ($members as $member) {
                    $member->notify(clone $notification);
                }
            });
    }
}
