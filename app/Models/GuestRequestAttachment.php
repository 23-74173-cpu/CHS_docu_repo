<?php

namespace App\Models;

use Database\Factories\GuestRequestAttachmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestRequestAttachment extends Model
{
    /** @use HasFactory<GuestRequestAttachmentFactory> */
    use HasFactory;

    protected $fillable = ['guest_request_id', 'drive_file_id', 'name', 'stored_path', 'mime_type', 'size', 'status'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(GuestRequest::class, 'guest_request_id');
    }
}
