<?php

namespace App\Models;

use Database\Factories\CommitteeRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommitteeRequest extends Model
{
    /** @use HasFactory<CommitteeRequestFactory> */
    use HasFactory;

    public const KIND_FUNDS = 'funds';

    public const KIND_ASSISTANCE = 'assistance';

    public const KIND_TRACKING = 'tracking';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_CANCELLED = 'cancelled';

    public const STAGE_SUBMITTED = 'submitted';

    public const STAGE_DRAFT = 'draft';

    public const STAGE_COMMITTEE_REVIEW = 'committee_review';

    public const STAGE_REVIEW = 'review';

    public const STAGE_APPROVAL = 'approval';

    public const ACTION_SUBMITTED = 'submitted';

    public const ACTION_STATUS_CHANGED = 'status_changed';

    public const ACTION_REMARKS_UPDATED = 'remarks_updated';

    public const SOURCE_INTERNAL = 'internal';

    public const SOURCE_IMPORTED = 'imported';

    protected $fillable = [
        'committee_key',
        'kind',
        'source',
        'submission_key',
        'created_by',
        'assigned_to',
        'subject',
        'requester_name',
        'requester_email',
        'external_form_id',
        'external_response_id',
        'payload',
        'status',
        'workflow_stage',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'approval_assignee_id',
        'approval_assignment_id',
        'approval_position_snapshot',
        'approval_assigned_at',
        'approval_reassigned_by',
        'approval_reassignment_reason',
        'decided_by',
        'decided_at',
        'response_note',
        'secretariat_remarks',
        'due_at',
        'completed_at',
        'resolution_notes',
        'document_request_id',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'decided_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'approval_assigned_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<DocumentRequest, $this>
     */
    public function documentFulfillment(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class, 'document_request_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvalAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approval_assignee_id');
    }

    /**
     * @return BelongsTo<UserCommitteeAssignment, $this>
     */
    public function approvalAssignment(): BelongsTo
    {
        return $this->belongsTo(UserCommitteeAssignment::class, 'approval_assignment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvalReassignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approval_reassigned_by');
    }

    /**
     * @return HasMany<CommitteeRequestActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(CommitteeRequestActivity::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canBypassCommitteeScope()) {
            return $query;
        }

        if ($user->isExecutiveAdmin()) {
            return $query->where(function (Builder $visible) use ($user): void {
                $visible->where('assigned_to', $user->id)
                    ->orWhere('created_by', $user->id)
                    ->orWhere('decided_by', $user->id);
            });
        }

        if (! $user->isMember() || $user->committeeKeys() === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $visible) use ($user): void {
            $visible->where('created_by', $user->id)
                ->orWhereIn('committee_key', $user->committeeKeys());
        });
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isEditableDraft(): bool
    {
        return $this->source === self::SOURCE_INTERNAL
            && $this->isInStage(self::STAGE_DRAFT)
            && $this->assigned_to === null
            && $this->reviewed_by === null
            && $this->reviewed_at === null
            && $this->approval_assignee_id === null
            && $this->approval_assignment_id === null
            && $this->approval_assigned_at === null
            && $this->decided_by === null
            && $this->decided_at === null
            && $this->completed_at === null;
    }

    public function isInStage(string $stage): bool
    {
        return $this->isPending() && $this->workflow_stage === $stage;
    }

    public function reference(): string
    {
        return 'CR-'.$this->id;
    }

    public function projectHeadSubmitterId(): ?int
    {
        if ($this->relationLoaded('activities')) {
            $activity = $this->activities
                ->sortBy('id')
                ->last(fn (CommitteeRequestActivity $activity): bool => $activity->action === CommitteeRequestActivity::ACTION_PROJECT_HEAD_SUBMITTED);

            return $activity?->user_id !== null ? (int) $activity->user_id : null;
        }

        $userId = $this->activities()
            ->where('action', CommitteeRequestActivity::ACTION_PROJECT_HEAD_SUBMITTED)
            ->orderByDesc('id')
            ->value('user_id');

        return $userId !== null ? (int) $userId : null;
    }

    /**
     * A stable, read-only index across imported files, unavailable references,
     * and the legacy single-file payload. Paths remain server-side only.
     *
     * @return array<int, array<string, mixed>>
     */
    public function supportingAttachments(): array
    {
        $payload = $this->payload ?? [];
        $files = array_values(array_filter($payload['attachments'] ?? [], 'is_array'));
        if ($files === [] && is_array($payload['attachment'] ?? null)) {
            $files = [$payload['attachment']];
        }
        $references = array_values(array_filter($payload['import_attachment_references'] ?? [], 'is_array'));
        $result = [];
        foreach ($references as $reference) {
            $file = ($reference['status'] ?? '') === 'available' ? array_shift($files) : null;
            $result[] = array_merge($reference, $file ?? [], ['status' => isset($file['path']) ? 'available' : 'unavailable']);
        }
        foreach ($files as $file) {
            $result[] = array_merge($file, ['status' => isset($file['path']) ? 'available' : 'unavailable']);
        }

        return $result;
    }

    public function stageLabel(): string
    {
        return match ($this->workflow_stage) {
            self::STAGE_DRAFT => 'Awaiting Project Head submission',
            self::STAGE_SUBMITTED => 'Submitted',
            self::STAGE_REVIEW => 'In Review',
            self::STAGE_COMMITTEE_REVIEW => 'Committee Member review',
            self::STAGE_APPROVAL => 'Facilitating Officer decision',
            default => match ($this->status) {
                self::STATUS_APPROVED => $this->completed_at ? 'Completed' : 'Approved',
                self::STATUS_DECLINED => 'Declined',
                self::STATUS_CANCELLED => 'Cancelled',
                default => 'Submitted',
            },
        };
    }

    public function isOpenForWorkflow(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED], true)
            && $this->completed_at === null;
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->due_at?->isPast() === true;
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now());
    }
}
