<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommitteeRequest extends Model
{
    public const KIND_FUNDS = 'funds';

    public const KIND_ASSISTANCE = 'assistance';

    public const KIND_TRACKING = 'tracking';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_CANCELLED = 'cancelled';

    public const ACTION_SUBMITTED = 'submitted';

    public const ACTION_STATUS_CHANGED = 'status_changed';

    public const ACTION_REMARKS_UPDATED = 'remarks_updated';

    protected $fillable = [
        'committee_key',
        'kind',
        'submission_key',
        'created_by',
        'assigned_to',
        'subject',
        'payload',
        'status',
        'decided_by',
        'decided_at',
        'response_note',
        'secretariat_remarks',
        'due_at',
        'completed_at',
        'resolution_notes',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'decided_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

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
