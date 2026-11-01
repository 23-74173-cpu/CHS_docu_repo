<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeWorkflowAuthority extends Model
{
    public const STAGE_REVIEW = 'review';

    public const STAGE_APPROVAL = 'approval';

    protected $fillable = [
        'committee_key',
        'stage',
        'user_id',
        'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
