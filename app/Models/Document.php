<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'committee_key',
        'uploaded_by',
        'title',
        'description',
        'original_name',
        'stored_path',
        'mime_type',
        'size',
        'hash',
        'restricted',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'restricted' => 'boolean',
        ];
    }

    public function statusEnum(): DocumentStatus
    {
        return DocumentStatus::tryFrom((string) ($this->status ?? DocumentStatus::Draft->value)) ?? DocumentStatus::Draft;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function isApproved(): bool
    {
        return $this->statusEnum() === DocumentStatus::Approved;
    }

    public function isTerminal(): bool
    {
        return $this->statusEnum()->isTerminal();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(DocumentStatusHistory::class)->orderBy('created_at');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(DocumentActivity::class)->orderByDesc('created_at');
    }

    /**
     * Documents visible to a user. Advisers and legacy admins see everything; members see
     * their own committee's documents plus ACTIVE shares only (expired
     * or revoked shares grant nothing). Unknown/null committee keys
     * match nothing (fail closed).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canBypassCommitteeScope()) {
            return $query;
        }

        if ($user->isExecutiveAdmin()) {
            return $query->where(function (Builder $visible) use ($user): void {
                $visible->where('uploaded_by', $user->id)
                    ->orWhereHas('shares', fn (Builder $shares) => $shares->active()->where('recipient_user_id', $user->id));
            });
        }

        $keys = $user->committeeKeys();
        if ($keys === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $w) use ($keys) {
            $w->whereIn('committee_key', $keys)
                ->orWhereHas('shares', fn (Builder $s) => $s->active()->whereIn('committee_key', $keys));
        });
    }

    /** Lowercase extension of the original filename. */
    public function extension(): string
    {
        return strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }

    /** Broad file kind used for icons and type filtering. */
    public function kind(): string
    {
        return match ($this->extension()) {
            'pdf' => 'pdf',
            'doc', 'docx' => 'word',
            'xls', 'xlsx', 'csv' => 'sheet',
            'ppt', 'pptx' => 'slides',
            'txt' => 'text',
            'png', 'jpg', 'jpeg', 'webp' => 'image',
            'zip' => 'zip',
            default => 'file',
        };
    }

    public function getFormattedSizeAttribute(): string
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

    /** Display name for the uploader, surviving account deletion. */
    public function uploaderName(): string
    {
        return $this->uploader?->name ?? 'Former member';
    }
}
