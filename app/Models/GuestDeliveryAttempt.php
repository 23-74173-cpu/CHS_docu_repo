<?php

namespace App\Models;

use Database\Factories\GuestDeliveryAttemptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestDeliveryAttempt extends Model
{
    /** @use HasFactory<GuestDeliveryAttemptFactory> */
    use HasFactory;

    protected $fillable = [
        'guest_request_id', 'guest_delivery_grant_id', 'status', 'error_message',
        'queued_at', 'started_at', 'sent_at', 'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'string',
            'queued_at' => 'datetime',
            'started_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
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
     * @return BelongsTo<GuestDeliveryGrant, $this>
     */
    public function grant(): BelongsTo
    {
        return $this->belongsTo(GuestDeliveryGrant::class, 'guest_delivery_grant_id');
    }
}
