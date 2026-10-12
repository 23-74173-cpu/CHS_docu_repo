<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCommitteeAssignment extends Model
{
    protected $fillable = [
        'user_id',
        'committee_key',
        'position',
        'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function scopeForCommittee(Builder $query, string $committeeKey): Builder
    {
        return $query->where('committee_key', $committeeKey);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function hasPosition(string $position): bool
    {
        return strcasecmp(trim((string) $this->position), $position) === 0;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
