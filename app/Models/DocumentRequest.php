<?php

namespace App\Models;

use App\Services\UimContent;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Carbon|null $due_at
 */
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
        'delivered_at', 'delivered_document_ids', 'fulfilled_at', 'fulfilled_by', 'due_at', 'fulfillment_document_id', 'requested_document_id',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'delivered_at' => 'datetime',
            'fulfilled_at' => 'datetime',
            'due_at' => 'datetime',
            'delivered_document_ids' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function fulfillmentDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'fulfillment_document_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return HasMany<DocumentShare, $this>
     */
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
            return $query;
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

    public function receivingCommittee(): string
    {
        return $this->isOffer() ? $this->to_committee_key : $this->from_committee_key;
    }

    public function isOverdue(): bool
    {
        return $this->fulfilled_at === null && in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED], true)
            && $this->due_at !== null && $this->due_at->isPast();
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNull('fulfilled_at')->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED])->where('due_at', '<', now());
    }

    public function lifecycleLabel(): string
    {
        if ($this->fulfilled_at !== null) {
            return 'Fulfilled';
        }
        if ($this->status !== self::STATUS_APPROVED) {
            return ucfirst($this->status);
        }

        if ($this->delivered_at !== null && $this->relationLoaded('deliveryAccessible') && ! $this->getRelation('deliveryAccessible')) {
            return 'Access unavailable — receipt pending';
        }

        return $this->delivered_at !== null ? 'Delivered — awaiting receipt' : 'Approved — delivery unverified';
    }
}
