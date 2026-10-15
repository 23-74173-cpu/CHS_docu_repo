<?php

namespace App\Models;

use Database\Factories\GuestRequestActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestRequestActivity extends Model
{
    /** @use HasFactory<GuestRequestActivityFactory> */
    use HasFactory;

    protected $fillable = ['guest_request_id', 'actor_id', 'action', 'from_status', 'to_status', 'notes', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(GuestRequest::class, 'guest_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
