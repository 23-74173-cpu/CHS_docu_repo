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
        'subject',
        'payload',
        'status',
        'decided_by',
        'decided_at',
        'response_note',
        'secretariat_remarks',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'decided_at' => 'datetime',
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

    public function activities(): HasMany
    {
        return $this->hasMany(CommitteeRequestActivity::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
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
}
