<?php

namespace App\Models;

use Database\Factories\CouncilRosterEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouncilRosterEntry extends Model
{
    /** @use HasFactory<CouncilRosterEntryFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email', 'committee_key', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
