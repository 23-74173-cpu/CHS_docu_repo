<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Carbon|null $expires_at
 */
class DocumentShare extends Model
{
    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_REQUEST = 'committee_request';

    public const SOURCE_OFFER = 'committee_offer';

    protected $fillable = [
        'document_id',
        'document_version_id',
        'committee_key',
        'recipient_user_id',
        'shared_by',
        'note',
        'expires_at',
        'source',
        'request_id',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /** Shares that currently grant access (no expiry, or expiry in future). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $w) {
            $w->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    public function isActive(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * @return BelongsTo<DocumentVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'document_version_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sharer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shared_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function isDirect(): bool
    {
        return $this->recipient_user_id !== null;
    }
}
