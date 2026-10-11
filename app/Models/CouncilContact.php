<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CouncilContact extends Model
{
    protected $fillable = ['key', 'name', 'email', 'status', 'verification_note', 'assignments'];

    protected function casts(): array
    {
        return ['assignments' => 'array'];
    }

    public function isContactable(): bool
    {
        return $this->status === 'verified';
    }
}
