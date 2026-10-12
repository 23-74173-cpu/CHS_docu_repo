<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeRequestActivity extends Model
{
    public const ACTION_SUBMITTED = 'submitted';

    public const ACTION_STATUS_CHANGED = 'status_changed';

    public const ACTION_REMARKS_UPDATED = 'remarks_updated';

    public const ACTION_ASSIGNED = 'assigned';

    public const ACTION_DEADLINE_UPDATED = 'deadline_updated';

    public const ACTION_COMMENT_ADDED = 'comment_added';

    public const ACTION_CLARIFICATION_REQUESTED = 'clarification_requested';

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
