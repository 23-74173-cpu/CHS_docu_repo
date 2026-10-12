<?php

namespace App\Models;

use App\Services\UimContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentRequest extends Model
{
    public const KIND_REQUEST = 'request';

    public const KIND_OFFER = 'offer';

    public const TYPE_DOCUMENT_ACCESS = 'document_access';

    public const TYPE_OTHER = 'other';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'kind',
        'type',
        'requested_item',
        'from_committee_key',
        'to_committee_key',
        'created_by',
        'subject',
        'purpose',
        'reference_no',
        'document_id',
        'status',
        'decided_by',
        'decided_at',
        'response_note',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class, 'request_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isOffer(): bool
    {
        return $this->kind === self::KIND_OFFER;
    }

    public function requestedItemLabel(): string
    {
        if ($this->requested_item) {
            return $this->requested_item;
        }

        return UimContent::requestTypeLabel($this->type);
    }

    /** Rows visible to a user: own committee is either side, or admin. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canBypassCommitteeScope()) {
            return $query;
        }

        if ($user->isExecutiveAdmin()) {
            return $query->where(function (Builder $visible) use ($user): void {
                $visible->where('created_by', $user->id)
                    ->orWhere('decided_by', $user->id);
            });
        }

        $keys = $user->committeeKeys();
        if ($keys === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $w) use ($keys) {
            $w->whereIn('from_committee_key', $keys)
                ->orWhereIn('to_committee_key', $keys);
        });
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
