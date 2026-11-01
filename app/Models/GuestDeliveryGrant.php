<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\GuestDeliveryGrantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property Carbon $expires_at
 */
class GuestDeliveryGrant extends Model
{
    /** @use HasFactory<GuestDeliveryGrantFactory> */
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'guest_request_id', 'document_id', 'document_version_id', 'created_by', 'recipient_email',
        'token_hash', 'expires_at', 'download_limit', 'download_count', 'revoked_at', 'expired_at',
    ];

    protected $hidden = ['token_hash'];

    protected static function booted(): void
    {
        static::creating(function (GuestDeliveryGrant $grant): void {
            $grant->id ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'expired_at' => 'datetime',
            'download_limit' => 'integer',
            'download_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<GuestRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(GuestRequest::class, 'guest_request_id');
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<GuestDeliveryAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(GuestDeliveryAttempt::class);
    }
}
