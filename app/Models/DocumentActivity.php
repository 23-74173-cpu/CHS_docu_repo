<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentActivity extends Model
{
    public const UPLOADED = 'uploaded';

    public const DOWNLOADED = 'downloaded';

    public const SHARED = 'shared';

    public const UNSHARED = 'unshared';

    public const DELETED = 'deleted';

    public const REQUESTED = 'requested';

    public const APPROVED = 'approved';

    public const DECLINED = 'declined';

    public const CANCELLED = 'cancelled';

    public const EXPIRED = 'expired';

    public const EXPIRY_REMINDED = 'expiry_reminded';

    public const SUBMITTED = 'submitted';

    public const RESUBMITTED = 'resubmitted';

    public const REVIEW_FORWARDED = 'review_forwarded';

    public const REVIEW_RETURNED = 'review_returned';

    public const APPROVAL_RETURNED = 'approval_returned';

    public const REJECTED = 'rejected';

    public const OVERRIDE = 'override';

    public const ROUTED_TO_ADVISER = 'routed_to_adviser';

    public const COPIED = 'copied';

    public const MOVED = 'moved';

    public const REVISION_UPLOADED = 'revision_uploaded';

    public const VERSION_DOWNLOADED = 'version_downloaded';

    public const ARCHIVED = 'archived';

    public const RESTORED = 'restored';

    public const EXPORTED = 'exported';

    protected $fillable = [
        'document_id',
        'user_id',
        'action',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actorName(): string
    {
        return $this->user?->name ?? 'Former member';
    }
}
