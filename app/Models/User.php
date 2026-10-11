<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\UimContent;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'committee_key', 'position', 'photo_path', 'google_id', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_MEMBER = 'member';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isMember(): bool
    {
        return $this->role === self::ROLE_MEMBER;
    }

    public function committeeAssignments(): HasMany
    {
        return $this->hasMany(UserCommitteeAssignment::class);
    }

    public function activeCommitteeAssignments(): HasMany
    {
        return $this->committeeAssignments()->where('active', true);
    }

    /** @return array<int, string> */
    public function committeeKeys(): array
    {
        try {
            $assignments = $this->relationLoaded('committeeAssignments')
                ? $this->committeeAssignments
                : $this->committeeAssignments()->get();

            $keys = $assignments->where('active', true)->pluck('committee_key')->filter(
                fn (string $key): bool => UimContent::isKnownCommitteeKey($key)
            )->unique()->values()->all();

            if ($assignments->isNotEmpty()) {
                return $keys;
            }
        } catch (\Throwable) {
            // Legacy fields remain a safe fallback while the assignment table is unavailable.
        }

        return UimContent::isKnownCommitteeKey($this->committee_key)
            ? [(string) $this->committee_key]
            : [];
    }

    public function belongsToCommittee(?string $committeeKey): bool
    {
        return $committeeKey !== null && in_array($committeeKey, $this->committeeKeys(), true);
    }

    public function canAccessCommittee(?string $committeeKey): bool
    {
        return $this->isAdmin() || $this->belongsToCommittee($committeeKey);
    }

    public function canManageCommittee(?string $committeeKey): bool
    {
        return $this->canAccessCommittee($committeeKey);
    }

    public function positionForCommittee(string $committeeKey): ?string
    {
        try {
            $assignment = $this->activeCommitteeAssignments()->where('committee_key', $committeeKey)->first();

            return $assignment?->position;
        } catch (\Throwable) {
            return $this->committee_key === $committeeKey ? $this->position : null;
        }
    }

    public function isSecretariat(): bool
    {
        $positions = [];
        try {
            $assignments = $this->relationLoaded('committeeAssignments')
                ? $this->committeeAssignments
                : $this->committeeAssignments()->get();
            $positions = $assignments->where('active', true)->pluck('position')->all();
            if ($assignments->isEmpty()) {
                $positions[] = $this->position;
            }
        } catch (\Throwable) {
            $positions[] = $this->position;
        }

        return collect($positions)->filter()->contains(function (string $position): bool {
            $normalized = strtolower($position);

            return str_contains($normalized, 'secretariat')
                || str_contains($normalized, 'secretary general');
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
