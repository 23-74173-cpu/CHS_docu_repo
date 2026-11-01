<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Carbon|null $expires_at
 */
class UserCommitteeAssignment extends Model
{
    protected $fillable = [
        'user_id',
        'committee_key',
        'position',
        'active',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function scopeForCommittee(Builder $query, string $committeeKey): Builder
    {
        return $query->where('committee_key', $committeeKey);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true)
            ->where(fn (Builder $inner): Builder => $inner
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()));
    }

    public function hasPosition(string $position): bool
    {
        return strcasecmp(trim((string) $this->position), $position) === 0;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
