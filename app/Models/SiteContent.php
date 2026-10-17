<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteContent extends Model
{
    protected $fillable = ['key', 'draft', 'published', 'updated_by', 'published_by', 'published_at'];

    protected function casts(): array
    {
        return [
            'draft' => 'array',
            'published' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /** Computed editorial state: unpublished | changed | published. */
    public function status(): string
    {
        if ($this->published === null) {
            return 'unpublished';
        }
        if ($this->draft !== $this->published) {
            return 'changed';
        }

        return 'published';
    }
}
