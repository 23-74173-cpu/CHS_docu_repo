<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FolderActivity extends Model
{
    public const CREATED = 'created';

    public const RENAMED = 'renamed';

    public const MOVED = 'moved';

    public const ARCHIVED = 'archived';

    public const RESTORED = 'restored';

    public const DELETED = 'deleted';

    public const GRANTED = 'granted';

    public const REVOKED = 'revoked';

    protected $fillable = [
        'folder_id',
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

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
