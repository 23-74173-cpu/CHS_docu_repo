<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeWorkflowAuthorityEvent extends Model
{
    protected $fillable = [
        'authority_id',
        'actor_id',
        'target_user_id',
        'committee_key',
        'stage',
        'action',
        'previous_active',
        'new_active',
        'reason',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'previous_active' => 'boolean',
            'new_active' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function authority(): BelongsTo
    {
        return $this->belongsTo(CommitteeWorkflowAuthority::class, 'authority_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
