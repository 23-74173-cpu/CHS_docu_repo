<?php

namespace App\Models;

use Database\Factories\GuestImportReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestImportReceipt extends Model
{
    /** @use HasFactory<GuestImportReceiptFactory> */
    use HasFactory;

    protected $fillable = ['signature_hash', 'guest_request_id', 'signed_at'];

    protected function casts(): array
    {
        return ['signed_at' => 'integer'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(GuestRequest::class, 'guest_request_id');
    }
}
