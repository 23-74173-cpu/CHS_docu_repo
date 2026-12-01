<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeRequestActivity extends Model
{
    public const ACTION_SUBMITTED = 'submitted';

    public const ACTION_DRAFT_CREATED = 'draft_created';

    public const ACTION_DRAFT_UPDATED = 'draft_updated';

    public const ACTION_PROJECT_HEAD_SUBMITTED = 'project_head_submitted';

    public const ACTION_STATUS_CHANGED = 'status_changed';

    public const ACTION_REMARKS_UPDATED = 'remarks_updated';

    public const ACTION_ASSIGNED = 'assigned';

    public const ACTION_DEADLINE_UPDATED = 'deadline_updated';

    public const ACTION_COMMENT_ADDED = 'comment_added';

    public const ACTION_CLARIFICATION_REQUESTED = 'clarification_requested';

    public const ACTION_REVIEW_STARTED = 'review_started';

    public const ACTION_REVIEW_COMPLETED = 'review_completed';

    public const ACTION_APPROVAL_ASSIGNED = 'approval_assigned';

    public const ACTION_APPROVAL_REASSIGNED = 'approval_reassigned';

    public const ACTION_APPROVAL_OVERRIDE = 'approval_override';

    public const ACTION_COMPLETED = 'completed';

    protected $fillable = [
        'committee_request_id',
        'user_id',
        'action',
        'meta',
    ];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(CommitteeRequest::class, 'committee_request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
