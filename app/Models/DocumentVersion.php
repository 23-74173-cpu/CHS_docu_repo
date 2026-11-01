<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One immutable binary revision. A version is approved only when approved_at
 * is set; creating a newer version never changes an older version's row.
 */
class DocumentVersion extends Model
{
    protected $fillable = [
        'document_id',
        'version_number',
        'original_name',
        'stored_path',
        'mime_type',
        'size',
        'hash',
        'uploaded_by',
        'revision_note',
        'approved_at',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'size' => 'integer',
            'approved_at' => 'datetime',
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
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function approvalLabel(): string
    {
        return $this->isApproved() ? 'Approved' : 'Not approved';
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->size;
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / (1024 * 1024), 1).' MB';
    }

    public function uploaderName(): string
    {
        return $this->uploader->name ?? 'Former member';
    }

    public function approverName(): ?string
    {
        return $this->approver?->name;
    }
}
