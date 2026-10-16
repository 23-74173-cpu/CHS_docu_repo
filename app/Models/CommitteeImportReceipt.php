<?php

namespace App\Models;

use Database\Factories\CommitteeImportReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeImportReceipt extends Model
{
    /** @use HasFactory<CommitteeImportReceiptFactory> */
    use HasFactory;

    protected $fillable = ['signature_hash', 'committee_request_id', 'signed_at'];

    protected function casts(): array
    {
        return ['signed_at' => 'integer'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(CommitteeRequest::class, 'committee_request_id');
    }
}
