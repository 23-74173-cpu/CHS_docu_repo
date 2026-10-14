<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentStatusHistory extends Model
{
    protected $fillable = [
        'document_id',
        'from_status',
        'to_status',
        'actor_id',
        'feedback',
        'is_override',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'is_override' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function actorName(): string
    {
        return $this->actor?->name ?? 'Former member';
    }
}
