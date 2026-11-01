<?php

namespace App\Models;

use Database\Factories\GuestRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class GuestRequest extends Model
{
    /** @use HasFactory<GuestRequestFactory> */
    use HasFactory;

    public const PENDING_REVIEW = 'pending_review';

    public const PENDING_APPROVAL = 'pending_approval';

    public const CORRECTIONS_REQUESTED = 'corrections_requested';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected $fillable = [
        'reference', 'form_id', 'google_response_id', 'committee_key',
        'requester_name', 'requester_email', 'email_verified', 'roster_entry_id',
        'eligibility_status', 'email_confirmed_by', 'email_confirmed_at',
        'request_type', 'details', 'submitted_at', 'raw_payload', 'source',
        'status', 'reviewer_id', 'review_claimed_at', 'reviewed_at',
        'approval_assignee_id', 'decided_by', 'decided_at', 'decision_note',
        'tracking_number', 'tracking_assigned_by', 'tracking_assigned_at',
        'tracking_assignment_note',
        'delivered_at', 'fulfilled_at', 'ack_token_hash', 'ack_recipient_hash', 'ack_expires_at', 'ack_sent_at', 'ack_grant_id',
    ];

    protected $hidden = ['ack_token_hash', 'ack_recipient_hash'];

    protected static function booted(): void
    {
        static::creating(function (GuestRequest $request): void {
            $request->reference ??= 'UIM-'.Str::ulid();
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified' => 'boolean',
            'email_confirmed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'raw_payload' => 'array',
            'review_claimed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'decided_at' => 'datetime',
            'tracking_assigned_at' => 'datetime',
            'delivered_at' => 'datetime', 'fulfilled_at' => 'datetime', 'ack_expires_at' => 'datetime', 'ack_sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CouncilRosterEntry, $this>
     */
    public function rosterEntry(): BelongsTo
    {
        return $this->belongsTo(CouncilRosterEntry::class, 'roster_entry_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvalAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approval_assignee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'email_confirmed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function trackingAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tracking_assigned_by');
    }

    /**
     * @return HasMany<GuestRequestActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(GuestRequestActivity::class);
    }

    /**
     * @return HasMany<GuestRequestAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(GuestRequestAttachment::class);
    }

    /**
     * @return HasMany<GuestDeliveryGrant, $this>
     */
    public function deliveryGrants(): HasMany
    {
        return $this->hasMany(GuestDeliveryGrant::class);
    }

    /**
     * @return HasMany<GuestDeliveryAttempt, $this>
     */
    public function deliveryAttempts(): HasMany
    {
        return $this->hasMany(GuestDeliveryAttempt::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canBypassCommitteeScope()) {
            return $query;
        }

        if (! $user->isMember() || ($keys = $user->committeeKeys()) === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('committee_key', $keys);
    }

    public function scopeOversightFor(Builder $query, User $user): Builder
    {
        if (! $user->isExecutiveAdmin()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->select(['id', 'reference', 'committee_key', 'status', 'submitted_at']);
    }

    public function deliveryEligible(): bool
    {
        if ($this->email_confirmed_by !== null && $this->email_confirmed_at !== null) {
            return true;
        }

        return $this->email_verified
            && $this->rosterEntry()->where('active', true)
                ->where('committee_key', $this->committee_key)
                ->whereRaw('LOWER(TRIM(email)) = ?', [Str::lower(trim($this->requester_email))])
                ->exists();
    }

    public function lifecycleLabel(): string
    {
        if ($this->fulfilled_at) {
            return 'Fulfilled — guest confirmed';
        }
        if ($this->committee_key === 'cads' && $this->tracking_number) {
            if ($this->ack_sent_at && ($this->ack_expires_at?->isPast() || ! $this->ack_token_hash)) {
                return 'Receipt link expired or revoked — contact committee';
            }

            return $this->ack_sent_at ? 'Tracking notified — awaiting receipt' : 'Tracking assigned — receipt invitation pending';
        }
        $latest = $this->deliveryAttempts->sortByDesc('id')->first();
        if ($latest && in_array($latest->status, ['queued', 'sending', 'failed'], true)) {
            return $latest->status === 'failed' ? 'Delivery failed — retry available' : 'Email '.$latest->status.' — not delivered';
        }
        if ($this->delivered_at) {
            if ($this->ack_expires_at?->isPast() || ! $this->ack_token_hash) {
                return 'Receipt link expired or revoked — contact committee';
            }

            return 'Email sent — awaiting receipt';
        }

        return ucfirst(str_replace('_', ' ', $this->status));
    }

    /** @return array<string, mixed> */
    public function cadsFields(): array
    {
        $fields = $this->raw_payload['cads'] ?? [];

        return is_array($fields) ? $fields : [];
    }

    /** @return array<string, array<int, string>> */
    public function cadsAnswers(): array
    {
        $answers = $this->raw_payload['answers'] ?? [];

        return is_array($answers) ? $answers : [];
    }

    public function safeCadsDocumentUrl(): ?string
    {
        $url = $this->cadsFields()['document_url'] ?? null;
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false
            || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || ! isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $url;
    }
}
