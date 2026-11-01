<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Folder extends Model
{
    public const SCOPE_COMMITTEE = 'committee';

    public const SCOPE_SHARED = 'shared';

    public const SCOPE_PERSONAL = 'personal';

    /** Five visible levels including the root (root depth 0). */
    public const MAX_DEPTH = 4;

    protected $fillable = [
        'scope',
        'committee_key',
        'owner_id',
        'root_owner_key',
        'parent_id',
        'name',
        'name_normalized',
        'depth',
        'created_by',
        'archived_at',
        'archived_by',
    ];

    protected function casts(): array
    {
        return [
            'depth' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Folder, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Folder, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function allDocuments(): HasMany
    {
        return $this->hasMany(Document::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    /**
     * @return HasMany<FolderGrant, $this>
     */
    public function grants(): HasMany
    {
        return $this->hasMany(FolderGrant::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<FolderPlacement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(FolderPlacement::class);
    }

    /**
     * @return HasMany<FolderActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(FolderActivity::class)->orderByDesc('created_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeCommittee(Builder $query): Builder
    {
        return $query->where('scope', self::SCOPE_COMMITTEE);
    }

    public function scopeShared(Builder $query): Builder
    {
        return $query->where('scope', self::SCOPE_SHARED);
    }

    public function isCommittee(): bool
    {
        return $this->scope === self::SCOPE_COMMITTEE;
    }

    public function isShared(): bool
    {
        return $this->scope === self::SCOPE_SHARED;
    }

    public function isPersonal(): bool
    {
        return $this->scope === self::SCOPE_PERSONAL;
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isDemo(): bool
    {
        return $this->committee_key !== null && str_starts_with($this->committee_key, 'demo-');
    }
}
